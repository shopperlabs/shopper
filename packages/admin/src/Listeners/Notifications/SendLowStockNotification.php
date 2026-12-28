<?php

declare(strict_types=1);

namespace Shopper\Listeners\Notifications;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Shopper\Concerns\ResolvesAdministrators;
use Shopper\Core\Events\Products\ProductStockLow;
use Shopper\Notifications\AdminLowStock;

final class SendLowStockNotification implements ShouldQueue
{
    use ResolvesAdministrators;

    public string $queue = 'notifications';

    public function handle(ProductStockLow $event): void
    {
        $product = $event->product;
        $recipients = $this->administrators();

        if ($recipients->isEmpty()) {
            return;
        }

        if (config('shopper.admin.notifications.database.enabled')) {
            Notification::make()
                ->title(__('shopper::notifications.database.low_stock.title'))
                ->body(__('shopper::notifications.database.low_stock.body', [
                    'product' => e($product->name),
                    'stock' => $event->stock,
                    'threshold' => $product->security_stock,
                ]))
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->warning()
                ->actions([
                    Action::make('view')
                        ->label(__('shopper::notifications.database.view_product'))
                        ->url(shopper()->route('shopper.products.edit', $product))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipients, isEventDispatched: true);
        }

        rescue(fn () => NotificationFacade::send($recipients, new AdminLowStock($product, $event->stock)));
    }
}
