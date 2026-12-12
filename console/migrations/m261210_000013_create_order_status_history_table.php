<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000013_create_order_status_history_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%order_status_history}}', [
            'id' => $this->bigPrimaryKey(),
            'order_id' => $this->bigInteger()->notNull(),
            'old_status' => $this->string(20)->null(),
            'new_status' => $this->string(20)->notNull(),
            'changed_by' => $this->bigInteger()->notNull(),
            'remarks' => $this->text()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_order_status_history_order', '{{%order_status_history}}', ['order_id', 'created_at']);
        $this->createIndex('idx_order_status_history_changed_by', '{{%order_status_history}}', 'changed_by');
        $this->addForeignKey(
            'fk_order_status_history_order',
            '{{%order_status_history}}',
            'order_id',
            '{{%orders}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_order_status_history_user',
            '{{%order_status_history}}',
            'changed_by',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_order_status_history_user', '{{%order_status_history}}');
        $this->dropForeignKey('fk_order_status_history_order', '{{%order_status_history}}');
        $this->dropTable('{{%order_status_history}}');
    }
}
