<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Cart\Actions\CreateOrderFromCartAction;
use Shopper\Cart\CartManager;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\Product;
use Shopper\Core\Models\TaxRate;
use Shopper\Core\Models\TaxZone;
use Shopper\Livewire\Components\Orders\OrderSummary;
use Shopper\Payment\DataTransferObjects\WebhookResult;
use Shopper\Payment\Enum\WebhookAction;
use Shopper\Payment\Services\PaymentProcessingService;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    setupCurrencies();

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('orders.read');
    $this->actingAs($this->user, config('shopper.auth.guard'));
});

describe(OrderSummary::class, function (): void {
    it('shows the remaining balance of a partially paid order', function (): void {
        $order = Order::factory()->create([
            'payment_status' => PaymentStatus::Pending,
            'payment_method_id' => Shopper\Core\Models\PaymentMethod::factory()->create(['driver' => 'manual'])->id,
            'price_amount' => 5000,
            'currency_code' => 'USD',
        ]);
        resolve(PaymentProcessingService::class)->apply($order, 'manual', new WebhookResult(
            action: WebhookAction::Captured,
            reference: 'partial_payment',
            amount: 2000,
        ));

        Livewire::test(OrderSummary::class, ['order' => $order->refresh()])
            ->assertSeeText(__('shopper-core::status.payment.partially_paid'))
            ->assertSeeTextInOrder([__('shopper::pages/orders.amount_due'), shopper_money_format(3000, 'USD')]);
    });

    it('shows the tax charged on shipping under the tax total', function (): void {
        $currency = Currency::query()->where('code', 'USD')->first();
        $inventory = Inventory::factory()->create();

        $product = Product::factory()->standard()->create();
        $product->prices()->create(['amount' => 2500, 'currency_id' => $currency->id]);
        $product->load('prices');
        $product->mutateStock($inventory->id, 10);

        $country = Country::query()->where('cca2', 'US')->first()
            ?? Country::factory()->create(['cca2' => 'US', 'name' => 'United States']);

        $taxZone = TaxZone::factory()->create(['country_id' => $country->id, 'is_tax_inclusive' => false]);
        TaxRate::factory()->create(['tax_zone_id' => $taxZone->id, 'rate' => 10.00, 'is_default' => true]);

        $cart = Cart::factory()->create(['currency_code' => 'USD', 'customer_id' => $this->user->id]);
        $cartManager = resolve(CartManager::class);
        $cartManager->add($cart, $product);
        $cartManager->addAddress($cart, AddressType::Shipping, [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'address_1' => '123 Main St',
            'city' => 'New York',
            'postal_code' => '10001',
            'country_id' => $country->id,
        ]);
        $cart->update(['shipping_amount' => 700]);

        $order = resolve(CreateOrderFromCartAction::class)->execute($cart->refresh());

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertSeeTextInOrder([
                __('shopper::pages/orders.tax'),
                shopper_money_format(320, 'USD'),
                __('shopper::pages/orders.shipping_tax'),
                shopper_money_format(70, 'USD'),
            ]);
    });

    it('labels the subtotal with the tax mode frozen on the order', function (bool $inclusive, string $shown, string $hidden): void {
        $order = Order::factory()->hasItems(1)->create(['currency_code' => 'USD', 'tax_inclusive' => $inclusive]);

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertSeeText('('.__($shown).')')
            ->assertDontSeeText('('.__($hidden).')');
    })->with([
        'tax included' => [true, 'shopper::pages/settings/taxes.inclusive', 'shopper::pages/settings/taxes.exclusive'],
        'tax excluded' => [false, 'shopper::pages/settings/taxes.exclusive', 'shopper::pages/settings/taxes.inclusive'],
    ]);

    it('leaves the subtotal unlabelled on an order placed before its tax mode was stored', function (): void {
        $order = Order::factory()->hasItems(1)->create(['currency_code' => 'USD', 'tax_inclusive' => null]);

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertDontSeeText('('.__('shopper::pages/settings/taxes.inclusive').')')
            ->assertDontSeeText('('.__('shopper::pages/settings/taxes.exclusive').')');
    });

    it('hides the shipping tax line when the order has none', function (): void {
        $order = Order::factory()->hasItems(1)->create(['currency_code' => 'USD']);

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertDontSeeText(__('shopper::pages/orders.shipping_tax'));
    });

    it('shows the carrier and service of a live-carrier rate', function (): void {
        $carrier = Carrier::factory()->create(['name' => 'Atlas Freight', 'driver' => 'ups']);
        $order = Order::factory()->hasItems(1)->create([
            'currency_code' => 'USD',
            'shipping_amount' => 1295,
            'shipping_carrier_id' => $carrier->id,
            'shipping_service_code' => '03',
            'shipping_service_name' => 'Ground Saver',
        ]);

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertSeeTextInOrder([__('shopper::pages/orders.shipping_type'), 'Atlas Freight', 'Ground Saver']);
    });

    it('never prices shipping from the current price of the order shipping option', function (): void {
        $order = Order::factory()->create([
            'currency_code' => 'USD',
            'shipping_option_id' => CarrierOption::factory()->create(['price' => 4200])->id,
        ]);

        Livewire::test(OrderSummary::class, ['order' => $order])
            ->assertDontSeeText(shopper_money_format(4200, 'USD'));
    });
})->group('livewire', 'orders');
