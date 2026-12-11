---
name: shopper-upgrade-contracts
description: Guides migration of model contracts moved across packages (ShopperUser, Cart, CartLine), the new required methods on the PaymentDriver and Order contracts (promotions, shippingCarrier), and the Order::refund() relationship renamed to refunds(). Needed when upgrading to Shopper 3.x if the app has custom payment drivers, a custom Order or Cart model, or type-hints on the moved contracts.
license: MIT
metadata:
    author: shopperlabs
---

# Shopper Upgrade: Contract Changes

You are upgrading a project from Shopper 2.x to 3.x. Some model contracts moved to other packages, and two contracts gained methods that custom implementations must add.

## Pre-check

```bash
grep -rEl "Shopper\\\\Core\\\\Models\\\\Contracts\\\\(ShopperUser|Cart|CartLine)|implements PaymentDriver|PaymentDriver\b|->refund\b[^(]|->refund$|function refund\(\)" app/ --include="*.php" 2>/dev/null
```

If **no results**, this upgrade does not apply. Skip it and inform the user.

## Contracts moved across packages

`php artisan shopper:upgrade:rector` rewrites these references automatically (imports, type-hints, `implements`). Run it first.

| 2.x                                         | 3.x                                      |
|---------------------------------------------|------------------------------------------|
| `Shopper\Core\Models\Contracts\ShopperUser` | `Shopper\Models\Contracts\ShopperUser`   |
| `Shopper\Core\Models\Contracts\Cart`        | `Shopper\Cart\Models\Contracts\Cart`     |
| `Shopper\Core\Models\Contracts\CartLine`    | `Shopper\Cart\Models\Contracts\CartLine` |

```bash
php artisan shopper:upgrade:rector
```

## New required method: PaymentDriver::mode()

Every class implementing `Shopper\Payment\Contracts\PaymentDriver` must now declare `mode()`. Without it the class is no longer a valid implementation and PHP throws a fatal error.

```php
use Shopper\Payment\Enum\PaymentMode;

/**
 * Return the live/test mode of the driver, or null when the driver has no
 * such notion (manual providers, unconfigured drivers).
 */
public function mode(): ?PaymentMode
{
    // Return PaymentMode::Live or PaymentMode::Test based on your driver's
    // configuration, or null when it does not apply.
    return $this->isLiveMode() ? PaymentMode::Live : PaymentMode::Test;
}
```

`PaymentMode` has two cases: `PaymentMode::Live` and `PaymentMode::Test`.

## Refunds that settle later: PaymentDriver::refundPayment()

`PaymentProcessingService::refund()` treats a `refundPayment()` result with `success: true`, `status: 'pending'` and a reference as a refund the provider has not settled yet. It journalizes a pending transaction, leaves the order's payment status alone, holds the amount against the refundable balance, and waits for a webhook carrying the same refund id.

A custom driver that already returns that pair must put the provider's id for the refund in `reference`, never the payment reference. With the payment reference, the second partial refund of an order is dropped from the journal and the first one never settles.

```php
// refundPayment()
return PaymentResult::pendingRefund($providerRefundId, $amount);

// handleWebhook(), once the provider reports the outcome
return new WebhookResult(
    action: WebhookAction::Refunded, // or WebhookAction::RefundFailed
    reference: $paymentReference,
    amount: $amount,
    data: ['refund_id' => $providerRefundId, 'failure_message' => $reason],
    eventId: $providerEventId,
);
```

A driver can also implement the optional `Shopper\Payment\Contracts\RetrievesRefunds` contract. `shopper:payments:reconcile --pull` then asks it for the state of the refunds left pending past the `--minutes` delay, and settles them when the webhook never came:

```php
public function retrieveRefund(string $refundId): PaymentResult
{
    // pending: PaymentResult::pendingRefund($refundId)
    // confirmed: new PaymentResult(success: true, status: 'refunded', reference: $refundId)
    // failed: PaymentResult::failed($reason, $refundId)
}
```

A successful result is settled as a confirmed refund and a failed one as a final failure, which gives the amount back to the refundable balance. Any provider state that is neither (processing, queued, a lookup that did not answer) must come back as `PaymentResult::pendingRefund()` or throw.

A driver without it is left alone: its pending refunds wait for the webhook.

A driver whose refunds settle at once keeps returning `success: true` with any status other than `pending`.

A `WebhookAction::RefundFailed` is final, including on a refund the provider had confirmed: the transaction becomes failed, `PaymentFailed` is dispatched, and the order's payment status steps back from `refunded` or `partially_refunded` to what the remaining refunds give. Code that treats `refunded` as a terminal payment status must allow for that.

`WebhookAction::RefundFailed` is a new case: a `match` on `WebhookAction` without a `default` arm must handle it.

### Callers of PaymentProcessingService::refund()

`refund()` takes a fifth, optional argument: the idempotency key of the refund request.

```php
$result = $payments->refund($order, $reference, $amount, $reason, idempotencyKey: $requestId);

if ($result->isPending()) {
    // accepted by the provider, not settled: the payment status has not changed yet
}
```

Generate the key once per refund the merchant asks for (a UUID stored with the form or the job) and send it again on every retry. A call that repeats a key already journalized for the order returns the state of that refund without calling the provider, so a double submit or a retried job refunds once. A refund that failed keeps its key: issue a new key to try again.

A key names one refund of one amount: repeating it with another amount throws a `PaymentException`. Do not derive it from the order alone (`"refund-{$order->id}"`), or the second partial refund of the order is refused.

Call `refund()` outside any open database transaction: it locks the order and reads the refunds on file, and on MySQL a transaction opened earlier would read them from a stale snapshot.

Without a key every call is a new refund. The key derived from the order, the reference, the amount and the number of refunds on file is gone: code that relied on two identical calls collapsing into one refund must now pass its own key.

Code that reads `$result->success` as "the customer has the money" must check `$result->isPending()` first.

The key is stored in the new `idempotency_key` column of `payment_transactions`, unique per order. Run the migrations.

A custom driver receives the key in `$context['idempotency_key']` as before. A driver whose provider can attach data to a refund should return the key in `data['idempotency_key']` of its `Refunded` and `RefundFailed` webhook results: a refund journalized by its webhook after the answer to `refundPayment()` was lost then carries the key, and the retry finds it.

## New required method: Order::promotions()

If the app uses a **custom Order model** that implements `Shopper\Core\Models\Contracts\Order` from scratch (not one that extends `Shopper\Core\Models\Order`), it must add the `promotions()` relationship:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;
use Shopper\Core\Models\OrderPromotion;

public function promotions(): HasMany
{
    return $this->hasMany(OrderPromotion::class, 'order_id');
}
```

Most projects extend the default `Shopper\Core\Models\Order` and inherit this automatically — no change needed in that case.

## New required method: Order::shippingCarrier()

An order keeps the carrier and the service its delivery was bought with, in the new `shipping_carrier_id`, `shipping_service_code` and `shipping_service_name` columns. `shipping_option_id` still points to the manual `CarrierOption`, and stays empty for a rate quoted by a carrier API (UPS, FedEx, USPS). The cart keeps the service name of the selected rate in the new `carts.shipping_service_name` column. Run the migrations.

A **custom Order model** that implements `Shopper\Core\Models\Contracts\Order` from scratch must add the relationship:

```php
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Shopper\Core\Models\Carrier;

public function shippingCarrier(): BelongsTo
{
    return $this->belongsTo(Carrier::class, 'shipping_carrier_id');
}
```

A model that extends `Shopper\Core\Models\Order` inherits it.

The id of a live-carrier shipping option is now `{carrier slug}:{service code}`, like a manual option, where it was `{driver}:{service code}`. Its `carrier_code` attribute carries the carrier slug instead of the driver code (`ups-account` instead of `ups`). A storefront that built `ups:03` by hand must use the `id` returned by `GET /store/carts/{cart}/shipping-options`. Renaming a carrier in the admin no longer changes its slug, so these ids stay stable. A carrier saved without a slug uses its name in the id, and gets a slug the first time it is renamed in the admin.

A storefront that calls `CartManager::setShippingMethod()` itself, instead of the Store API, should pass the service name of the selected rate as the fourth argument. Without it, an order placed with a live rate keeps the carrier and the service code, but no service name.

A cart that selected a live rate before the upgrade has no service name. When its carrier slug equals the driver code (`ups:03` stays `ups:03`), completion through the Store API fills the name from the new quote, as long as the carrier still quotes that service. Otherwise the cart still holds the old id:

- payment not collected yet: payment session creation and completion answer 422 `shipping_option_unavailable` and the customer picks the shipping again;
- payment already collected: the order keeps the amount paid, but without service name, and its carrier is the one whose slug equals the old driver code (or, among the zone carriers without slug, whose name equals it), if any. The admin shows the raw service code.

A second migration fills the new columns of orders placed before the upgrade from their shipping option (carrier, option `public_id` as service code, option name as service name) and copies the current price of the option into `shipping_amount` when the order has none, so the admin, the Store API and the `order.*` webhooks read the same values. The admin no longer falls back to `shippingOption` for the carrier, the service or the shipping price. `shopper:upgrade:fix-zero-decimal-currencies` divides that `shipping_amount` too, whether it runs before or after the migration. On a large `orders` table, run them in maintenance mode (`php artisan down`): the first one adds an indexed foreign key (MySQL rebuilds the table for it) and the second updates those orders in two statements, and both block writes to `orders` until they finish.

The admin no longer deletes a carrier that has orders. Deleting it from code sets `shipping_carrier_id` to `null` on its orders.

## Renamed relationship: Order::refund() is now Order::refunds()

An order keeps one `OrderRefund` per refund: `PaymentProcessingService` writes it with the refund transaction and updates its status (`pending`, `refunded`, `rejected`) when the provider settles or rejects the refund. The `refund(): HasOne` relationship is replaced by `refunds(): HasMany`.

```php
// 2.x
$order->refund?->amount;

// 3.x
use Shopper\Core\Enum\OrderRefundStatus;

$order->refunds->where('status', OrderRefundStatus::Refunded)->sum('amount');
```

A custom Order model that implements `Shopper\Core\Models\Contracts\Order` from scratch must rename the method:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;
use Shopper\Core\Models\OrderRefund;

public function refunds(): HasMany
{
    return $this->hasMany(OrderRefund::class);
}
```

A storefront that asks the Store API for `include=refund` on an order must ask for `include=refunds`, which returns a list.

## Search patterns

```bash
grep -rn "implements PaymentDriver\|implements Order\b\|Shopper\\\\Core\\\\Models\\\\Contracts" app/ --include="*.php"
grep -rn -A15 "function refundPayment" app/ --include="*.php" | grep "'pending'"
grep -rn "match (.*WebhookAction\|WebhookAction::" app/ --include="*.php"
grep -rnE -e "->refund\b[^(]|->refund$|function refund\(\)|include=.*\brefund\b" app/ resources/ --include="*.php" --include="*.ts" --include="*.tsx" --include="*.vue"
```

Add the missing methods, then verify the app boots and the payment drivers resolve.
