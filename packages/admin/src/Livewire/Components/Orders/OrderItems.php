<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Orders;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Traits\HandlesAuthorizationExceptions;

class OrderItems extends Component
{
    use HandlesAuthorizationExceptions;
    use WithPagination;

    #[Locked]
    public Order $order;

    public int $perPage = 3;

    #[On('order.updated')]
    #[On('order.shipping.created')]
    public function render(): View
    {
        return view('shopper::livewire.components.orders.order-items', [
            'items' => $this->order
                ->items()
                // A product deleted after the sale keeps its thumbnail on the order.
                ->with([
                    'product' => fn (Relation $product) => $product->withoutGlobalScopes([SoftDeletingScope::class]),
                    'product.media',
                    'product.prices',
                ])
                ->simplePaginate($this->perPage),
        ]);
    }
}
