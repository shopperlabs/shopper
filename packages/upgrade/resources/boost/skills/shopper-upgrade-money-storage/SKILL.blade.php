---
name: shopper-upgrade-money-storage
description: Guides the migration of storefront code to use smallest currency unit storage (cents). Required when upgrading to Shopper 2.7+.
license: MIT
metadata:
    author: shopperlabs
---

# Shopper Upgrade: Money Storage Migration

You are upgrading a project that uses Laravel Shopper to version 2.7+. The most critical change is how monetary values are stored and read.

## What Changed

Shopper now follows the Stripe/Shopify standard: **all monetary values are stored in the smallest currency unit** (cents for USD/EUR/GBP, raw value for zero-decimal currencies like XAF/JPY).

Previously, Eloquent accessors on models automatically converted between human values and cents:
- Setter: `$order->price_amount = 12.00` → stored `1200` in DB
- Getter: DB `1200` → returned `12.00`

Now there are **no accessors**. The DB value IS the smallest unit, and `shopper_money_format()` handles display conversion.

## Step-by-Step Migration

### Step 1: Assessment

Search the codebase for these patterns that need updating:

**High priority — will break immediately:**
- Direct reads of price properties for display: `$order->price_amount`, `$item->unit_price_amount`, `$price->amount`, `$option->price`
- Direct writes of price values: `Order::create(['price_amount' => 12.00])`, `Price::create(['amount' => 163])`
- Cart pipeline results: `$context->subtotal`, `$context->total`, `$context->discountTotal`, `$context->taxTotal`
- Payment gateway amounts: any code that multiplies by 100 before sending to Stripe/payment providers

**Medium priority — display issues:**
- Custom Blade views using `Number::currency()` directly instead of `shopper_money_format()`
- Filament table columns using `->money()` instead of `->currency()` macro
- Custom admin components displaying prices

**Low priority — seeders and tests:**
- Factory values and seeders passing human values instead of cents

### Step 2: Create a safety branch

```bash
git checkout -b upgrade/shopper-money-storage
```

Run existing tests to establish a baseline before making changes.

### Step 3: Fix price reads (display)

**Before:**
```php
// Displaying a price directly
echo $order->price_amount; // Was 12.00, now returns 1200
```

**After:**
```php
// Use shopper_money_format() for display
echo shopper_money_format($order->price_amount, $order->currency_code); // "£12.00"
```

Search for all occurrences:
```
$order->price_amount
$order->tax_amount
$item->unit_price_amount
$item->tax_amount
$item->discount_amount
$item->total
$price->amount
$price->compare_amount
$price->cost_amount
$option->price
$discount->value (when type is FixedAmount)
$line->unit_price_amount
```

Any of these used for **display** must go through `shopper_money_format($value, $currencyCode)`.

Any of these used for **calculation** should work as-is — calculations in cents are correct.

### Step 4: Fix price writes

**Before:**
```php
Order::create(['price_amount' => 12.00]); // Setter did *100 → 1200
Price::create(['amount' => 163]); // Setter did *100 → 16300
```

**After:**
```php
Order::create(['price_amount' => 1200]); // Stored directly
Price::create(['amount' => 16300]); // Stored directly
```

For every `create()`, `update()`, or direct assignment on monetary fields, the value must now be in the smallest unit.

### Step 5: Fix payment gateway integration

**Before:**
```php
// Stripe expects cents, so storefront code multiplied
$amount = $order->price_amount * 100; // 12.00 * 100 = 1200
Stripe::charge($amount);
```

**After:**
```php
// Value is already in cents, pass directly
$amount = $order->price_amount; // Already 1200
Stripe::charge($amount);
```

Search for patterns like `* 100` near Stripe/payment calls and remove the multiplication.

### Step 6: Fix cart pipeline consumers

**Before:**
```php
$context = $cartManager->calculate($cart);
$subtotal = $context->subtotal; // Was 25.00 (human value)
```

**After:**
```php
$context = $cartManager->calculate($cart);
$subtotal = $context->subtotal; // Now 2500 (cents)
// For display:
echo shopper_money_format($subtotal, $cart->currency_code);
```

### Step 7: Fix zero-decimal currency data

Only for a store whose zero-decimal amounts (XAF, JPY, KRW, etc.) were all written before 2.7 and never fixed: the old setters multiplied them by 100. The command divides every amount in a zero-decimal currency by 100. It cannot tell a wrong row from a correct one, and the dry run only counts those rows.

Do not run it when:
- the store was created on 2.7 or later: every amount is already correct;
- the store wrote amounts after moving to 2.7 (prices edited, orders or carts created): old and new rows are mixed and the correct ones would be divided. Stop and let the developer correct the old rows by hand.

Ask the developer to check one amount they know: a 10 000 XAF price stored as `1000000` needs the fix, stored as `10000` does not. Ask them to back up the database, then show them the dry run:
```bash
php artisan shopper:upgrade:fix-zero-decimal-currencies --dry-run
```

The developer puts the application in maintenance mode, runs the apply command in their own terminal and answers the prompt. The command refuses to write while the application is up. Never run it for them, never pass `--force`, never delete the `zero_decimal_fix_applied` setting:
```bash
php artisan down
php artisan shopper:upgrade:fix-zero-decimal-currencies
php artisan up
```

The command runs once and refuses to run again. A store that already ran it on 2.x or on a 3.0 RC runs it once more: that run only divides rows written before the first run (item tax lines and, when the store currency has no decimals, zone-less fixed discounts and price collection rules), lists the discounts and rules before asking, keeps price collection rules edited after the first run, and leaves everything else untouched. A discount flagged as updated after the first run was used or edited since: if someone already corrected its value, the developer sets it again in the admin after the run. Treat that run like the first one: dry run, then the developer applies it.

### Step 8: Convert HTG and three-decimal currency data

Only for a store that wrote amounts in HTG or in a three-decimal currency (BHD, JOD, KWD, LYD, OMR, TND) before 3.0. Shopper stored HTG as whole gourdes and the three-decimal currencies with two decimals, while payment providers such as Stripe read HTG in cents and these currencies in thousandths. Shopper now stores them in their real smallest unit: the command multiplies HTG amounts by 100 and the others by 10. It cannot tell an old row from a new one.

Do not run it when:
- the store was created on 3.0 or later: every amount is already in the new unit;
- amounts were written in the new unit after the upgrade: old and new rows are mixed. Stop and let the developer correct the old rows by hand.

A store that ran Step 7 on 2.x or on a 3.0 RC before rc.10 (the `zero_decimal_fix_applied` setting exists without a matching `zero_decimal_fix_complement_applied`) treated HTG as a zero-decimal currency and skipped some HTG rows: item tax lines of orders written before that run and, when HTG is the store currency, zone-less fixed discounts and price collection rules written before it. When the store ran the Step 7 complement on rc.10, that run divided those rows like the others and the command converts them. Otherwise they still hold the amounts the old setters multiplied by 100, which is already in cents: the command leaves them out. A zone-less fixed HTG discount that someone corrected by hand after the first run is left out with them, its corrected value in whole gourdes: the developer sets it again in the admin after the conversion.

The command converts the Shopper tables and the tables that add-ons register. Composer refuses this package next to Price lists 1.0.2 or older and POS 1.0.0 or older, which do not register their tables: update them in the same command (`composer update shopper/upgrade shopper/pricelist shopper/pos -W`). A store that already ran this command on 3.0.0-rc.11 or rc.12 with those versions installed kept their amounts in the old unit, and the command does not run twice: stop and let the developer correct those rows by hand. The command does not know the application's own tables: when the application stores amounts in its own tables (gift cards, wallets, fees), register each one in the `boot()` method of a service provider before the dry run, with its amount columns and a scope that keeps the rows in the given currency codes. `shopper/upgrade` is a development dependency, so the call checks that the class exists:
```php
use Illuminate\Database\Query\Builder;
use Shopper\Upgrade\Console\ConvertCurrencyMinorUnits;

if (class_exists(ConvertCurrencyMinorUnits::class)) {
    ConvertCurrencyMinorUnits::add('gift_cards', ['balance'], fn (Builder $query, array $codes): Builder => $query->whereIn('currency_code', $codes));
}
```

A column that is not a plain amount, such as per-currency settings stored in the smallest unit inside a JSON column, takes a fourth argument: `fn (mixed $value, int $factor, array $codes): mixed` returns the converted value of each row in the scope.

Ask the developer to check one amount they know: a 500 HTG price stored as `500` needs the conversion, stored as `50000` does not (amounts written before 2.7 still hold HTG multiplied by 100, unless Step 7 ran on 2.x or on a 3.0 RC up to rc.10 and divided them). A 5.25 KWD price stored as `525` needs it, stored as `5250` does not. Check one amount per currency the store uses: when one needs the conversion and another does not, stop, the command converts all of them. Ask them to back up the database, then show them the dry run:
```bash
php artisan shopper:upgrade:convert-currency-minor-units --dry-run
```

The application must not write amounts between the deploy of the new code and the end of the conversion: the new code writes the new unit, the old code the old one, and the command cannot tell them apart. The developer puts the application in maintenance mode before deploying, runs the apply command in their own terminal, answers the prompt, then brings the application back up. The command refuses to write while the application is up. Never run it for them, never pass `--force`, never delete the `currency_minor_units_converted` setting:
```bash
php artisan down
# deploy the new code and run the migrations
php artisan shopper:upgrade:convert-currency-minor-units
php artisan up
```

The command stops without changing anything when a multiplied amount would exceed the integer limit of its column, and lists those tables. After the conversion, run `php artisan cache:clear`: the dashboard caches revenue and stats per currency for up to 30 minutes.

HTG is no longer in `zero_decimal_currencies()` (PHP) nor in `isNoDivisionCurrency()` of `@shopperlabs/shopper-types`. Custom code and storefronts that divide or multiply amounts by 100, or that treat HTG as a zero-decimal currency, use `10 ** currency_decimals($code)` in PHP and `currencyDecimals(code)` from `@shopperlabs/shopper-types` in TypeScript.

Payments captured before the conversion were sent to the provider in the old unit (Stripe charged 100 times less for HTG, 10 times less for the others). After the conversion their stored amount is the converted one, so a refund on such a payment can exceed what the provider captured: tell the developer to check those payments in the provider dashboard. Stripe charges BHD, JOD, KWD, OMR and TND only on accounts based in the United Arab Emirates and does not support LYD.

### Step 9: Update seeders and factories

All seed data must use smallest currency unit values:
```php
// Before
'amount' => 163 // Meant $163.00, setter did *100

// After
'amount' => 16300 // $163.00 in cents

// XAF (zero-decimal) stays the same
'amount' => 98000 // 98000 XAF
```

### Step 10: Run tests

```bash
php artisan test
```

Fix any remaining assertion failures — they will typically be values that are now 100x different.

## Key Rules

1. **DB always stores smallest unit** — cents for USD/EUR/GBP, raw for XAF/JPY
2. **`shopper_money_format($amount, $currency)` for display** — handles the division
3. **No manual `/ 100` or `* 100`** — the helper and MoneyInput handle conversion
4. **`currency_decimals($code)` gives the decimal places of the smallest unit** (0 for XAF/JPY, 2 for USD/EUR, 3 for KWD): divide or multiply by `10 ** currency_decimals($code)` in custom logic, never by a hardcoded 100
5. **Filament columns use `->currency()` macro** — not `->money()`
6. **MoneyInput component** — use `MoneyInput::make('field')->currency('USD')` in Filament forms for automatic hydrate/dehydrate
