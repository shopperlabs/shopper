<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Shopper\Core\Enum\ImportStatus;
use Shopper\Core\Events\Orders\OrderCreated;
use Shopper\Core\Events\Orders\OrderPaid;
use Shopper\Core\Events\Products\ProductImportCompleted;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\ProductImport;
use Shopper\Listeners\Notifications\SendNewOrderNotification;
use Shopper\Listeners\Notifications\SendOrderPaidNotification;
use Shopper\Listeners\Notifications\SendPaymentFailedNotification;
use Shopper\Listeners\Notifications\SendProductImportCompletedNotification;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Events\PaymentFailed;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    Event::fake([OrderCreated::class, OrderPaid::class, PaymentFailed::class]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(config('shopper.admin.roles.admin'));

    $this->manager = User::factory()->create();
    $this->manager->assignRole(config('shopper.admin.roles.manager'));

    $this->customer = User::factory()->create();
    $this->customer->assignRole(config('shopper.admin.roles.user'));
});

it('stores a database notification for every administrator when an order is created', function (): void {
    $order = Order::factory()->create();

    (new SendNewOrderNotification)->handle(new OrderCreated($order));

    expect($this->admin->fresh()->notifications)->toHaveCount(1)
        ->and($this->manager->fresh()->notifications)->toHaveCount(1)
        ->and($this->customer->fresh()->notifications)->toHaveCount(0);

    expect($this->admin->fresh()->notifications->first()->data)
        ->toHaveKey('format', 'filament');
});

it('stores a database notification when an order is paid', function (): void {
    $order = Order::factory()->create();

    (new SendOrderPaidNotification)->handle(new OrderPaid($order));

    expect($this->admin->fresh()->notifications)->toHaveCount(1)
        ->and($this->manager->fresh()->notifications)->toHaveCount(1)
        ->and($this->customer->fresh()->notifications)->toHaveCount(0);
});

it('stores a database notification when a payment fails', function (): void {
    $order = Order::factory()->create();

    (new SendPaymentFailedNotification)->handle(
        new PaymentFailed($order, TransactionType::Capture, 'card_declined')
    );

    expect($this->admin->fresh()->notifications)->toHaveCount(1)
        ->and($this->manager->fresh()->notifications)->toHaveCount(1)
        ->and($this->customer->fresh()->notifications)->toHaveCount(0);
});

it('uses the refund copy when a refund fails', function (): void {
    $order = Order::factory()->create();

    (new SendPaymentFailedNotification)->handle(
        new PaymentFailed($order, TransactionType::Refund, 'insufficient_funds')
    );

    expect($this->admin->fresh()->notifications->first()->data)
        ->toHaveKey('title', __('shopper::notifications.database.refund_failed.title'));
});

it('uses the voided copy when an authorization is voided after shipping', function (): void {
    $order = Order::factory()->create();

    (new SendPaymentFailedNotification)->handle(
        new PaymentFailed($order, TransactionType::Cancel)
    );

    expect($this->admin->fresh()->notifications->first()->data)
        ->toHaveKey('title', __('shopper::notifications.database.payment_voided.title'));
});

it('warns when an import completed with errors even if every row was imported', function (ImportStatus $status, string $expected): void {
    $import = new ProductImport(['status' => $status, 'imported_count' => 3, 'failed_count' => 0]);

    (new SendProductImportCompletedNotification)->handle(new ProductImportCompleted($import));

    expect($this->admin->fresh()->notifications->first()->data)->toHaveKey('status', $expected);
})->with([
    'image downloads failed' => [ImportStatus::CompletedWithErrors, 'warning'],
    'everything imported' => [ImportStatus::Completed, 'success'],
]);

it('links the order from the app url whatever the request that placed it', function (): void {
    config()->set('app.url', 'https://shop.test/boutique');
    app('url')->setRequest(Request::create(
        uri: 'https://attacker.test/boutique/api/store/carts/complete',
        server: ['SCRIPT_FILENAME' => '/var/www/public/index.php', 'SCRIPT_NAME' => '/boutique/index.php'],
    ));
    $order = Order::factory()->create();

    (new SendNewOrderNotification)->handle(new OrderCreated($order));

    expect(data_get($this->admin->fresh()->notifications->first()->data, 'actions.0.url'))
        ->toBe("https://shop.test/boutique/cpanel/orders/{$order->getRouteKey()}/detail");
});

it('links the products from the app url whatever the request that ran the import', function (): void {
    config()->set('app.url', 'https://shop.test');
    app('url')->setRequest(Request::create('https://attacker.test/cpanel/products/import'));
    $import = new ProductImport(['status' => ImportStatus::Completed, 'imported_count' => 1, 'failed_count' => 0]);

    (new SendProductImportCompletedNotification)->handle(new ProductImportCompleted($import));

    expect(data_get($this->admin->fresh()->notifications->first()->data, 'actions.0.url'))
        ->toBe('https://shop.test/cpanel/products');
});

it('does not send notifications when there is no administrator', function (): void {
    $this->admin->removeRole(config('shopper.admin.roles.admin'));
    $this->manager->removeRole(config('shopper.admin.roles.manager'));

    $order = Order::factory()->create();

    (new SendNewOrderNotification)->handle(new OrderCreated($order));

    expect($this->customer->fresh()->notifications)->toHaveCount(0);
});
