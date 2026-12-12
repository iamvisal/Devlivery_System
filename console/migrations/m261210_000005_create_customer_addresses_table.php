<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000005_create_customer_addresses_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%customer_addresses}}', [
            'id' => $this->bigPrimaryKey(),
            'customer_id' => $this->bigInteger()->notNull(),
            'label' => $this->string(50)->notNull(),
            'address' => $this->text()->notNull(),
            'latitude' => $this->decimal(10, 7)->null(),
            'longitude' => $this->decimal(10, 7)->null(),
            'is_default' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_customer_addresses_customer', '{{%customer_addresses}}', ['customer_id', 'is_default']);
        $this->addForeignKey(
            'fk_customer_addresses_customer',
            '{{%customer_addresses}}',
            'customer_id',
            '{{%customers}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_customer_addresses_customer', '{{%customer_addresses}}');
        $this->dropTable('{{%customer_addresses}}');
    }
}
