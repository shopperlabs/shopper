<?php

declare(strict_types=1);

namespace Shopper\Core\Models\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;

interface Order
{
    public function setDefaultOrderStatus(): void;

    public function total(): float|int;

    public function canTransitionTo(OrderStatus $status): bool;

    public function transitionTo(OrderStatus $status): void;

    public function canTransitionPaymentTo(PaymentStatus $status): bool;

    public function transitionPaymentTo(PaymentStatus $status): void;

    public function canBeCancelled(): bool;

    public function isNotCancelled(): bool;

    public function isNew(): bool;

    public function isProcessing(): bool;

    public function isCompleted(): bool;

    public function isArchived(): bool;

    public function isPaid(): bool;

    public function allowsDownloads(): bool;

    public function isPaymentPending(): bool;

    public function isPaymentAuthorized(): bool;

    public function isRefunded(): bool;

    public function releasesPromotions(): bool;

    public function isShipped(): bool;

    public function isShippingPending(): bool;

    public function shippingAddress(): BelongsTo;

    public function billingAddress(): BelongsTo;

    public function customer(): BelongsTo;

    public function channel(): BelongsTo;

    public function paymentMethod(): BelongsTo;

    public function parent(): BelongsTo;

    public function children(): HasMany;

    public function zone(): BelongsTo;

    public function refunds(): HasMany;

    public function items(): HasMany;

    public function promotions(): HasMany;

    public function shippingOption(): BelongsTo;

    public function shippingCarrier(): BelongsTo;

    public function taxLines(): MorphMany;
}
