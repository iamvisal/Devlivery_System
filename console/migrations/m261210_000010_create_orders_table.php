<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000010_create_orders_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%orders}}', [
            'id' => $this->bigPrimaryKey(),
            'order_number' => $this->string(30)->notNull(),
            'tracking_number' => $this->string(64)->notNull(),
            'customer_id' => $this->bigInteger()->notNull(),
            'created_by' => $this->bigInteger()->notNull(),
            'delivery_fee' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'total_amount' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'status' => $this->string(20)->notNull()->defaultValue('pending'),
            'notes' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_orders_order_number', '{{%orders}}', 'order_number', true);
        $this->createIndex('uk_orders_tracking_number', '{{%orders}}', 'tracking_number', true);
        $this->createIndex('idx_orders_customer', '{{%orders}}', 'customer_id');
        $this->createIndex('idx_orders_created_by', '{{%orders}}', 'created_by');
        $this->createIndex('idx_orders_status', '{{%orders}}', 'status');
        $this->createIndex('idx_orders_created_at', '{{%orders}}', 'created_at');
        $this->addForeignKey(
            'fk_orders_customer',
            '{{%orders}}',
            'customer_id',
            '{{%customers}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_orders_created_by',
            '{{%orders}}',
            'created_by',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_orders_created_by', '{{%orders}}');
        $this->dropForeignKey('fk_orders_customer', '{{%orders}}');
        $this->dropTable('{{%orders}}');
    }
}
