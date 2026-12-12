<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000011_create_order_items_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%order_items}}', [
            'id' => $this->bigPrimaryKey(),
            'order_id' => $this->bigInteger()->notNull(),
            'item_name' => $this->string(150)->notNull(),
            'quantity' => $this->integer()->notNull()->defaultValue(1),
            'unit_price' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'subtotal' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_order_items_order', '{{%order_items}}', 'order_id');
        $this->addForeignKey(
            'fk_order_items_order',
            '{{%order_items}}',
            'order_id',
            '{{%orders}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_order_items_order', '{{%order_items}}');
        $this->dropTable('{{%order_items}}');
    }
}
