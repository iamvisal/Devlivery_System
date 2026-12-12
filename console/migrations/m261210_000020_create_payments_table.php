<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000020_create_payments_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%payments}}', [
            'id' => $this->bigPrimaryKey(),
            'order_id' => $this->bigInteger()->notNull(),
            'received_by' => $this->bigInteger()->null(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'payment_method' => $this->string(10)->notNull(),
            'payment_status' => $this->string(20)->notNull()->defaultValue('pending'),
            'paid_at' => $this->dateTime()->null(),
            'remarks' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_payments_order', '{{%payments}}', 'order_id', true);
        $this->createIndex('idx_payments_status', '{{%payments}}', 'payment_status');
        $this->createIndex('idx_payments_method', '{{%payments}}', 'payment_method');
        $this->createIndex('idx_payments_paid_at', '{{%payments}}', 'paid_at');
        $this->addForeignKey(
            'fk_payments_order',
            '{{%payments}}',
            'order_id',
            '{{%orders}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_payments_received_by',
            '{{%payments}}',
            'received_by',
            '{{%users}}',
            'id',
            'SET NULL',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_payments_received_by', '{{%payments}}');
        $this->dropForeignKey('fk_payments_order', '{{%payments}}');
        $this->dropTable('{{%payments}}');
    }
}
