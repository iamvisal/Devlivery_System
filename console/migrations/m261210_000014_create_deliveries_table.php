<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000014_create_deliveries_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%deliveries}}', [
            'id' => $this->bigPrimaryKey(),
            'order_id' => $this->bigInteger()->notNull(),
            'delivery_number' => $this->string(30)->notNull(),
            'status' => $this->string(20)->notNull()->defaultValue('pending'),
            'scheduled_at' => $this->dateTime()->null(),
            'picked_up_at' => $this->dateTime()->null(),
            'delivered_at' => $this->dateTime()->null(),
            'remarks' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_deliveries_order', '{{%deliveries}}', 'order_id', true);
        $this->createIndex('uk_deliveries_number', '{{%deliveries}}', 'delivery_number', true);
        $this->createIndex('idx_deliveries_status', '{{%deliveries}}', 'status');
        $this->createIndex('idx_deliveries_scheduled', '{{%deliveries}}', 'scheduled_at');
        $this->addForeignKey(
            'fk_deliveries_order',
            '{{%deliveries}}',
            'order_id',
            '{{%orders}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_deliveries_order', '{{%deliveries}}');
        $this->dropTable('{{%deliveries}}');
    }
}
