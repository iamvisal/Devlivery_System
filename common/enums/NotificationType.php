<?php

declare(strict_types=1);

namespace common\enums;

final class NotificationType
{
    public const SYSTEM = 'system';
    public const ASSIGNMENT = 'assignment';
    public const STATUS = 'status';
    public const PAYMENT = 'payment';

    public static function labels(): array
    {
        return [
            self::SYSTEM => 'System',
            self::ASSIGNMENT => 'Delivery assignment',
            self::STATUS => 'Status update',
            self::PAYMENT => 'Payment',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
