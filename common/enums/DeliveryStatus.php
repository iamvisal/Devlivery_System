<?php

declare(strict_types=1);

namespace common\enums;

final class DeliveryStatus
{
    public const PENDING = 'pending';
    public const ASSIGNED = 'assigned';
    public const PICKED_UP = 'picked_up';
    public const IN_TRANSIT = 'in_transit';
    public const DELIVERED = 'delivered';
    public const FAILED = 'failed';
    public const RETURNED = 'returned';

    public static function labels(): array
    {
        return [
            self::PENDING => 'Pending',
            self::ASSIGNED => 'Assigned',
            self::PICKED_UP => 'Picked up',
            self::IN_TRANSIT => 'In transit',
            self::DELIVERED => 'Delivered',
            self::FAILED => 'Failed',
            self::RETURNED => 'Returned',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }

    public static function transitions(): array
    {
        return [
            self::PENDING => [self::ASSIGNED],
            self::ASSIGNED => [self::PICKED_UP, self::FAILED],
            self::PICKED_UP => [self::IN_TRANSIT, self::FAILED],
            self::IN_TRANSIT => [self::DELIVERED, self::FAILED],
            self::DELIVERED => [self::RETURNED],
            self::FAILED => [self::ASSIGNED, self::RETURNED],
            self::RETURNED => [],
        ];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::transitions()[$from] ?? [], true);
    }

    public static function driverAllowed(): array
    {
        return [
            self::PICKED_UP,
            self::IN_TRANSIT,
            self::DELIVERED,
            self::FAILED,
        ];
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::PENDING => 'secondary',
            self::ASSIGNED => 'info',
            self::PICKED_UP, self::IN_TRANSIT => 'primary',
            self::DELIVERED => 'success',
            self::FAILED => 'danger',
            self::RETURNED => 'dark',
            default => 'secondary',
        };
    }
}
