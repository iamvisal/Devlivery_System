<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000004_create_customers_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%customers}}', [
            'id' => $this->bigPrimaryKey(),
            'customer_code' => $this->string(30)->notNull(),
            'customer_name' => $this->string(150)->notNull(),
            'phone' => $this->string(30)->null(),
            'email' => $this->string(255)->null(),
            'notes' => $this->text()->null(),
            'deleted_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_customers_code', '{{%customers}}', 'customer_code', true);
        $this->createIndex('idx_customers_name', '{{%customers}}', 'customer_name');
        $this->createIndex('idx_customers_phone', '{{%customers}}', 'phone');
        $this->createIndex('idx_customers_deleted', '{{%customers}}', 'deleted_at');
    }

    public function down(): void
    {
        $this->dropTable('{{%customers}}');
    }
}
