<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000016_create_delivery_status_history_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%delivery_status_history}}', [
            'id' => $this->bigPrimaryKey(),
            'delivery_id' => $this->bigInteger()->notNull(),
            'old_status' => $this->string(20)->null(),
            'new_status' => $this->string(20)->notNull(),
            'changed_by' => $this->bigInteger()->notNull(),
            'remarks' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_delivery_status_history_delivery', '{{%delivery_status_history}}', ['delivery_id', 'created_at']);
        $this->createIndex('idx_delivery_status_history_changed_by', '{{%delivery_status_history}}', 'changed_by');
        $this->addForeignKey(
            'fk_delivery_status_history_delivery',
            '{{%delivery_status_history}}',
            'delivery_id',
            '{{%deliveries}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_delivery_status_history_user',
            '{{%delivery_status_history}}',
            'changed_by',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_delivery_status_history_user', '{{%delivery_status_history}}');
        $this->dropForeignKey('fk_delivery_status_history_delivery', '{{%delivery_status_history}}');
        $this->dropTable('{{%delivery_status_history}}');
    }
}
