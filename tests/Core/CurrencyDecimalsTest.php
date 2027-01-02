<?php

declare(strict_types=1);

pest()->extend(Tests\Core\TestCase::class);

it('formats an amount from the smallest unit of its currency', function (string $currency, int $decimals, int $amount, string $formatted): void {
    expect(currency_decimals($currency))->toBe($decimals)
        ->and(shopper_money_format($amount, $currency))->toContain($formatted);
})->with([
    'XAF' => ['XAF', 0, 5000, '5,000'],
    'USD' => ['USD', 2, 1050, '10.50'],
    'HTG' => ['HTG', 2, 1050, '10.50'],
    'KWD' => ['KWD', 3, 5125, '5.125'],
]);
