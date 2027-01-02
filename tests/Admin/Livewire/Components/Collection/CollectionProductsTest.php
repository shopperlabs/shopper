<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Tables\Columns\TextColumn;
use Livewire\Livewire;
use Shopper\Core\Enum\CollectionType;
use Shopper\Core\Enum\ProductType;
use Shopper\Livewire\Components\Collection\CollectionProducts;
use Tests\Core\Stubs\Collection;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('collections.edit');
    $this->actingAs($this->user);
});

describe(CollectionProducts::class, function (): void {
    it('can display products table on manual collection', function (): void {
        $collection = Collection::factory(['type' => CollectionType::Manual])->create();

        Livewire::test(CollectionProducts::class, ['collection' => $collection])
            ->assertSuccessful()
            ->assertCountTableRecords(0)
            ->assertActionHidden(TestAction::make('rules')->table())
            ->assertActionExists(TestAction::make('products')->table());
    });

    it('can display rules action on auto collection', function (): void {
        $collection = Collection::factory(['type' => CollectionType::Auto])->create();

        Livewire::test(CollectionProducts::class, ['collection' => $collection])
            ->assertSuccessful()
            ->assertCountTableRecords(0)
            ->assertActionHidden(TestAction::make('products')->table())
            ->assertActionExists(TestAction::make('rules')->table());
    });

    it('shows the product type label and color', function (): void {
        $collection = Collection::factory(['type' => CollectionType::Manual])->create();
        $product = Product::factory()->virtual()->create();
        $collection->products()->attach($product->id);

        Livewire::test(CollectionProducts::class, ['collection' => $collection])
            ->loadTable()
            ->assertTableColumnFormattedStateSet('type', ProductType::Virtual->getLabel(), $product)
            ->assertTableColumnExists(
                'type',
                fn (TextColumn $column): bool => $column->getColor($column->getState()) === ProductType::Virtual->getColor(),
                $product,
            );
    });
})->group('livewire', 'components', 'collections');
