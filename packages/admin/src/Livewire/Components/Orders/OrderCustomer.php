<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Orders;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Models\Contracts\ShopperUser;
use Shopper\Traits\HandlesAuthorizationExceptions;

/**
 * @property-read ShopperUser|null $customer
 */
class OrderCustomer extends Component
{
    use HandlesAuthorizationExceptions;

    #[Locked]
    public Order $order;

    #[Computed]
    public function customer(): ?ShopperUser
    {
        $userModel = config('auth.providers.users.model');

        return $userModel::query()
            ->withCount('orders')
            ->find($this->order->customer_id);
    }

    #[Computed]
    public function customerUrl(): ?string
    {
        $userModel = config('auth.providers.users.model');

        return $userModel::query()->customers()->whereKey($this->order->customer_id)->exists()
            ? route('shopper.customers.show', $this->order->customer_id)
            : null;
    }

    public function render(): View
    {
        $this->order->loadMissing(['shippingAddress', 'billingAddress']);

        return view('shopper::livewire.components.orders.order-customer', [
            'email' => $this->customer->email ?? $this->order->email,
            'shippingAddress' => $this->order->shippingAddress,
            'billingAddress' => $this->order->billingAddress,
        ]);
    }
}
