<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000021_create_notifications_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%notifications}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->bigInteger()->notNull(),
            'title' => $this->string(150)->notNull(),
            'message' => $this->text()->notNull(),
            'type' => $this->string(30)->notNull()->defaultValue('system'),
            'read_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_notifications_user_read', '{{%notifications}}', ['user_id', 'read_at']);
        $this->createIndex('idx_notifications_created', '{{%notifications}}', 'created_at');
        $this->addForeignKey(
            'fk_notifications_user',
            '{{%notifications}}',
            'user_id',
            '{{%users}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_notifications_user', '{{%notifications}}');
        $this->dropTable('{{%notifications}}');
    }
}
