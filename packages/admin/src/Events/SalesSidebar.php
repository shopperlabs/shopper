<?php

declare(strict_types=1);

namespace Shopper\Events;

use Illuminate\Database\Eloquent\Builder;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Order;
use Shopper\Feature;
use Shopper\Sidebar\AbstractAdminSidebar;
use Shopper\Sidebar\Contracts\Builder\Group;
use Shopper\Sidebar\Contracts\Builder\Item;
use Shopper\Sidebar\Contracts\Builder\Menu;

final class SalesSidebar extends AbstractAdminSidebar
{
    public function extendWith(Menu $menu): Menu
    {
        $count = Order::query()
            ->where('status', OrderStatus::New)
            ->where('payment_status', '<>', PaymentStatus::Refunded)
            ->whereNot(fn (Builder $query): Builder => $query->unpaidOnline())
            ->count();

        $menu->group(__('shopper::layout.sidebar.sales'), function (Group $group) use ($count): void {
            $group->weight(3);
            $group->setAuthorized();
            $group->collapsible();

            $group->item(__('shopper::pages/orders.menu'), function (Item $item) use ($count): void {
                $item->weight(1);
                $item->setAuthorized($this->user->hasPermissionTo('orders.browse'));

                if ($count > 0) {
                    $item->badge($count)->color('warning');
                }

                $item->useSpa();
                $item->route('shopper.orders.index');
                $item->setIcon('phosphor-shopping-bag');

                $item->item(__('shopper::pages/orders.shipments'), function (Item $item): void {
                    $item->weight(1);
                    $item->setAuthorized($this->user->hasPermissionTo('orders.browse'));
                    $item->useSpa();
                    $item->route('shopper.orders.shipments');
                });

                $item->item(__('shopper::pages/orders.abandoned_carts.menu'), function (Item $item): void {
                    $item->weight(2);
                    $item->setAuthorized($this->user->hasPermissionTo('orders.browse'));
                    $item->useSpa();
                    $item->route('shopper.orders.abandoned-carts');
                });

                $item->item(__('shopper::pages/orders.refunds.title'), function (Item $item): void {
                    $item->weight(3);
                    $item->setAuthorized($this->user->hasPermissionTo('orders.browse'));
                    $item->useSpa();
                    $item->route('shopper.orders.refunds');
                });
            });

            if (Feature::enabled('discount')) {
                $group->item(__('shopper::pages/discounts.menu'), function (Item $item): void {
                    $item->weight(2);
                    $item->setAuthorized($this->user->hasPermissionTo('discounts.browse'));
                    $item->useSpa();
                    $item->route('shopper.discounts.index');
                    $item->setIcon('phosphor-seal-percent');
                });
            }

            if (Feature::enabled('campaign')) {
                $group->item(__('shopper::pages/campaigns.menu'), function (Item $item): void {
                    $item->weight(3);
                    $item->setAuthorized($this->user->hasPermissionTo('campaigns.browse'));
                    $item->useSpa();
                    $item->route('shopper.campaigns.index');
                    $item->setIcon('phosphor-megaphone');
                });
            }
        });

        return $menu;
    }
}
