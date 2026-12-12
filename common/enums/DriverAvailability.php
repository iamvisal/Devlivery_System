<?php

declare(strict_types=1);

namespace common\enums;

final class DriverAvailability
{
    public const AVAILABLE = 'available';
    public const ON_DELIVERY = 'on_delivery';
    public const OFFLINE = 'offline';

    public static function labels(): array
    {
        return [
            self::AVAILABLE => 'Available',
            self::ON_DELIVERY => 'On delivery',
            self::OFFLINE => 'Offline',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
