<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Setting;

if (! function_exists('generate_number')) {
    /**
     * Formats an order number from a caller-supplied sequence. The sequence
     * must come from a source that is unique under concurrency, such as the
     * order's own auto-increment id, never from a max-plus-one read.
     */
    function generate_number(int $sequence): string
    {
        $generator = config('shopper.orders.generator');

        $next = $generator['start_sequence_from'] + $sequence;

        $separator = $generator['separator'];
        $sequence = mb_str_pad((string) $next, $generator['pad_length'], $generator['pad_string'], \STR_PAD_LEFT);

        $parts = [];

        if ($generator['prefix']) {
            $parts[] = $generator['prefix'];
        }

        if ($generator['date_format']) {
            $parts[] = date($generator['date_format']);
        }

        $parts[] = $sequence;

        return implode($separator, $parts);
    }
}

if (! function_exists('shopper_setting')) {
    function shopper_setting(string $key, bool $withCache = true): mixed
    {
        return Cache::remember(
            Setting::cacheKey($key),
            $withCache ? 3600 * 24 : 1,
            fn (): array => ['value' => Setting::query()->where('key', $key)->first()?->value],
        )['value'];
    }
}

if (! function_exists('shopper_table')) {
    function shopper_table(string $table): string
    {
        if (config('shopper.core.table_prefix') !== '') {
            return config('shopper.core.table_prefix').$table;
        }

        return $table;
    }
}

if (! function_exists('shopper_currency')) {
    function shopper_currency(): string
    {
        $currencyId = shopper_setting('default_currency_id');

        if (! $currencyId) {
            return 'USD';
        }

        return Cache::remember(
            Setting::cacheKey('default_currency'),
            now()->addHour(),
            fn (): array => ['value' => Currency::query()
                ->where('id', $currencyId)
                ->value('code') ?? 'USD'],
        )['value'];
    }
}

if (! function_exists('shopper_money_format')) {
    function shopper_money_format(int $amount, ?string $currency = null): string
    {
        $currency = $currency ?? shopper_currency();

        return (string) Number::currency(
            number: $amount / 10 ** currency_decimals($currency),
            in: $currency,
            locale: app()->getLocale()
        );
    }
}

if (! function_exists('useTryCatch')) {
    /**
     * @return array<array-key, mixed>
     */
    function useTryCatch(Closure $closure, ?Closure $catchable = null): array
    {
        $result = null;
        $throwable = null;

        $catch = $catchable ?? fn (Throwable $exception): Throwable => $exception;

        try {
            $result = $closure();
        } catch (Throwable $exception) {
            $throwable = $catch($exception);
        }

        return [$throwable, $result];
    }
}

if (! function_exists('zero_decimal_currencies')) {
    /**
     * @return array<int, string>
     */
    function zero_decimal_currencies(): array
    {
        return [
            'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
            'PYG', 'RWF', 'VND', 'VUV', 'XAF', 'XAG', 'XAU', 'XDR',
            'XOF', 'XPF',
        ];
    }
}

if (! function_exists('three_decimal_currencies')) {
    /**
     * @return array<int, string>
     */
    function three_decimal_currencies(): array
    {
        return ['BHD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'];
    }
}

if (! function_exists('currency_decimals')) {
    function currency_decimals(string $currency): int
    {
        return match (true) {
            is_no_division_currency($currency) => 0,
            in_array($currency, three_decimal_currencies()) => 3,
            default => 2,
        };
    }
}

if (! function_exists('is_no_division_currency')) {
    function is_no_division_currency(string $currency): bool
    {
        return in_array($currency, zero_decimal_currencies());
    }
}

if (! function_exists('shopper_feature_enabled')) {
    function shopper_feature_enabled(string $feature): bool
    {
        $state = config('shopper.features.'.$feature);

        return ($state instanceof BackedEnum ? $state->value : $state) !== 'disabled';
    }
}

if (! function_exists('shopper_svg_data_uri')) {
    function shopper_svg_data_uri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
