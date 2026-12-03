<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Orders;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Contracts\TaxZone;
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
        $this->order->loadMissing(['shippingOption', 'shippingCarrier', 'paymentMethod', 'items', 'taxLines', 'zone.countries']);

        $shippingOption = $this->order->shippingOption;
        $carrier = $this->order->shippingCarrier ?? $shippingOption?->carrier;
        $paymentMethod = $this->order->paymentMethod;
        $subtotal = $this->order->total();
        $shippingPrice = $this->order->shipping_amount ?? $shippingOption?->price ?? 0; // @phpstan-ignore nullsafe.neverNull
        $taxAmount = $this->order->tax_amount ?? 0;
        $isTaxInclusive = $this->resolveTaxInclusivity();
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
            'shippingServiceName' => $this->order->shipping_service_name ?? $shippingOption->name ?? $this->order->shipping_service_code,
            'taxAmount' => $taxAmount,
            'shippingTax' => $this->order->taxLines->isEmpty() ? null : (int) $this->order->taxLines->sum('amount'),
            'isTaxInclusive' => $isTaxInclusive,
            'carrierLogoUrl' => $carrier?->logo(),
            'paymentLogoUrl' => $paymentMethod?->logo(),
            'itemsCount' => $this->order->items->count(),
            'total' => $this->order->price_amount !== null
                ? $this->order->price_amount
                : ($subtotal + $shippingPrice + ($isTaxInclusive ? 0 : $taxAmount)),
            'refunds' => $refunds,
            'netCollected' => $refunds->isEmpty()
                ? null
                : resolve(PaymentProcessingService::class)->capturedTotal($this->order)
                    - $refunds->filter->isSuccessful()->sum('amount'),
        ]);
    }

    private function resolveTaxInclusivity(): bool
    {
        $zone = $this->order->zone;

        if (! $zone) {
            return false;
        }

        $country = $zone->countries()->first();

        if (! $country) {
            return false;
        }

        $taxZone = resolve(TaxZone::class)::query()
            ->where('country_id', $country->id)
            ->first();

        if (! $taxZone) {
            return false;
        }

        return $taxZone->is_tax_inclusive;
    }
}
