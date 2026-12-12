<?php

declare(strict_types=1);

namespace common\enums;

final class VehicleStatus
{
    public const AVAILABLE = 'available';
    public const IN_USE = 'in_use';
    public const MAINTENANCE = 'maintenance';
    public const INACTIVE = 'inactive';

    public static function labels(): array
    {
        return [
            self::AVAILABLE => 'Available',
            self::IN_USE => 'In use',
            self::MAINTENANCE => 'Maintenance',
            self::INACTIVE => 'Inactive',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
