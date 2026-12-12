<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000006_create_customer_contacts_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%customer_contacts}}', [
            'id' => $this->bigPrimaryKey(),
            'customer_id' => $this->bigInteger()->notNull(),
            'contact_name' => $this->string(150)->notNull(),
            'phone' => $this->string(30)->null(),
            'relationship' => $this->string(100)->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_customer_contacts_customer', '{{%customer_contacts}}', 'customer_id');
        $this->addForeignKey(
            'fk_customer_contacts_customer',
            '{{%customer_contacts}}',
            'customer_id',
            '{{%customers}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_customer_contacts_customer', '{{%customer_contacts}}');
        $this->dropTable('{{%customer_contacts}}');
    }
}
