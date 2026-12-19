# Shopper Payment

The payment layer of [Shopper](https://shopperphp.com): the payment driver contract and
manager, the manual driver, the payment state machine of an order, refunds, the inbound webhook
ledger and the reconciliation command. Providers such as [`shopper/stripe`](https://github.com/shopperlabs/stripe)
register their driver on it.

This package is installed with [`shopper/framework`](https://github.com/shopperlabs/shopper).
It is not meant to be required on its own.

A successful driver response can still require customer action or provider processing.
Authorization and capture results with status `pending`, `requires_action` or `processing`
are recorded as pending transactions and do not advance the order's payment status.

A confirmed capture below the order total sets `partially_paid`. The order stays unpaid for
fulfillment and downloads. `PaymentProcessingService::amountDue()` returns the remaining
balance in minor units; a refund issued before full payment increases that balance.
The store API exposes it as `amount_due`, and the admin shows it on partially paid orders.
Initiating another payment for the order requests this balance.

`PaymentProcessingService::capture()` accepts one capture per payment reference. Repeating
a confirmed capture returns its recorded amount; an in-flight request returns a pending
result without contacting the provider again. A timeout leaves the capture pending until
a webhook or provider reconciliation resolves it. An explicit `failed` or `canceled` state
releases the reservation; an authorization alone does not prove that the capture failed.
Drivers without retrieval or webhooks
require an explicit settlement through `PaymentProcessingService::apply()` after checking
the provider. A balance payment uses a new reference; multiple captures against the same
authorization are outside this service's current contract.

For `captured` results, drivers report the cumulative received amount under the payment
reference, including zero. Webhooks and reconciliation update that total when it increases;
repeated or older snapshots do not add another capture. A capture webhook or automatic
capture result without an amount is rejected with `PaymentException`. Successful explicit
capture responses without an amount use the requested amount for drivers such as the manual driver.

Partially paid orders can be refunded up to their collected funds. Refunds are bounded by
both the order's refundable total and the selected payment reference. The admin refunds
one reference at a time, starting with the latest refundable capture. Returning all collected
funds sets `refunded` and closes the remaining balance once no capture remains in flight.
Outstanding captures are reconciled even if the order was closed in the meantime. A new
receipt after a refund restores the payment status from the funds still held, and those funds
remain refundable; an older capture snapshot does not undo a refund. A failed refund restores
the amount still held without making an underpaid order paid.

Refund amounts must be positive integers in the currency's minor unit.
`PaymentProcessingService::refund()` throws `PaymentException` for zero or negative amounts
before calling the payment driver or recording a transaction.

Read the [documentation](https://docs.shopperphp.com) to learn how Shopper works.
