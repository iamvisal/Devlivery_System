<?php

declare(strict_types=1);

namespace common\enums;

final class PaymentMethod
{
    public const CASH = 'cash';
    public const COD = 'cod';

    public static function labels(): array
    {
        return [
            self::CASH => 'Cash',
            self::COD => 'Cash on delivery (COD)',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
