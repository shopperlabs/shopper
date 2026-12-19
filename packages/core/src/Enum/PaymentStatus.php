<?php

declare(strict_types=1);

namespace Shopper\Core\Enum;

use Shopper\Core\Contracts\HasColor;
use Shopper\Core\Contracts\HasIcon;
use Shopper\Core\Contracts\HasLabel;
use Shopper\Core\Traits\ArrayableEnum;
use Shopper\Core\Traits\HasEnumStaticMethods;

/**
 * @method static string Pending()
 * @method static string Authorized()
 * @method static string Paid()
 * @method static string PartiallyRefunded()
 * @method static string Refunded()
 * @method static string Voided()
 */
enum PaymentStatus: string implements HasColor, HasIcon, HasLabel
{
    use ArrayableEnum;
    use HasEnumStaticMethods;

    case Pending = 'pending';

    case Authorized = 'authorized';

    case PartiallyPaid = 'partially_paid';

    case Paid = 'paid';

    case PartiallyRefunded = 'partially_refunded';

    case Refunded = 'refunded';

    case Voided = 'voided';

    /**
     * @return array<int, self>
     */
    public static function revenueBearing(): array
    {
        return [self::Paid, self::PartiallyRefunded, self::Refunded];
    }

    /**
     * @return array<int, self>
     */
    public static function paidOrPartiallyRefunded(): array
    {
        return [self::Paid, self::PartiallyRefunded];
    }

    /**
     * @return array<int, self>
     */
    public static function uncollected(): array
    {
        return [self::Pending, self::Authorized];
    }

    /**
     * @return array<string, array<int, self>>
     */
    public static function transitions(): array
    {
        return [
            self::Pending->value => [self::Authorized, self::PartiallyPaid, self::Paid, self::Voided],
            self::Authorized->value => [self::PartiallyPaid, self::Paid, self::Voided],
            self::PartiallyPaid->value => [self::Paid, self::Refunded],
            self::Paid->value => [self::PartiallyRefunded, self::Refunded],
            self::PartiallyRefunded->value => [self::PartiallyRefunded, self::Refunded],
            self::Refunded->value => [],
            self::Voided->value => [self::PartiallyPaid, self::Paid],
        ];
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, self::transitions()[$this->value] ?? [], strict: true);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Authorized => 'info',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::PartiallyRefunded => 'orange',
            self::Refunded => 'gray',
            self::Voided => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pending => 'untitledui-hourglass-03',
            self::Authorized => 'untitledui-shield-tick',
            self::PartiallyPaid => 'heroicon-o-banknotes',
            self::Paid => 'heroicon-o-banknotes',
            self::PartiallyRefunded, self::Refunded => 'untitledui-coins-swap-02',
            self::Voided => 'heroicon-o-minus-circle',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('shopper-core::status.payment.pending'),
            self::Authorized => __('shopper-core::status.payment.authorized'),
            self::PartiallyPaid => __('shopper-core::status.payment.partially_paid'),
            self::Paid => __('shopper-core::status.payment.paid'),
            self::PartiallyRefunded => __('shopper-core::status.payment.partially_refunded'),
            self::Refunded => __('shopper-core::status.payment.refunded'),
            self::Voided => __('shopper-core::status.payment.voided'),
        };
    }
}
