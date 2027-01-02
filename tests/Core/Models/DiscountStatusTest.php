<?php

declare(strict_types=1);

use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountCondition;
use Shopper\Core\Enum\DiscountStatus;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\DiscountDetail;
use Shopper\Core\Models\Product;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Core\TestCase::class);

describe('Discount status accessor', function (): void {
    it('returns Disabled when is_active is false', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => false,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);

        expect($discount->status)->toBe(DiscountStatus::Disabled);
    });

    it('returns Expired when end_at is in the past', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'start_at' => now()->subDays(10),
            'end_at' => now()->subDay(),
        ]);

        expect($discount->status)->toBe(DiscountStatus::Expired);
    });

    it('returns LimitReached when total_use reached usage_limit', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'usage_limit' => 10,
            'total_use' => 10,
        ]);

        expect($discount->status)->toBe(DiscountStatus::LimitReached);
    });

    it('returns Scheduled when start_at is in the future', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(10),
        ]);

        expect($discount->status)->toBe(DiscountStatus::Scheduled);
    });

    it('returns Active when within the active window without limits hit', function (): void {
        $discount = Discount::factory()->create([
            'is_active' => true,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'usage_limit' => 100,
            'total_use' => 5,
        ]);

        expect($discount->status)->toBe(DiscountStatus::Active);
    });
})->group('models', 'discounts');

describe('Discount `whereStatus` scope', function (): void {
    beforeEach(function (): void {
        $live = ['is_active' => true, 'apply_to' => DiscountApplyTo::Order(), 'start_at' => now()->subDay(), 'end_at' => now()->addDay()];

        $targeting = function (array $attributes, Product ...$products) use ($live): Discount {
            $discount = Discount::factory()->create([...$live, 'apply_to' => DiscountApplyTo::Products(), ...$attributes]);

            foreach ($products as $product) {
                DiscountDetail::factory()->create([
                    'discount_id' => $discount->id,
                    'discountable_type' => $product->getMorphClass(),
                    'discountable_id' => $product->id,
                    'condition' => DiscountCondition::ApplyTo,
                ]);
            }

            return $discount;
        };

        $removed = fn (): Product => tap(Product::factory()->create())->delete();
        $purged = fn (): Product => tap(Product::factory()->create())->forceDelete();

        Discount::factory()->create([...$live, 'is_active' => false, 'end_at' => now()->subDay()]);
        Discount::factory()->create([...$live, 'end_at' => null, 'usage_limit' => null]);
        Discount::factory()->create([...$live, 'usage_limit' => 10, 'total_use' => 9]);
        Discount::factory()->create([...$live, 'start_at' => now()->subDays(10), 'end_at' => now()->subDay(), 'usage_limit' => 1, 'total_use' => 1]);
        Discount::factory()->create([...$live, 'start_at' => now()->addDay(), 'usage_limit' => 1, 'total_use' => 1]);
        Discount::factory()->create([...$live, 'start_at' => now()->addDay(), 'end_at' => now()->addDays(10)]);

        $targeting(['start_at' => now()->addDay()], $removed());
        $targeting([], $removed());
        $targeting([], $purged());
        $targeting([], $removed(), Product::factory()->create());
        $targeting([]);

        $eligibilityOnly = $targeting([]);
        DiscountDetail::factory()->create([
            'discount_id' => $eligibilityOnly->id,
            'discountable_type' => (new User)->getMorphClass(),
            'discountable_id' => 999_999,
            'condition' => DiscountCondition::Eligibility,
        ]);
    });

    it('returns exactly the discounts whose status badge matches', function (DiscountStatus $status): void {
        $expected = Discount::query()->get()
            ->filter(fn (Discount $discount): bool => $discount->status === $status)
            ->pluck('id')
            ->sort()
            ->values()
            ->all();

        expect($expected)->not->toBeEmpty()
            ->and(Discount::query()->whereStatus($status)->pluck('id')->sort()->values()->all())->toBe($expected);
    })->with(array_filter(DiscountStatus::cases(), fn (DiscountStatus $status): bool => $status !== DiscountStatus::Draft));
})->group('models', 'discounts');
