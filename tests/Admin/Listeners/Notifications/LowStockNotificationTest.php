<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Product;
use Shopper\Notifications\AdminLowStock;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    [$this->admin, $this->manager, $this->customer] = User::factory()->count(3)->create();
    $this->admin->assignRole(config('shopper.admin.roles.admin'));
    $this->manager->assignRole(config('shopper.admin.roles.manager'));
    $this->customer->assignRole(config('shopper.admin.roles.user'));

    $this->inventory = Inventory::factory()->create(['is_default' => true]);
    $this->product = Product::factory()->standard()->create(['name' => 'Oak [table](https://evil.test) <120 cm', 'security_stock' => 5]);
    $this->product->mutateStock($this->inventory->id, 6);
    $this->productUrl = "https://shop.test/cpanel/products/{$this->product->id}/edit";

    config()->set('app.url', 'https://shop.test');
    app('url')->setRequest(Request::create('https://attacker.test/api/store/carts/complete'));
});

it('emails the administrators and managers when a product reaches its safety stock', function (bool $bellEnabled): void {
    config()->set('shopper.admin.notifications.database.enabled', $bellEnabled);
    Notification::fake();

    $this->product->decreaseStock($this->inventory->id);

    Notification::assertSentTo([$this->admin, $this->manager], AdminLowStock::class, function (AdminLowStock $notification, array $channels, User $user): bool {
        $mail = $notification->toMail($user);

        return $notification instanceof ShouldQueue
            && $channels === ['mail']
            && $mail->subject === 'Low stock: Oak [table](https://evil.test) <120 cm'
            && str_contains((string) $mail->render(), 'The stock of Oak [table](https://evil.test) &lt;120 cm is down to 5. Its safety stock is 5.')
            && $mail->actionUrl === $this->productUrl;
    });
    Notification::assertNotSentTo($this->customer, AdminLowStock::class);
})->with(['bell on' => true, 'bell off' => false]);

it('adds the alert to the bell only when database notifications are enabled', function (bool $enabled): void {
    config()->set('shopper.admin.notifications.database.enabled', $enabled);

    $this->product->decreaseStock($this->inventory->id);

    expect($this->admin->notifications->pluck('data.actions.0.url', 'data.body')->all())
        ->toBe($enabled ? ['Oak [table](https://evil.test) &lt;120 cm: 5 left, for a safety stock of 5.' => $this->productUrl] : [])
        ->and($this->customer->notifications()->count())->toBe(0);
})->with(['bell on' => true, 'bell off' => false]);

it('never breaks the sale when the mail server is down', function (): void {
    config()->set('mail.default', 'smtp');
    config()->set('mail.mailers.smtp', ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]);
    Mail::purge('smtp');

    $this->product->decreaseStock($this->inventory->id);

    expect($this->product->getStock())->toBe(5);
});
