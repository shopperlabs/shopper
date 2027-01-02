<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Event;
use Shopper\Core\Enum\CollectionType;
use Shopper\Core\Models\Brand;
use Shopper\Core\Models\Category;
use Shopper\Core\Models\Collection;
use Shopper\Core\Models\Contracts\Product as ProductContract;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\ProductTag;

pest()->extend(Tests\Api\TestCase::class);

beforeEach(function (): void {
    config(['shopper.api.pagination.max_per_page' => 2]);
});

it('caps the products included on each owner of a listing and flags the cut list', function (string $type, Closure $owner): void {
    $kept = collect([1, 2])->mapWithKeys(function () use ($owner): array {
        $products = Product::factory()->publish()->count(4)->create();

        return [$owner($products)->public_id => $products->take(2)->pluck('public_id')->all()];
    });

    $retrieved = 0;

    Event::listen('eloquent.retrieved: *', function (string $event, array $models) use (&$retrieved): void {
        $retrieved += (int) ($models[0] instanceof ProductContract);
    });

    $response = $this->getJson('/store/'.$type.'?include=products')->assertOk();

    foreach ($kept as $ownerId => $productIds) {
        $products = collect($response->json('data'))->firstWhere('id', $ownerId)['relationships']['products'];

        expect(array_column($products['data'], 'id'))->toBe($productIds)
            ->and($products['meta'])->toBe(['truncated' => true, 'limit' => 2]);
    }

    expect(collect($response->json('included'))->where('type', 'products'))->toHaveCount(4)
        ->and($retrieved)->toBe(6);
})->with([
    'categories' => ['categories', fn (EloquentCollection $products): Category => tap(
        Category::factory()->create(['is_enabled' => true]),
        fn (Category $category) => $category->products()->attach($products->reverse()->modelKeys()),
    )],
    'collections' => ['collections', fn (EloquentCollection $products): Collection => tap(
        Collection::factory()->create(['type' => CollectionType::Manual]),
        fn (Collection $collection) => $collection->products()->attach($products->reverse()->modelKeys()),
    )],
    'tags' => ['tags', fn (EloquentCollection $products): ProductTag => tap(
        ProductTag::factory()->create(),
        fn (ProductTag $tag) => $tag->products()->attach($products->reverse()->modelKeys()),
    )],
    'brands' => ['brands', fn (EloquentCollection $products): Brand => tap(
        Brand::factory()->create(['is_enabled' => true]),
        fn (Brand $brand) => $products->toQuery()->update(['brand_id' => $brand->id]),
    )],
]);

it('leaves the relationship meta out when every product fits', function (): void {
    $brand = Brand::factory()->create(['slug' => 'fitting-brand', 'is_enabled' => true]);
    $products = Product::factory()->publish()->count(2)->create(['brand_id' => $brand->id]);

    $relationship = $this->getJson('/store/brands/'.$brand->slug.'?include=products')
        ->assertOk()
        ->json('data.relationships.products');

    expect(array_column($relationship['data'], 'id'))->toBe($products->pluck('public_id')->all())
        ->and($relationship)->not->toHaveKey('meta');
});

it('caps the related products included on a product', function (): void {
    $product = Product::factory()->publish()->create();
    $related = Product::factory()->publish()->count(3)->create();
    $product->relatedProducts()->attach($related->modelKeys());

    $response = $this->getJson('/store/products/'.$product->slug.'?include=relatedProducts')->assertOk();

    expect(array_column($response->json('data.relationships.relatedProducts.data'), 'id'))->toBe($related->take(2)->pluck('public_id')->all())
        ->and($response->json('data.relationships.relatedProducts.meta'))->toBe(['truncated' => true, 'limit' => 2])
        ->and($response->json('included'))->toHaveCount(2);
});
