<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Actions\ReserveCampaignBudget;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Jobs\SyncOrderPromotionsJob;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Payment\DataTransferObjects\PaymentResult;
use Shopper\Payment\Drivers\Driver;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Exceptions\PaymentException;
use Shopper\Payment\Facades\Payment;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Payment\Services\PaymentProcessingService;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Core\TestCase::class);

beforeEach(function (): void {
    $this->driverCalls = collect();

    $calls = $this->driverCalls;

    Payment::extend('guarded', fn (): Driver => new class($calls) extends Driver
    {
        public function __construct(
            private readonly Illuminate\Support\Collection $calls,
        ) {}

        public function code(): string
        {
            return 'guarded';
        }

        public function name(): string
        {
            return 'Guarded';
        }

        public function isConfigured(): bool
        {
            return true;
        }

        public function initiatePayment(int $amount, string $currency, array $context = []): PaymentResult
        {
            return new PaymentResult(success: true, status: 'pending', reference: 'pi_guard', amount: $amount);
        }

        public function capturePayment(string $reference, ?int $amount = null): PaymentResult
        {
            $this->calls->push('capture');

            return new PaymentResult(success: true, status: 'captured', reference: $reference, amount: $amount);
        }

        public function refundPayment(string $reference, int $amount, ?string $reason = null, array $context = []): PaymentResult
        {
            $this->calls->push('refund');

            return new PaymentResult(success: true, status: 'refunded', reference: $reference, amount: $amount);
        }
    });

    $this->method = PaymentMethod::factory()->create(['driver' => 'guarded']);
    $this->service = resolve(PaymentProcessingService::class);
});

function paidOrder(PaymentMethod $method, int $amount = 5000): Order
{
    $order = Order::factory()->create([
        'payment_method_id' => $method->id,
        'price_amount' => $amount,
        'currency_code' => 'USD',
        'status' => OrderStatus::Processing,
        'payment_status' => PaymentStatus::Paid,
    ]);

    PaymentTransaction::query()->create([
        'order_id' => $order->id,
        'payment_method_id' => $method->id,
        'driver' => 'guarded',
        'type' => TransactionType::Capture,
        'status' => TransactionStatus::Success,
        'amount' => $amount,
        'currency_code' => 'USD',
        'reference' => 'pi_guard',
    ]);

    return $order;
}

it('rejects a non-positive refund amount without side effects', function (string $driver, int $amount): void {
    $method = $driver === 'manual'
        ? PaymentMethod::factory()->create(['driver' => 'manual'])
        : $this->method;

    $order = Order::factory()->create([
        'payment_method_id' => $method->id,
        'price_amount' => 5000,
        'currency_code' => 'USD',
        'payment_status' => PaymentStatus::Paid,
    ]);

    Bus::fake([SyncOrderPromotionsJob::class]);

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: $amount))
        ->toThrow(PaymentException::class, "Cannot refund {$amount}: the amount must be greater than zero.");

    expect($this->driverCalls)->toBeEmpty()
        ->and($this->service->getTransactions($order))->toBeEmpty()
        ->and($this->service->refundableAmount($order))->toBe(5000)
        ->and($order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->refunds()->exists())->toBeFalse();

    Bus::assertNotDispatched(SyncOrderPromotionsJob::class);
})->with(['manual', 'guarded'])->with(['zero' => 0, 'negative' => -1000]);

it('preserves the remaining balance and idempotency key after rejecting a refund amount', function (int $amount): void {
    $order = paidOrder($this->method);

    $this->service->refund($order, 'pi_guard', amount: 2000, idempotencyKey: 'refund-1');

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: $amount, idempotencyKey: 'refund-2'))
        ->toThrow(PaymentException::class, "Cannot refund {$amount}: the amount must be greater than zero.");

    expect($this->driverCalls->all())->toBe(['refund'])
        ->and($this->service->getTransactions($order))->toHaveCount(2)
        ->and($this->service->refundableAmount($order))->toBe(3000)
        ->and($order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded);

    $this->service->refund($order, 'pi_guard', amount: 3000, idempotencyKey: 'refund-2');

    expect($this->driverCalls->all())->toBe(['refund', 'refund'])
        ->and($this->service->refundableAmount($order))->toBe(0)
        ->and($order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
})->with(['zero' => 0, 'negative' => -1000]);

it('allows a refund of one minor currency unit', function (): void {
    $order = paidOrder($this->method);

    $refund = $this->service->refund($order, 'pi_guard', amount: 1);

    expect($refund->success)->toBeTrue()
        ->and($refund->amount)->toBe(1)
        ->and($this->driverCalls->all())->toBe(['refund'])
        ->and($this->service->refundableAmount($order))->toBe(4999)
        ->and($order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded);
});

it('rejects a refund on an order that was never paid', function (): void {
    $order = Order::factory()->create([
        'payment_method_id' => $this->method->id,
        'price_amount' => 5000,
        'payment_status' => PaymentStatus::Pending,
    ]);

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: 1000))
        ->toThrow(PaymentException::class);

    expect($this->driverCalls)->toBeEmpty();
});

it('rejects a refund exceeding the captured amount', function (): void {
    $order = paidOrder($this->method);

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: 999999))
        ->toThrow(PaymentException::class);

    expect($this->driverCalls)->toBeEmpty();
});

it('rejects a refund exceeding what remains after previous refunds', function (): void {
    $order = paidOrder($this->method);

    $this->service->refund($order, 'pi_guard', amount: 3000);

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: 3000))
        ->toThrow(PaymentException::class);

    expect($this->driverCalls->all())->toBe(['refund']);
});

it('allows refunding exactly the remaining amount and marks the order refunded', function (): void {
    $order = paidOrder($this->method);

    $this->service->refund($order, 'pi_guard', amount: 3000);
    $this->service->refund($order, 'pi_guard', amount: 2000);

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
});

it('releases every campaign the order reserved once it is fully refunded', function (): void {
    $order = paidOrder($this->method);
    $first = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
    $second = Campaign::factory()->withSpendBudget(amount: 100_000)->create();

    resolve(ReserveCampaignBudget::class)->execute($first, spend: 2000, orderId: $order->id);
    resolve(ReserveCampaignBudget::class)->execute($second, spend: 1000, orderId: $order->id);

    $this->service->refund($order, 'pi_guard', amount: 3000);

    expect($first->fresh()->spent_amount)->toBe(2000)
        ->and($second->fresh()->spent_amount)->toBe(1000);

    $this->service->refund($order, 'pi_guard', amount: 2000);

    expect($first->fresh()->spent_amount)->toBe(0)
        ->and($second->fresh()->spent_amount)->toBe(0);
});

it('gives the discount use back only once the order is fully refunded', function (): void {
    $order = paidOrder($this->method);
    $discount = Discount::factory()->create(['total_use' => 1]);

    redeemDiscountOn($order, $discount);

    $this->service->refund($order, 'pi_guard', amount: 3000);

    expect($discount->fresh()->total_use)->toBe(1);

    DB::transaction(function () use ($order, $discount): void {
        $this->service->refund($order, 'pi_guard', amount: 2000);

        expect($discount->fresh()->total_use)->toBe(1);
    });

    expect($discount->fresh()->total_use)->toBe(0);
});

it('gives the discount use back again when a full refund is retried with its key', function (): void {
    $order = paidOrder($this->method);
    $discount = Discount::factory()->create(['total_use' => 1]);

    redeemDiscountOn($order, $discount);

    $this->service->refund($order, 'pi_guard', amount: 5000, idempotencyKey: 'refund-1');

    $order->promotions()->update(['released_at' => null]);
    Discount::query()->whereKey($discount->id)->increment('total_use');

    $this->service->refund($order, 'pi_guard', amount: 5000, idempotencyKey: 'refund-1');

    expect($discount->fresh()->total_use)->toBe(0);
});

it('caps the refund at the order total for a manually marked paid order', function (): void {
    $order = Order::factory()->create([
        'payment_method_id' => $this->method->id,
        'price_amount' => 5000,
        'currency_code' => 'USD',
        'payment_status' => PaymentStatus::Paid,
    ]);

    expect(fn () => $this->service->refund($order, 'pi_guard', amount: 5001))
        ->toThrow(PaymentException::class);

    $this->service->refund($order, 'pi_guard', amount: 5000);

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
});

it('short-circuits a capture on an already paid order without calling the driver', function (): void {
    $order = paidOrder($this->method);

    $result = $this->service->capture($order, 'pi_guard');

    expect($result->success)->toBeTrue()
        ->and($this->driverCalls)->toBeEmpty()
        ->and(PaymentTransaction::query()->where('order_id', $order->id)->where('type', TransactionType::Capture)->count())->toBe(1);
});

it('refuses to capture the payment of a cancelled order', function (): void {
    $order = Order::factory()->create([
        'payment_method_id' => $this->method->id,
        'status' => OrderStatus::Cancelled,
        'payment_status' => PaymentStatus::Authorized,
    ]);

    expect(fn () => $this->service->capture($order, 'pi_guard'))
        ->toThrow(PaymentException::class);

    expect($this->driverCalls)->toBeEmpty();
});

it('records the acting user on payment transactions', function (): void {
    $order = paidOrder($this->method);
    $admin = User::factory()->create();
    $this->actingAs($admin);

    $this->service->refund($order, 'pi_guard', amount: 1000);

    $refund = PaymentTransaction::query()
        ->where('order_id', $order->id)
        ->where('type', TransactionType::Refund)
        ->first();

    expect($refund->user_id)->toBe($admin->id);
});

it('refunds against the capture when the authorization was written in the same second', function (): void {
    $this->freezeSecond();

    $order = Order::factory()->create(['payment_method_id' => $this->method->id]);

    foreach ([[TransactionType::Authorize, 'auth_guard'], [TransactionType::Capture, 'pi_guard']] as [$type, $reference]) {
        PaymentTransaction::factory()->create([
            'order_id' => $order->id,
            'type' => $type,
            'reference' => $reference,
        ]);
    }

    expect($this->service->getLatestReference($order))->toBe('pi_guard');
});
