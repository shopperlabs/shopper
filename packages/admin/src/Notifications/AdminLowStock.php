<?php

declare(strict_types=1);

namespace Shopper\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Models\Contracts\ShopperUser;

final class AdminLowStock extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Product $product,
        public int $stock,
    ) {
        $this->onQueue('notifications');
    }

    /**
     * @return array<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(ShopperUser&Model $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('shopper::mails.low_stock.subject', ['product' => $this->product->name]))
            ->greeting(__('shopper::mails.admin.greeting', ['name' => $notifiable->full_name]))
            ->line(__('shopper::mails.low_stock.body', [
                'product' => addcslashes($this->product->name, '\\['),
                'stock' => $this->stock,
                'threshold' => $this->product->security_stock,
            ]))
            ->action(
                __('shopper::notifications.database.view_product'),
                shopper()->route('shopper.products.edit', $this->product)
            );
    }
}
