<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Components\Form\TextInputSelect;
use Shopper\Core\Enum\Dimension;
use Shopper\Livewire\Pages\Product\Shipping;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

describe(Shipping::class, function (): void {
    it('blocks `store` for users without `products.edit`', function (): void {
        $unauthorized = User::factory()->create();
        $unauthorized->givePermissionTo('products.browse');
        $this->actingAs($unauthorized);

        $product = Product::factory()->create(['weight_value' => 100]);

        Livewire::test(Shipping::class, ['product' => $product])
            ->fillForm(['weight_value' => 999])
            ->call('store')
            ->assertNotDispatched('product.updated');

        expect((int) $product->fresh()->weight_value)->toBe(100);
    });

    it('lists the unit options by label', function (): void {
        $user = User::factory()->create();
        $user->givePermissionTo('products.browse');
        $this->actingAs($user);

        $form = Livewire::test(Shipping::class, ['product' => Product::factory()->create()])
            ->instance()
            ->form;

        $unitOptions = fn (string $field): array => $form
            ->getComponent(fn (mixed $component): bool => $component instanceof TextInputSelect && $component->getName() === $field)
            ->getSelectComponent()
            ->getComponents()[0]
            ->getOptions();

        expect($unitOptions('width_value'))->toBe(Dimension\Length::options())
            ->and($unitOptions('weight_value'))->toBe(Dimension\Weight::options())
            ->and($unitOptions('volume_value'))->toBe(Dimension\Volume::options());
    });
})->group('livewire', 'components', 'products', 'security');
