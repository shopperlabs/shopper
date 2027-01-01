<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Shopper\Core\Enum\FieldType;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Attribute;
use Shopper\Core\Models\AttributeValue;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Inventory;
use Shopper\Livewire\SlideOvers\GenerateVariants;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\ProductVariant;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {

    setupCurrencies();

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('edit_product_variants', 'add_product_variants');
    $this->actingAs($this->user);

    $this->product = Product::factory()->create(['type' => ProductType::Variant]);

    $this->addOption = function (string $name, array $values): array {
        $attribute = Attribute::factory()->create(['name' => $name, 'type' => FieldType::Checkbox, 'is_enabled' => true]);

        return collect($values)->mapWithKeys(function (string $value) use ($attribute): array {
            $valueId = AttributeValue::factory()->create(['attribute_id' => $attribute->id, 'value' => $value])->id;
            $this->product->options()->attach($attribute->id, ['attribute_value_id' => $valueId]);

            return [$value => $valueId];
        })->all();
    };
});

describe(GenerateVariants::class, function (): void {
    it('requires delete_product_variants to drop the existing variants', function (): void {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->call('removeVariant', 0)
            ->call('generate')
            ->assertNotNotified(__('shopper::pages/products.notifications.variation_generate'));

        expect($this->product->variants()->pluck('id')->all())->toBe([$variant->id]);
    });

    it('does not delete a variant through a forged variant id', function (string $attribute): void {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'sku' => 'SLIM']);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->set('variants.0.variant_id', "{$variant->id}.{$attribute}")
            ->call('removeVariant', 0)
            ->call('generate')
            ->assertRedirect();

        expect($this->product->variants()->pluck('sku', 'id')->all())->toBe([$variant->id => 'SLIM']);
    })->with(['id', 'sku']);

    it('requires add_product_variants to add variants', function (mixed $variantId): void {
        $this->user->revokePermissionTo('add_product_variants');

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->set('variants', [
                ['key' => 'red', 'variant_id' => $variantId, 'name' => 'Red', 'sku' => 'NEW-RED', 'price' => 1000, 'stock' => 0, 'values' => []],
            ])
            ->call('generate');

        expect($this->product->variants()->count())->toBe(0);
    })->with([null, 0, '0', false]);

    it('cannot update a variant of another product', function (): void {
        $this->withoutExceptionHandling();

        $foreign = ProductVariant::factory()->create(['product_id' => Product::factory()->create()->id]);

        expect(fn () => Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->set('variants', [
                ['key' => 'red', 'variant_id' => $foreign->id, 'name' => 'Red', 'sku' => 'RED', 'price' => 1, 'stock' => 0, 'values' => []],
            ])
            ->call('generate'))->toThrow(ModelNotFoundException::class);

        expect($foreign->prices()->where('amount', 100)->exists())->toBeFalse();
    });

    it('can render generate variants slideover', function (): void {
        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->assertOk();
    });

    it('loads product with options and values', function (): void {
        $component = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        expect($component->get('product'))->not->toBeNull()
            ->and($component->get('product'))->toBe($this->product);
    });

    it('can remove variant from list', function (): void {
        $component = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        $component->set('variants', [
            0 => [
                'key' => 'test-key-1',
                'variant_id' => null,
                'name' => 'Variant 1',
                'sku' => 'SKU-1',
                'price' => 1000,
                'stock' => 10,
                'values' => [1, 2],
            ],
            1 => [
                'key' => 'test-key-2',
                'variant_id' => null,
                'name' => 'Variant 2',
                'sku' => 'SKU-2',
                'price' => 2000,
                'stock' => 20,
                'values' => [3, 4],
            ],
        ]);

        $component->call('removeVariant', 0);

        expect($component->get('variants'))->not->toHaveKey(0)
            ->and($component->get('variants'))->toHaveKey(1);
    });

    it('redirects to product variants tab after generating', function (): void {
        $component = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        $component->set('variants', [
            [
                'key' => 'test-key',
                'variant_id' => null,
                'name' => 'Test Variant',
                'sku' => 'TEST-SKU',
                'price' => 1000,
                'stock' => 10,
                'values' => [],
            ],
        ]);

        $component->call('generate')
            ->assertRedirect(route('shopper.products.edit', [
                'product' => $this->product,
                'tab' => 'variants',
            ]));
    });

    it('sends notification after generating variants', function (): void {
        $component = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        $component->set('variants', [
            [
                'key' => 'test-key',
                'variant_id' => null,
                'name' => 'Test Variant',
                'sku' => 'TEST-SKU',
                'price' => 1000,
                'stock' => 10,
                'values' => [],
            ],
        ]);

        $component->call('generate')
            ->assertNotified();
    });

    it('assigns incremental positions to generated variants', function (): void {
        $component = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        $component->set('variants', [
            [
                'key' => 'test-key-1',
                'variant_id' => null,
                'name' => 'Variant 1',
                'sku' => 'SKU-POS-1',
                'price' => 1000,
                'stock' => 10,
                'values' => [],
            ],
            [
                'key' => 'test-key-2',
                'variant_id' => null,
                'name' => 'Variant 2',
                'sku' => 'SKU-POS-2',
                'price' => 1000,
                'stock' => 10,
                'values' => [],
            ],
        ]);

        $component->call('generate');

        expect($this->product->variants()->pluck('position', 'sku')->all())
            ->toBe(['SKU-POS-1' => 1, 'SKU-POS-2' => 2]);
    });

    it('leaves the existing variants of a product with one option alone when a value is added', function (): void {
        setupCurrencies(['USD', 'EUR'], 'USD');
        $usd = Currency::query()->where('code', 'USD')->value('id');
        $eur = Currency::query()->where('code', 'EUR')->value('id');

        $paris = Inventory::factory()->create(['is_default' => true]);
        $lyon = Inventory::factory()->create(['is_default' => false]);

        $values = ($this->addOption)('Size', ['S', 'M', 'L']);

        $tShirtS = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Small', 'sku' => 'TEE-S']);
        $tShirtS->values()->attach($values['S']);

        $tShirtM = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'M', 'sku' => 'TEE-M']);
        $tShirtM->values()->attach($values['M']);
        $tShirtM->prices()->create(['currency_id' => $eur, 'amount' => 4500]);
        $tShirtM->prices()->create(['currency_id' => $usd, 'amount' => 5000, 'compare_amount' => 7000, 'cost_amount' => 3000]);
        $tShirtM->mutateStock($paris->id, 4);
        $tShirtM->mutateStock($lyon->id, 6);

        $generator = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        expect(collect($generator->get('variants'))->map(fn (array $row): array => [$row['variant_id'], $row['name'], $row['price'], $row['stock']])->all())
            ->toBe([[$tShirtS->id, 'Small', 0, 0], [$tShirtM->id, 'M', 50, 10], [null, 'L', 0, 0]]);

        $generator->set('variants.2.price', '15.99')
            ->set('variants.2.stock', 3)
            ->call('generate')
            ->assertHasNoErrors();

        $tShirtL = $this->product->variants()->where('name', 'L')->sole();

        expect($this->product->variants()->orderBy('id')->pluck('name', 'id')->all())
            ->toBe([$tShirtS->id => 'Small', $tShirtM->id => 'M', $tShirtL->id => 'L'])
            ->and($tShirtM->values()->get()->modelKeys())->toBe([$values['M']])
            ->and($tShirtM->prices()->orderBy('amount')->get(['currency_id', 'amount', 'compare_amount', 'cost_amount'])->map->getAttributes()->all())
            ->toEqual([
                ['currency_id' => $eur, 'amount' => 4500, 'compare_amount' => null, 'cost_amount' => null],
                ['currency_id' => $usd, 'amount' => 5000, 'compare_amount' => 7000, 'cost_amount' => 3000],
            ])
            ->and($tShirtM->stockInventory($paris->id))->toBe(4)
            ->and($tShirtM->stockInventory($lyon->id))->toBe(6)
            ->and($tShirtM->inventoryHistories()->count())->toBe(2)
            ->and($tShirtL->values()->get()->modelKeys())->toBe([$values['L']])
            ->and($tShirtL->prices()->pluck('amount', 'currency_id')->all())->toBe([$usd => 1599])
            ->and($tShirtL->stockInventory($paris->id))->toBe(3);
    });

    it('matches each variant to its own combination and swaps their SKUs', function (): void {
        $sizes = ($this->addOption)('Size', ['S', 'M']);
        $colors = ($this->addOption)('Color', ['Red', 'Blue']);

        $smallBlue = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'S / Blue', 'sku' => 'TEE-1']);
        $smallBlue->values()->attach([$sizes['S'], $colors['Blue']]);

        $mediumRed = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'M / Red', 'sku' => 'TEE-2']);
        $mediumRed->values()->attach([$sizes['M'], $colors['Red']]);

        $generator = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        expect(collect($generator->get('variants'))->pluck('variant_id', 'name')->all())
            ->toBe(['S / Red' => null, 'S / Blue' => $smallBlue->id, 'M / Red' => $mediumRed->id, 'M / Blue' => null]);

        $generator->set('variants.1.sku', 'TEE-2')
            ->call('generate')
            ->assertHasErrors(['variants.1.sku' => 'distinct', 'variants.2.sku' => 'distinct'])
            ->set('variants.2.sku', 'TEE-1')
            ->call('generate')
            ->assertHasNoErrors();

        expect($smallBlue->refresh()->sku)->toBe('TEE-2')
            ->and($mediumRed->refresh()->sku)->toBe('TEE-1')
            ->and($mediumRed->values()->get()->modelKeys())->toEqualCanonicalizing([$sizes['M'], $colors['Red']]);
    });

    it('keeps every existing variant when a second option is added', function (): void {
        $this->user->givePermissionTo('delete_product_variants');

        $sizes = ($this->addOption)('Size', ['S', 'M']);
        $variants = collect($sizes)->map(function (int $valueId, string $size): ProductVariant {
            $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => $size, 'sku' => null]);
            $variant->values()->attach($valueId);

            return $variant;
        });
        $colors = ($this->addOption)('Color', ['Red', 'Blue']);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->call('generate')
            ->assertHasNoErrors();

        expect($this->product->variants()->count())->toBe(4)
            ->and($variants['S']->refresh()->only(['name', 'sku']))->toBe(['name' => 'S / Red', 'sku' => null])
            ->and($variants['S']->values()->get()->modelKeys())->toEqualCanonicalizing([$sizes['S'], $colors['Red']])
            ->and($variants['M']->refresh()->only(['name', 'sku']))->toBe(['name' => 'M / Red', 'sku' => null])
            ->and($variants['M']->values()->get()->modelKeys())->toEqualCanonicalizing([$sizes['M'], $colors['Red']]);
    });

    it('lists the variants that match no combination and deletes only the one removed', function (): void {
        $this->user->givePermissionTo('delete_product_variants');

        $slim = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Slim', 'sku' => 'SLIM']);
        $wide = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Wide', 'sku' => 'WIDE']);
        $retired = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Linen', 'sku' => 'LINEN']);
        $retired->values()->attach($linen = AttributeValue::factory()->for(Attribute::factory())->create(['value' => 'Linen'])->id);

        ($this->addOption)('Size', ['S']);

        $generator = Livewire::test(GenerateVariants::class, ['product' => $this->product]);

        expect(collect($generator->get('variants'))->pluck('variant_id', 'name')->all())
            ->toBe(['S' => null, 'Slim' => $slim->id, 'Wide' => $wide->id, 'Linen' => $retired->id]);

        $createdMeanwhile = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Hemp', 'sku' => 'HEMP']);
        $createdMeanwhile->values()->attach($linen);
        $createdMeanwhile->prices()->create(['currency_id' => shopper_setting('default_currency_id'), 'amount' => 2500]);

        $generator->call('removeVariant', 2)
            ->set('variants.0.sku', 'HEMP')
            ->call('generate')
            ->assertHasErrors(['variants.0.sku' => 'unique'])
            ->set('variants.0.sku', 'WIDE')
            ->call('generate')
            ->assertHasNoErrors()
            ->call('generate')
            ->assertHasNoErrors();

        expect($this->product->variants()->orderBy('id')->pluck('sku', 'name')->all())
            ->toBe(['Slim' => 'SLIM', 'Linen' => 'LINEN', 'Hemp' => 'HEMP', 'S' => 'WIDE'])
            ->and($retired->values()->get()->modelKeys())->toBe([$linen])
            ->and($createdMeanwhile->values()->get()->modelKeys())->toBe([$linen])
            ->and($createdMeanwhile->prices()->pluck('amount')->all())->toBe([2500]);
    });

    it('keeps the image of a removed variant when the save fails', function (): void {
        Storage::fake(config('shopper.media.storage.disk_name'));
        $this->withoutExceptionHandling();
        $this->user->givePermissionTo('delete_product_variants');

        $removed = ProductVariant::factory()->create(['product_id' => $this->product->id, 'sku' => 'SLIM']);
        $image = $removed->addMedia(UploadedFile::fake()->image('slim.jpg'))->toMediaCollection(config('shopper.media.storage.collection_name'));
        $foreign = ProductVariant::factory()->create(['product_id' => Product::factory()->create()->id]);

        expect(fn () => Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->call('removeVariant', 0)
            ->set('variants.1', ['key' => 'red', 'variant_id' => $foreign->id, 'name' => 'Red', 'sku' => 'RED', 'price' => 1, 'stock' => 0, 'values' => []])
            ->call('generate'))->toThrow(ModelNotFoundException::class);

        expect($removed->refresh()->sku)->toBe('SLIM');
        Storage::disk($image->disk)->assertExists($image->getPathRelativeToRoot());
    });

    it('keeps the value of a removed option on the variant that matches the remaining one', function (): void {
        $color = ($this->addOption)('Color', ['Red']);
        $small = AttributeValue::factory()->for(Attribute::factory())->create(['value' => 'S'])->id;

        $redSmall = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'Red / S']);
        $redSmall->values()->attach([$color['Red'], $small]);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->call('generate')
            ->assertHasNoErrors();

        expect($this->product->variants()->pluck('name')->all())->toBe(['Red / S'])
            ->and($redSmall->values()->orderBy('id')->get()->modelKeys())->toBe([$color['Red'], $small]);
    });

    it('does not hand a variant that lost its value to another value', function (): void {
        $sizes = ($this->addOption)('Size', ['S', 'XL']);

        $small = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'S']);
        $small->values()->attach($sizes['S']);
        $large = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'L']);

        expect(collect(Livewire::test(GenerateVariants::class, ['product' => $this->product])->get('variants'))->pluck('variant_id', 'name')->all())
            ->toBe(['S' => $small->id, 'XL' => null, 'L' => $large->id]);
    });

    it('reprices an existing variant in the minor unit of the currency', function (string $currency, string $price, int $amount, ?int $compareAmount): void {
        setupCurrencies([$currency], $currency);

        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
        $variant->prices()->create([
            'currency_id' => Currency::query()->where('code', $currency)->value('id'),
            'amount' => 1000,
            'compare_amount' => 7000,
            'cost_amount' => 300,
        ]);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->set('variants', [
                ['key' => 'red', 'variant_id' => $variant->id, 'name' => 'Red', 'sku' => 'RED', 'price' => $price, 'stock' => 0, 'values' => []],
            ])
            ->call('generate')
            ->call('generate')
            ->assertHasNoErrors();

        expect($variant->prices()->sole()->only(['amount', 'compare_amount', 'cost_amount']))
            ->toBe(['amount' => $amount, 'compare_amount' => $compareAmount, 'cost_amount' => 300]);
    })->with([
        'cents, below the compare price' => ['USD', '59.99', 5999, 7000],
        'cents, above the compare price' => ['USD', '80', 8000, null],
        'no minor unit' => ['XAF', '1500', 1500, 7000],
    ]);

    it('keeps both values of a variant when two attributes share a name', function (): void {
        $values = collect(['S', '32'])->map(function (string $value): int {
            $attribute = Attribute::factory()->create(['name' => 'Size', 'type' => FieldType::Checkbox, 'is_enabled' => true]);
            $valueId = AttributeValue::factory()->create(['attribute_id' => $attribute->id, 'value' => $value])->id;
            $this->product->options()->attach($attribute->id, ['attribute_value_id' => $valueId]);

            return $valueId;
        });

        $variant = ProductVariant::factory()->create(['product_id' => $this->product->id, 'name' => 'S / 32']);
        $variant->values()->attach($values);

        Livewire::test(GenerateVariants::class, ['product' => $this->product])
            ->call('generate')
            ->assertHasNoErrors();

        expect($this->product->variants()->pluck('name')->all())->toBe(['S / 32'])
            ->and($variant->values()->orderBy('id')->get()->modelKeys())->toBe($values->all());
    });
})->group('livewire', 'slideovers', 'products');
