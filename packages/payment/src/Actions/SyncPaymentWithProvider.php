<?php

declare(strict_types=1);

namespace Shopper\Payment\Actions;

use Shopper\Core\Models\Contracts\Order;
use Shopper\Payment\DataTransferObjects\WebhookResult;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Enum\WebhookAction;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Payment\PaymentManager;
use Shopper\Payment\Services\PaymentProcessingService;

final readonly class SyncPaymentWithProvider
{
    public function __construct(
        private PaymentManager $paymentManager,
        private PaymentProcessingService $payments,
    ) {}

    public function execute(Order $order, string $reference): void
    {
        if (! $order->refresh()->isAwaitingPayment()
            && ! PaymentTransaction::query()
                ->where('order_id', $order->getKey())
                ->where('type', TransactionType::Capture)
                ->where('status', TransactionStatus::Pending)
                ->where('reference', $reference)
                ->exists()
        ) {
            return;
        }

        $method = $order->paymentMethod;

        if ($method === null) {
            return;
        }

        $driver = $this->paymentManager->driver($method->driver ?? 'manual');

        if (! $driver->supportsRetrieval()) {
            return;
        }

        $state = $driver->retrievePayment($reference);

        if (! $state->success && ! in_array($state->status, ['canceled', 'failed'], true)) {
            return;
        }

        $action = WebhookAction::tryFrom($state->status);

        if (! in_array($action, [WebhookAction::Authorized, WebhookAction::Captured, WebhookAction::Canceled, WebhookAction::Failed], strict: true)) {
            return;
        }

        $this->payments->apply($order, $driver->code(), new WebhookResult(
            action: $action,
            reference: $reference,
            amount: $state->amount,
            data: $state->data,
        ));
    }
}
