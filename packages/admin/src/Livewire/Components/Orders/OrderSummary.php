<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Orders;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Payment\Services\PaymentProcessingService;
use Shopper\Traits\HandlesAuthorizationExceptions;

class OrderSummary extends Component
{
    use HandlesAuthorizationExceptions;

    #[Locked]
    public Order $order;

    #[On('order.updated')]
    public function render(): View
    {
        $this->order->loadMissing(['shippingCarrier', 'paymentMethod', 'items', 'taxLines']);

        $carrier = $this->order->shippingCarrier;
        $paymentMethod = $this->order->paymentMethod;
        $subtotal = $this->order->total();
        $shippingPrice = $this->order->shipping_amount ?? 0;
        $taxAmount = $this->order->tax_amount ?? 0;
        $refunds = PaymentTransaction::query()
            ->where('order_id', $this->order->id)
            ->where('type', TransactionType::Refund)
            ->whereIn('status', [TransactionStatus::Success, TransactionStatus::Pending])
            ->oldest()
            ->get();

        return view('shopper::livewire.components.orders.order-summary', [
            'subtotal' => $subtotal,
            'shippingPrice' => $shippingPrice,
            'carrier' => $carrier,
            'shippingServiceName' => $this->order->shipping_service_name ?? $this->order->shipping_service_code,
            'taxAmount' => $taxAmount,
            'shippingTax' => $this->order->taxLines->isEmpty() ? null : (int) $this->order->taxLines->sum('amount'),
            'isTaxInclusive' => $this->order->tax_inclusive,
            'carrierLogoUrl' => $carrier?->logo(),
            'paymentLogoUrl' => $paymentMethod?->logo(),
            'itemsCount' => $this->order->items->count(),
            'total' => $this->order->price_amount !== null
                ? $this->order->price_amount
                : ($subtotal + $shippingPrice + ($this->order->tax_inclusive ? 0 : $taxAmount)),
            'refunds' => $refunds,
            'amountDue' => resolve(PaymentProcessingService::class)->amountDue($this->order),
            'netCollected' => $refunds->isEmpty()
                ? null
                : resolve(PaymentProcessingService::class)->capturedTotal($this->order)
                    - $refunds->filter->isSuccessful()->sum('amount'),
        ]);
    }
}
