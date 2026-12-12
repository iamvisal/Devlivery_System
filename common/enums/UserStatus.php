<?php

declare(strict_types=1);

namespace common\enums;

final class UserStatus
{
    public const ACTIVE = 10;
    public const INACTIVE = 20;
    public const BLOCKED = 30;

    public static function labels(): array
    {
        return [
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::BLOCKED => 'Blocked',
        ];
    }

    public static function label(int $status): string
    {
        return self::labels()[$status] ?? 'Unknown';
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
