<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000018_create_delivery_attempts_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%delivery_attempts}}', [
            'id' => $this->bigPrimaryKey(),
            'delivery_id' => $this->bigInteger()->notNull(),
            'attempt_number' => $this->integer()->notNull(),
            'failure_reason' => $this->string(100)->notNull(),
            'remarks' => $this->text()->null(),
            'attempted_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_delivery_attempts_number', '{{%delivery_attempts}}', ['delivery_id', 'attempt_number'], true);
        $this->addForeignKey(
            'fk_delivery_attempts_delivery',
            '{{%delivery_attempts}}',
            'delivery_id',
            '{{%deliveries}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_delivery_attempts_delivery', '{{%delivery_attempts}}');
        $this->dropTable('{{%delivery_attempts}}');
    }
}
