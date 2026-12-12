<?php

declare(strict_types=1);

namespace common\components;

use Yii;
use yii\db\Query;

/**
 * Generates human-readable internal references and unguessable tracking tokens.
 */
final class ReferenceGenerator
{
    public static function customerCode(): string
    {
        return self::unique('customers', 'customer_code', 'CUS-' . self::hex(3));
    }

    public static function orderNumber(): string
    {
        return self::unique('orders', 'order_number', 'ORD-' . date('Ymd') . '-' . self::hex(2));
    }

    public static function deliveryNumber(): string
    {
        return self::unique('deliveries', 'delivery_number', 'DEL-' . date('Ymd') . '-' . self::hex(2));
    }

    public static function trackingNumber(): string
    {
        return self::unique('orders', 'tracking_number', bin2hex(random_bytes(16)));
    }

    private static function unique(string $table, string $column, string $candidate): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $exists = (new Query())
                ->from($table)
                ->where([$column => $candidate])
                ->exists(Yii::$app->db);

            if (!$exists) {
                return $candidate;
            }

            $candidate = substr($candidate, 0, max(1, strlen($candidate) - 1)) . self::hex(1);
        }

        // Extremely unlikely; preserve randomness rather than fail silently.
        return $candidate . '-' . bin2hex(random_bytes(4));
    }

    private static function hex(int $bytes): string
    {
        return strtoupper(bin2hex(random_bytes($bytes)));
    }
}
