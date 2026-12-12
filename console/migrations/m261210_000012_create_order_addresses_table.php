<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000012_create_order_addresses_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%order_addresses}}', [
            'id' => $this->bigPrimaryKey(),
            'order_id' => $this->bigInteger()->notNull(),
            'address_type' => $this->string(20)->notNull(),
            'recipient_name' => $this->string(150)->null(),
            'recipient_phone' => $this->string(30)->null(),
            'full_address' => $this->text()->notNull(),
            'latitude' => $this->decimal(10, 7)->null(),
            'longitude' => $this->decimal(10, 7)->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_order_addresses_type', '{{%order_addresses}}', ['order_id', 'address_type'], true);
        $this->addForeignKey(
            'fk_order_addresses_order',
            '{{%order_addresses}}',
            'order_id',
            '{{%orders}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_order_addresses_order', '{{%order_addresses}}');
        $this->dropTable('{{%order_addresses}}');
    }
}
