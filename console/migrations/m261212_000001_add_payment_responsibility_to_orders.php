<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Add `payment_responsibility` column to `orders`.
 *
 * Records who is responsible for paying the delivery fee:
 *   - 'sender'   = sender pays upfront (default)
 *   - 'recipient' = recipient pays on delivery (COD)
 *
 * This is a booking-time choice stored on the order. It is NOT proof that
 * payment has been completed — payment status is tracked separately on the
 * `payments` table via `Payment::status`.
 */
class m261212_000001_add_payment_responsibility_to_orders extends Migration
{
    public function safeUp()
    {
        $schema = Yii::$app->db->getTableSchema('{{%orders}}', true);
        if (!isset($schema->columns['payment_responsibility'])) {
            $this->addColumn(
                '{{%orders}}',
                'payment_responsibility',
                $this->string(20)->notNull()->defaultValue('sender')->after('delivery_fee')
            );
            $this->createIndex(
                'idx-orders-payment-responsibility',
                '{{%orders}}',
                'payment_responsibility'
            );
        }
    }

    public function safeDown()
    {
        $schema = Yii::$app->db->getTableSchema('{{%orders}}', true);
        if (isset($schema->columns['payment_responsibility'])) {
            $this->dropIndex('idx-orders-payment-responsibility', '{{%orders}}');
            $this->dropColumn('{{%orders}}', 'payment_responsibility');
        }
    }
}
