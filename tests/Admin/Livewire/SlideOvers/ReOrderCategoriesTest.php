<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Category;
use Shopper\Livewire\SlideOvers\ReOrderCategories;
use Tests\Core\Stubs\Product;
use Tests\Core\Stubs\RecordingEngine;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('categories.edit');
    $this->actingAs($this->user);
});

describe(ReOrderCategories::class, function (): void {
    it('requires categories.edit to open the category tree', function (): void {
        $this->user->revokePermissionTo('categories.edit');

        Livewire::test(ReOrderCategories::class)->assertForbidden();
    });

    it('loads only parent categories ordered by position', function (): void {
        $parent1 = Category::factory()->create(['parent_id' => null, 'position' => 1]);
        $parent2 = Category::factory()->create(['parent_id' => null, 'position' => 2]);
        Category::factory()->create(['parent_id' => $parent1->id]);

        $component = Livewire::test(ReOrderCategories::class);

        $categories = $component->viewData('categories');

        expect($categories)->toHaveCount(2)
            ->and($categories->first()->id)->toBe($parent1->id)
            ->and($categories->last()->id)->toBe($parent2->id);
    });

    it('loads categories with children', function (): void {
        $parent = Category::factory()->create(['parent_id' => null]);
        Category::factory()->count(2)->create(['parent_id' => $parent->id]);

        $component = Livewire::test(ReOrderCategories::class);

        $categories = $component->viewData('categories');

        expect($categories->first()->children)->toHaveCount(2);
    });

    it('can reorder root categories', function (): void {
        $category1 = Category::factory()->create(['parent_id' => null, 'position' => 1]);
        $category2 = Category::factory()->create(['parent_id' => null, 'position' => 2]);
        $category3 = Category::factory()->create(['parent_id' => null, 'position' => 3]);

        Livewire::test(ReOrderCategories::class)
            ->call('reorder', [
                (string) $category3->id,
                (string) $category1->id,
                (string) $category2->id,
            ]);

        expect($category1->refresh()->position)->toBe(2)
            ->and($category2->refresh()->position)->toBe(3)
            ->and($category3->refresh()->position)->toBe(1);
    });

    it('can move a child to a different parent', function (): void {
        $parent1 = Category::factory()->create(['parent_id' => null]);
        $parent2 = Category::factory()->create(['parent_id' => null]);
        $child1 = Category::factory()->create(['parent_id' => $parent1->id, 'position' => 1]);
        $child2 = Category::factory()->create(['parent_id' => $parent2->id, 'position' => 1]);

        Livewire::test(ReOrderCategories::class)
            ->call('reorder', [
                (string) $child1->id,
                (string) $child2->id,
            ], (string) $parent2->id);

        expect($child1->refresh()->parent_id)->toBe($parent2->id)
            ->and($child1->refresh()->position)->toBe(1)
            ->and($child2->refresh()->position)->toBe(2);
    });

    it('can move a category to root level', function (): void {
        $parent = Category::factory()->create(['parent_id' => null, 'position' => 1]);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'position' => 1]);

        Livewire::test(ReOrderCategories::class)
            ->call('reorder', [
                (string) $child->id,
                (string) $parent->id,
            ]);

        expect($child->refresh()->parent_id)->toBeNull()
            ->and($child->refresh()->position)->toBe(1)
            ->and($parent->refresh()->position)->toBe(2);
    });

    it('keeps the slug of a category reordered under the same parent', function (): void {
        $parent = Category::factory()->create(['name' => 'Shoes', 'slug' => 'shoes']);
        $child = Category::factory()->create(['name' => 'Boots', 'parent_id' => $parent->id]);
        $parent->update(['slug' => 'footwear']);

        Livewire::test(ReOrderCategories::class)
            ->call('reorder', [(string) $child->id], (string) $parent->id);

        expect($child->refresh()->slug)->toBe('shoes-boots');
    });

    it('reindexes the products of a category moved under a disabled parent', function (): void {
        $engine = RecordingEngine::register();
        $archive = Category::factory()->create(['is_enabled' => false]);
        $shoes = Category::factory()->create(['name' => 'Shoes', 'is_enabled' => true]);

        $product = Product::factory()->publish()->create();
        $product->categories()->attach($shoes);
        $product->searchable();

        expect($engine->documents[$product->public_id]['categories'])->toBe(['Shoes']);

        Livewire::test(ReOrderCategories::class)
            ->call('reorder', [(string) $shoes->id], (string) $archive->id);

        expect($engine->documents[$product->public_id]['categories'])->toBe([])
            ->and($engine->documents)->not->toHaveKey($shoes->public_id);
    });
})->group('livewire', 'slideovers', 'products');
