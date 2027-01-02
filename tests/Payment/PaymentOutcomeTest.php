<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Shopper\Core\Actions\ReserveCampaignBudget;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Events\Orders\OrderCancelled;
use Shopper\Core\Events\Orders\OrderPaid;
use Shopper\Core\Events\Orders\OrderRefunded;
use Shopper\Core\Models\Campaign;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Payment\Actions\SyncPaymentWithProvider;
use Shopper\Payment\Contracts\PaymentDriver;
use Shopper\Payment\DataTransferObjects\PaymentResult;
use Shopper\Payment\DataTransferObjects\WebhookResult;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Enum\WebhookAction;
use Shopper\Payment\Events\PaymentFailed;
use Shopper\Payment\Exceptions\PaymentException;
use Shopper\Payment\Facades\Payment;
use Shopper\Payment\Jobs\SyncPendingPaymentJob;
use Shopper\Payment\Services\PaymentProcessingService;

pest()->extend(Tests\Core\TestCase::class);

beforeEach(function (): void {
    $driver = $this->driver = Mockery::mock(PaymentDriver::class);
    $driver->shouldReceive('code')->andReturn('outcome');
    Payment::extend('outcome', fn (): PaymentDriver => $driver);

    $method = PaymentMethod::factory()->create(['driver' => 'outcome']);
    $this->order = Order::factory()->create([
        'payment_method_id' => $method->id,
        'price_amount' => 5000,
        'currency_code' => 'USD',
        'status' => OrderStatus::New,
        'payment_status' => PaymentStatus::Pending,
    ]);
    $this->service = resolve(PaymentProcessingService::class);
});

it('keeps an authorization pending until the provider confirms it', function (string $status): void {
    Event::fake([OrderPaid::class, PaymentFailed::class]);

    $outcome = new PaymentResult(success: true, status: $status, reference: 'pi_outcome', amount: 5000);
    $this->driver->shouldReceive('authorizePayment')->once()->with('pi_outcome', [])->andReturn($outcome);

    expect($this->service->authorize($this->order, 'pi_outcome'))->toBe($outcome)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending);

    $authorization = $this->service->getTransactions($this->order)->sole();

    expect($authorization->type)->toBe(TransactionType::Authorize)
        ->and($authorization->status)->toBe(TransactionStatus::Pending);

    Event::assertNotDispatched(OrderPaid::class);
    Event::assertNotDispatched(PaymentFailed::class);
})->with(['pending', 'requires_action', 'processing']);

it('records a confirmed authorization without marking the order paid', function (): void {
    Event::fake([OrderPaid::class]);

    $outcome = new PaymentResult(success: true, status: 'authorized', reference: 'pi_outcome', amount: 5000);
    $this->driver->shouldReceive('authorizePayment')->once()->with('pi_outcome', [])->andReturn($outcome);

    $this->service->authorize($this->order, 'pi_outcome');

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Authorized)
        ->and($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Success);

    Event::assertNotDispatched(OrderPaid::class);
});

it('records a rejected authorization as failed and leaves the order pending', function (): void {
    Event::fake([OrderPaid::class, PaymentFailed::class]);

    $this->driver->shouldReceive('authorizePayment')->once()->with('pi_outcome', [])->andReturn(
        PaymentResult::failed('card_declined', 'pi_outcome'),
    );

    $this->service->authorize($this->order, 'pi_outcome');

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending)
        ->and($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Failed);

    Event::assertDispatched(PaymentFailed::class, fn (PaymentFailed $event): bool => $event->order->is($this->order)
        && $event->type === TransactionType::Authorize
        && $event->reason === 'card_declined');
    Event::assertNotDispatched(OrderPaid::class);
});

it('keeps an asynchronous capture pending without emitting a payment failure', function (): void {
    Event::fake([OrderPaid::class, PaymentFailed::class]);
    $this->order->update(['payment_status' => PaymentStatus::Authorized]);

    $outcome = new PaymentResult(success: true, status: 'processing', reference: 'pi_outcome', amount: 0);
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_outcome', 5000)->andReturn($outcome);

    expect($this->service->capture($this->order, 'pi_outcome'))->toBe($outcome)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Authorized);

    $capture = $this->service->getTransactions($this->order)->sole();

    expect($capture->type)->toBe(TransactionType::Capture)
        ->and($capture->status)->toBe(TransactionStatus::Pending);

    Event::assertNotDispatched(OrderPaid::class);
    Event::assertNotDispatched(PaymentFailed::class);
});

it('keeps a partially captured order unpaid with the actual balance due', function (): void {
    Event::fake([OrderPaid::class]);
    $this->order->update(['payment_status' => PaymentStatus::Authorized]);
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_outcome', 5000)->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 2000),
    );

    $this->service->capture($this->order, 'pi_outcome');

    expect($this->service->getTransactions($this->order)->sole()->amount)->toBe(2000)
        ->and($this->service->amountDue($this->order))->toBe(3000)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->order->isPaid())->toBeFalse()
        ->and($this->order->allowsDownloads())->toBeFalse();
    Event::assertNotDispatched(OrderPaid::class);
});

it('does not replace zero collected funds with the intended order amount', function (): void {
    Event::fake([OrderPaid::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 0,
    ));

    expect($this->service->capturedTotal($this->order))->toBe(0)
        ->and($this->service->amountDue($this->order))->toBe(5000)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Pending);
    Event::assertNotDispatched(OrderPaid::class);
});

it('records increasing capture snapshots without counting duplicates or older amounts', function (): void {
    Event::fake([OrderPaid::class]);
    $maximum = 0;

    foreach ([2000, 2000, 1000, 5000, 2000, 5000] as $received) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: 'pi_outcome',
            amount: $received,
        ));
        $maximum = max($maximum, $received);

        expect($this->service->getTransactions($this->order)->sole()->amount)->toBe($maximum)
            ->and($this->service->capturedTotal($this->order))->toBe($maximum)
            ->and($this->service->amountDue($this->order->refresh()))->toBe(5000 - $maximum);
    }

    expect($this->service->getTransactions($this->order)->sole()->amount)->toBe(5000)
        ->and($this->service->capturedTotal($this->order))->toBe(5000)
        ->and($this->service->amountDue($this->order))->toBe(0)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

it('records an automatic capture returned by authorization only once', function (): void {
    Event::fake([OrderPaid::class]);
    $this->driver->shouldReceive('authorizePayment')->once()->with('pi_outcome', [])->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 5000),
    );

    $this->service->authorize($this->order, 'pi_outcome');
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 5000,
    ));

    expect($this->service->getTransactions($this->order)->sole()->type)->toBe(TransactionType::Capture)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

it('collects the balance under another payment reference', function (): void {
    Event::fake([OrderPaid::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));

    $this->driver->shouldReceive('initiatePayment')->once()->with(3000, 'USD', Mockery::type('array'))->andReturn(
        new PaymentResult(success: true, status: 'pending', reference: 'pi_balance', amount: 3000),
    );
    $this->service->initiate($this->order->refresh());

    $this->driver->shouldReceive('capturePayment')->once()->with('pi_balance', 3000)->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_balance', amount: 3000),
    );
    $this->service->capture($this->order, 'pi_balance');

    expect($this->service->capturedTotal($this->order))->toBe(5000)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
    Event::assertDispatchedTimes(OrderPaid::class, 1);
});

it('replays a confirmed capture without charging the same reference again', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_outcome', 2000)->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 2000),
    );

    $this->service->capture($this->order, 'pi_outcome', 2000);
    $retry = $this->service->capture($this->order, 'pi_outcome', 2000);

    expect($retry->amount)->toBe(2000)
        ->and($this->service->getTransactions($this->order))->toHaveCount(1)
        ->and($this->service->amountDue($this->order))->toBe(3000);
});

it('does not call the provider twice while a capture request is in flight', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_outcome', 5000)->andReturnUsing(function (): PaymentResult {
        $retry = $this->service->capture($this->order->fresh(), 'pi_outcome');
        expect($retry->isPending())->toBeTrue();

        return new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 5000);
    });

    $this->service->capture($this->order, 'pi_outcome');

    expect($this->service->getTransactions($this->order))->toHaveCount(1)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('keeps an uncertain capture pending until a webhook confirms it', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->andThrow(new RuntimeException('Request timed out.'));

    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_outcome'))->toThrow(RuntimeException::class);
    expect($this->service->capture($this->order, 'pi_outcome')->isPending())->toBeTrue();

    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 5000,
    ));

    expect($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Success)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('keeps funds refundable without treating a partially paid order as paid', function (): void {
    Event::fake([OrderPaid::class, OrderRefunded::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 2000,
    ));
    $this->driver->shouldReceive('refundPayment')->once()->with('pi_outcome', 500, null, Mockery::type('array'))->andReturn(
        new PaymentResult(success: true, status: 'refunded', reference: 'rf_outcome', amount: 500),
    );

    $this->service->refund($this->order, 'pi_outcome', 500, idempotencyKey: 'deposit_refund');
    $this->service->refund($this->order, 'pi_outcome', 500, idempotencyKey: 'deposit_refund');

    expect($this->service->refundableAmount($this->order))->toBe(1500)
        ->and($this->service->amountDue($this->order))->toBe(3500)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->order->isPaid())->toBeFalse();
    Event::assertDispatchedTimes(OrderRefunded::class, 1);
    Event::assertNotDispatched(OrderPaid::class);
});

it('caps each refund at the funds still held under its payment reference', function (): void {
    foreach (['pi_first' => 2000, 'pi_balance' => 3000] as $reference => $received) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: $reference,
            amount: $received,
        ));
    }

    expect(fn (): PaymentResult => $this->service->refund($this->order, 'pi_first', 2001))->toThrow(PaymentException::class);

    $this->driver->shouldReceive('refundPayment')->once()->with('pi_balance', 3000, null, Mockery::type('array'))->andReturn(
        new PaymentResult(success: true, status: 'refunded', reference: 'rf_balance', amount: 3000),
    );
    $this->service->refund($this->order, 'pi_balance', 3000);

    expect($this->service->getRefundableReference($this->order))->toBe('pi_first')
        ->and($this->service->refundableAmount($this->order, 'pi_first'))->toBe(2000)
        ->and($this->service->refundableAmount($this->order, 'pi_balance'))->toBe(0);
});

it('restores a partially paid state when the provider reverses its full refund', function (): void {
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 2000,
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_outcome',
        amount: 2000,
        data: ['refund_id' => 'rf_outcome'],
    ));
    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);

    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::RefundFailed,
        reference: 'pi_outcome',
        amount: 2000,
        data: ['refund_id' => 'rf_outcome'],
    ));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->order->isPaid())->toBeFalse()
        ->and($this->service->amountDue($this->order))->toBe(3000);
});

it('keeps an early webhook confirmation when the synchronous response is still processing', function (): void {
    Event::fake([OrderPaid::class, PaymentFailed::class]);
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_outcome', 5000)->andReturnUsing(function (): PaymentResult {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: 'pi_outcome',
            amount: 5000,
        ));

        return new PaymentResult(success: true, status: 'processing', reference: 'pi_outcome', amount: 0);
    });

    $capture = $this->service->capture($this->order, 'pi_outcome');

    expect($capture->status)->toBe('captured')
        ->and($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Success)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
    Event::assertDispatchedTimes(OrderPaid::class, 1);
    Event::assertNotDispatched(PaymentFailed::class);
});

it('refuses invalid capture amounts before contacting the provider', function (int $amount): void {
    $this->driver->shouldNotReceive('capturePayment');

    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_outcome', $amount))->toThrow(PaymentException::class)
        ->and($this->service->getTransactions($this->order))->toBeEmpty();
})->with([0, -1, 5001]);

it('reserves the order balance across different payment references', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_first', 5000)->andReturnUsing(function (): PaymentResult {
        expect(fn (): PaymentResult => $this->service->capture($this->order->fresh(), 'pi_second', 1))->toThrow(PaymentException::class);

        return new PaymentResult(success: true, status: 'captured', reference: 'pi_first', amount: 5000);
    });

    $this->service->capture($this->order, 'pi_first');
    expect($this->service->getTransactions($this->order))->toHaveCount(1);
});

it('reconciles an authorized or partially paid order that is already processing', function (WebhookAction $action, int $received): void {
    $this->order->update(['status' => OrderStatus::Processing]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: $action,
        reference: 'pi_outcome',
        amount: $received,
    ));
    $this->driver->shouldReceive('supportsRetrieval')->once()->andReturnTrue();
    $this->driver->shouldReceive('retrievePayment')->once()->with('pi_outcome')->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 5000),
    );

    resolve(SyncPaymentWithProvider::class)->execute($this->order, 'pi_outcome');

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($this->service->capturedTotal($this->order))->toBe(5000);
})->with([
    'authorized' => [WebhookAction::Authorized, 5000],
    'partially paid' => [WebhookAction::Captured, 2000],
]);

it('queues every known reference of a partially paid order for reconciliation', function (): void {
    Bus::fake([SyncPendingPaymentJob::class]);
    foreach (['pi_first', 'pi_second'] as $reference) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: $reference,
            amount: 1000,
        ));
    }
    $this->travel(16)->minutes();

    $this->artisan('shopper:payments:reconcile', ['--pull' => true])->assertSuccessful();

    Bus::assertDispatchedTimes(SyncPendingPaymentJob::class, 2);
    expect(Bus::dispatched(SyncPendingPaymentJob::class)->map->uniqueId()->sort()->values()->all())->toBe([
        $this->order->id.':pi_first',
        $this->order->id.':pi_second',
    ]);
});

it('keeps a partially paid order active when another reference is canceled', function (): void {
    Event::fake([OrderCancelled::class, OrderPaid::class]);
    $this->order->update(['shipping_status' => ShippingStatus::Unfulfilled]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Canceled,
        reference: 'pi_balance',
        amount: 3000,
    ));

    expect($this->order->refresh()->status)->toBe(OrderStatus::New)
        ->and($this->order->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->service->amountDue($this->order))->toBe(3000);
    Event::assertNotDispatched(OrderCancelled::class);
    Event::assertNotDispatched(OrderPaid::class);
});

it('keeps a refunded deposit open while its balance capture is in flight', function (): void {
    Event::fake([OrderPaid::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_balance', 3000)->andReturnUsing(function (): PaymentResult {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Refunded,
            reference: 'pi_first',
            amount: 2000,
            data: ['refund_id' => 'rf_first'],
        ));
        expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid);

        return new PaymentResult(success: true, status: 'captured', reference: 'pi_balance', amount: 3000);
    });

    $this->service->capture($this->order, 'pi_balance');

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->service->refundableAmount($this->order, 'pi_balance'))->toBe(3000)
        ->and($this->service->amountDue($this->order))->toBe(2000);
    Event::assertNotDispatched(OrderPaid::class);
});

it('makes a late capture refundable after the earlier funds were returned', function (): void {
    Event::fake([OrderPaid::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));
    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_balance',
        amount: 3000,
    ));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->service->amountDue($this->order))->toBe(2000);
    $this->driver->shouldReceive('refundPayment')->once()->with('pi_balance', 3000, null, Mockery::type('array'))->andReturn(
        new PaymentResult(success: true, status: 'refunded', reference: 'rf_balance', amount: 3000),
    );
    $this->service->refund($this->order, 'pi_balance', 3000);

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded);
    Event::assertNotDispatched(OrderPaid::class);
});

it('releases a reservation when the provider pull confirms a failed capture', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_first', 5000)->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_first'))->toThrow(RuntimeException::class);
    $this->driver->shouldReceive('supportsRetrieval')->once()->andReturnTrue();
    $this->driver->shouldReceive('retrievePayment')->once()->with('pi_first')->andReturn(PaymentResult::failed('Capture refused.', 'pi_first'));

    resolve(SyncPaymentWithProvider::class)->execute($this->order, 'pi_first');

    expect($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Failed);
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_balance', 5000)->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_balance', amount: 5000),
    );
    $this->service->capture($this->order, 'pi_balance');
    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('settles a timed out capture through the database reconciliation queue', function (): void {
    Event::fake([OrderPaid::class]);
    config(['queue.default' => 'database', 'shopper.payment.reconciliation.queue' => 'payments']);
    $this->driver->shouldReceive('capturePayment')->once()->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_outcome'))->toThrow(RuntimeException::class);
    $this->driver->shouldReceive('supportsRetrieval')->once()->andReturnTrue();
    $this->driver->shouldReceive('retrievePayment')->once()->with('pi_outcome')->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 2000),
    );
    $this->travel(16)->minutes();
    $this->artisan('shopper:payments:reconcile', ['--pull' => true])->assertSuccessful();

    expect($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Pending);
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => 'payments', '--stop-when-empty' => true, '--memory' => PHP_INT_MAX]);

    expect($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Success)
        ->and($this->service->capturedTotal($this->order))->toBe(2000)
        ->and($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->service->amountDue($this->order))->toBe(3000)
        ->and(DB::table('jobs')->where('queue', 'payments')->count())->toBe(0);
    Event::assertNotDispatched(OrderPaid::class);
});

it('reconciles an outstanding capture even after the order payment was closed', function (WebhookAction $state, PaymentStatus $status, int $refundable, int $due): void {
    Event::fake([OrderPaid::class]);
    config(['queue.default' => 'database', 'shopper.payment.reconciliation.queue' => 'payments']);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_balance', 3000)->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_balance'))->toThrow(RuntimeException::class);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));
    $this->order->refresh()->update(['payment_status' => PaymentStatus::Refunded]);
    $this->driver->shouldReceive('supportsRetrieval')->andReturnTrue();
    $this->driver->shouldReceive('retrievePayment')->with('pi_first')->atMost()->once()->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_first', amount: 2000),
    );
    $this->driver->shouldReceive('retrievePayment')->once()->with('pi_balance')->andReturn(
        new PaymentResult(success: $state !== WebhookAction::Failed, status: $state->value, reference: 'pi_balance', amount: 3000),
    );
    $this->travel(16)->minutes();
    $this->artisan('shopper:payments:reconcile', ['--pull' => true])->assertSuccessful();
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => 'payments', '--stop-when-empty' => true, '--memory' => PHP_INT_MAX]);

    expect($this->order->refresh()->payment_status)->toBe($status)
        ->and($this->service->refundableAmount($this->order, 'pi_balance'))->toBe($refundable)
        ->and($this->service->amountDue($this->order))->toBe($due)
        ->and($this->service->getTransactions($this->order)->where('status', TransactionStatus::Pending))->toHaveCount(0)
        ->and(DB::table('jobs')->where('queue', 'payments')->count())->toBe(0);
    Event::assertNotDispatched(OrderPaid::class);
})->with([
    'collected' => [WebhookAction::Captured, PaymentStatus::PartiallyPaid, 3000, 2000],
    'failed' => [WebhookAction::Failed, PaymentStatus::Refunded, 0, 0],
    'canceled' => [WebhookAction::Canceled, PaymentStatus::Refunded, 0, 0],
]);

it('closes the refunded deposit when the outstanding capture cannot collect funds', function (WebhookAction $action): void {
    Event::fake([OrderPaid::class]);
    $this->order->update(['shipping_status' => ShippingStatus::Unfulfilled]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->driver->shouldReceive('capturePayment')->once()->with('pi_balance', 3000)->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_balance'))->toThrow(RuntimeException::class);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: $action,
        reference: 'pi_balance',
        amount: 3000,
    ));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and($this->service->amountDue($this->order))->toBe(0)
        ->and($this->service->getTransactions($this->order)->where('status', TransactionStatus::Pending))->toHaveCount(0);
    Event::assertNotDispatched(OrderPaid::class);
})->with([WebhookAction::Failed, WebhookAction::Canceled]);

it('releases promotions when the final capture failure closes the refunded deposit', function (): void {
    $campaign = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
    resolve(ReserveCampaignBudget::class)->execute($campaign, spend: 700, orderId: $this->order->id);
    $discount = Discount::factory()->create(['total_use' => 1]);
    redeemDiscountOn($this->order, $discount);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->driver->shouldReceive('capturePayment')->once()->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_balance', 3000))->toThrow(RuntimeException::class);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));

    expect($discount->fresh()->total_use)->toBe(1)
        ->and($campaign->fresh()->spent_amount)->toBe(700);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Failed,
        reference: 'pi_balance',
        amount: 3000,
    ));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and($discount->fresh()->total_use)->toBe(0)
        ->and($campaign->fresh()->spent_amount)->toBe(0);
});

it('restores released promotions when a late capture reopens the payment', function (): void {
    $campaign = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
    resolve(ReserveCampaignBudget::class)->execute($campaign, spend: 700, orderId: $this->order->id);
    $discount = Discount::factory()->create(['total_use' => 1]);
    redeemDiscountOn($this->order, $discount);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));
    expect($discount->fresh()->total_use)->toBe(0)
        ->and($campaign->fresh()->spent_amount)->toBe(0);

    foreach ([3000, 3000] as $received) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: 'pi_balance',
            amount: $received,
        ));
    }

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($discount->fresh()->total_use)->toBe(1)
        ->and($campaign->fresh()->spent_amount)->toBe(700);
});

it('releases promotions when an early refund is settled by its later capture', function (): void {
    $campaign = Campaign::factory()->withSpendBudget(amount: 100_000)->create();
    resolve(ReserveCampaignBudget::class)->execute($campaign, spend: 700, orderId: $this->order->id);
    $discount = Discount::factory()->create(['total_use' => 1]);
    redeemDiscountOn($this->order, $discount);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_first',
        amount: 2000,
        data: ['refund_id' => 'rf_first'],
    ));
    expect($discount->fresh()->total_use)->toBe(1);

    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_first',
        amount: 2000,
    ));

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Refunded)
        ->and($discount->fresh()->total_use)->toBe(0)
        ->and($campaign->fresh()->spent_amount)->toBe(0);
});

it('calls the capture provider after releasing its database lock', function (): void {
    $transactionLevel = DB::transactionLevel();
    $this->driver->shouldReceive('capturePayment')->once()->andReturnUsing(function () use ($transactionLevel): PaymentResult {
        expect(DB::transactionLevel())->toBe($transactionLevel);

        return new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 5000);
    });

    $this->service->capture($this->order, 'pi_outcome');
});

it('releases an uncertain reservation when the provider confirms a failure', function (): void {
    $this->driver->shouldReceive('capturePayment')->once()->andThrow(new RuntimeException('Request timed out.'));
    expect(fn (): PaymentResult => $this->service->capture($this->order, 'pi_outcome'))->toThrow(RuntimeException::class);

    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Failed,
        reference: 'pi_outcome',
        amount: 5000,
    ));

    expect($this->service->getTransactions($this->order)->sole()->status)->toBe(TransactionStatus::Failed);
    $this->driver->shouldReceive('capturePayment')->once()->andReturn(
        new PaymentResult(success: true, status: 'captured', reference: 'pi_outcome', amount: 5000),
    );
    $this->service->capture($this->order, 'pi_outcome');

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('rejects a capture snapshot without an amount instead of inferring full payment', function (): void {
    expect(fn () => $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
    )))->toThrow(PaymentException::class);

    expect($this->order->refresh()->isPaid())->toBeFalse()
        ->and($this->service->getTransactions($this->order))->toBeEmpty();
});

it('settles an early refund when its capture arrives afterwards', function (int $returned, PaymentStatus $status, int $due): void {
    Event::fake([OrderPaid::class]);
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Refunded,
        reference: 'pi_outcome',
        amount: $returned,
        data: ['refund_id' => 'rf_early'],
    ));
    $this->service->apply($this->order, 'outcome', new WebhookResult(
        action: WebhookAction::Captured,
        reference: 'pi_outcome',
        amount: 2000,
    ));

    expect($this->order->refresh()->payment_status)->toBe($status)
        ->and($this->service->amountDue($this->order))->toBe($due);
    Event::assertNotDispatched(OrderPaid::class);
})->with([
    'part of the deposit returned' => [500, PaymentStatus::PartiallyPaid, 3500],
    'all collected funds returned' => [2000, PaymentStatus::Refunded, 0],
]);

it('rejects a refund key reused with another payment reference', function (): void {
    foreach (['pi_first' => 2000, 'pi_balance' => 3000] as $reference => $received) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: WebhookAction::Captured,
            reference: $reference,
            amount: $received,
        ));
    }
    $this->driver->shouldReceive('refundPayment')->once()->with('pi_first', 1000, null, ['idempotency_key' => 'refund_request'])->andReturn(
        new PaymentResult(success: true, status: 'refunded', reference: 'rf_first', amount: 1000),
    );
    $this->service->refund($this->order, 'pi_first', 1000, idempotencyKey: 'refund_request');

    expect(fn (): PaymentResult => $this->service->refund($this->order, 'pi_balance', 1000, idempotencyKey: 'refund_request'))
        ->toThrow(PaymentException::class);
});

it('does not infer full payment from gross captures after a deposit refund is reversed', function (): void {
    foreach ([
        [WebhookAction::Captured, 'pi_first', 2000, []],
        [WebhookAction::Refunded, 'pi_first', 500, ['refund_id' => 'rf_deposit']],
        [WebhookAction::Captured, 'pi_balance', 3000, []],
        [WebhookAction::Refunded, 'pi_first', 1500, ['refund_id' => 'rf_first']],
        [WebhookAction::Refunded, 'pi_balance', 3000, ['refund_id' => 'rf_balance']],
        [WebhookAction::RefundFailed, 'pi_balance', 3000, ['refund_id' => 'rf_balance']],
    ] as [$action, $reference, $amount, $refund]) {
        $this->service->apply($this->order, 'outcome', new WebhookResult(
            action: $action,
            reference: $reference,
            amount: $amount,
            data: $refund,
        ));
    }

    expect($this->order->refresh()->payment_status)->toBe(PaymentStatus::PartiallyPaid)
        ->and($this->order->isPaid())->toBeFalse()
        ->and($this->service->amountDue($this->order))->toBe(2000);
});
