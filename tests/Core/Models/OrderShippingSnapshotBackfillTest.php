<?php

declare(strict_types=1);

use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Order;

pest()->extend(Tests\Core\TestCase::class);

it('fills the shipping of orders placed before the shipping snapshot from their option', function (): void {
    $option = CarrierOption::factory()
        ->for(Carrier::factory()->state(['name' => 'Atlas Freight']))
        ->create(['name' => 'Ground Saver', 'price' => 1500]);
    $legacy = Order::factory()->create(['shipping_option_id' => $option->id]);
    $snapshotted = Order::factory()->create([
        'shipping_option_id' => $option->id,
        'shipping_amount' => 1295,
        'shipping_carrier_id' => Carrier::factory()->create()->id,
        'shipping_service_code' => 'express',
        'shipping_service_name' => 'Express 24h',
    ]);

    $migration = require dirname(__DIR__, 3).'/packages/core/database/migrations/2026_12_11_000001_fill_shipping_snapshot_on_orders_table.php';
    $migration->up();

    expect($legacy->refresh()->shippingCarrier?->name)->toBe('Atlas Freight')
        ->and($legacy->shipping_service_code)->toBe($option->public_id)
        ->and($legacy->shipping_service_name)->toBe('Ground Saver')
        ->and($legacy->shipping_amount)->toBe(1500)
        ->and($snapshotted->refresh()->shipping_service_code)->toBe('express')
        ->and($snapshotted->shipping_service_name)->toBe('Express 24h')
        ->and($snapshotted->shipping_amount)->toBe(1295);
})->group('orders', 'database');
