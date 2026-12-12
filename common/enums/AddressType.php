<?php

declare(strict_types=1);

namespace common\enums;

final class AddressType
{
    public const PICKUP = 'pickup';
    public const DELIVERY = 'delivery';

    public static function labels(): array
    {
        return [
            self::PICKUP => 'Pickup',
            self::DELIVERY => 'Delivery',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
