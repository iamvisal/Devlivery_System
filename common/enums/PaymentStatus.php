<?php

declare(strict_types=1);

namespace common\enums;

final class PaymentStatus
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const REFUNDED = 'refunded';

    public static function labels(): array
    {
        return [
            self::PENDING => 'Pending',
            self::PAID => 'Paid',
            self::REFUNDED => 'Refunded',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }

    public static function transitions(): array
    {
        return [
            self::PENDING => [self::PAID],
            self::PAID => [self::REFUNDED],
            self::REFUNDED => [],
        ];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::transitions()[$from] ?? [], true);
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::PENDING => 'warning',
            self::PAID => 'success',
            self::REFUNDED => 'dark',
            default => 'secondary',
        };
    }
}
