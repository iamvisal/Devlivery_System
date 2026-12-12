<?php

declare(strict_types=1);

namespace common\enums;

final class OrderStatus
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const PROCESSING = 'processing';
    public const DISPATCHED = 'dispatched';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    public static function labels(): array
    {
        return [
            self::PENDING => 'Pending',
            self::CONFIRMED => 'Confirmed',
            self::PROCESSING => 'Processing',
            self::DISPATCHED => 'Dispatched',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }

    public static function terminal(): array
    {
        return [self::COMPLETED, self::CANCELLED];
    }

    /**
     * Allowed manual transitions. Delivery progress drives some order states
     * through the delivery service as well.
     */
    public static function transitions(): array
    {
        return [
            self::PENDING => [self::CONFIRMED, self::CANCELLED],
            self::CONFIRMED => [self::PROCESSING, self::CANCELLED],
            self::PROCESSING => [self::DISPATCHED, self::CANCELLED],
            self::DISPATCHED => [self::COMPLETED, self::CANCELLED],
            self::COMPLETED => [],
            self::CANCELLED => [],
        ];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::transitions()[$from] ?? [], true);
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::PENDING => 'secondary',
            self::CONFIRMED => 'info',
            self::PROCESSING => 'primary',
            self::DISPATCHED => 'warning',
            self::COMPLETED => 'success',
            self::CANCELLED => 'danger',
            default => 'secondary',
        };
    }
}
