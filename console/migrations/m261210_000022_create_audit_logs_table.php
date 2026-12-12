<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000022_create_audit_logs_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%audit_logs}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->bigInteger()->null(),
            'action' => $this->string(100)->notNull(),
            'entity_type' => $this->string(50)->notNull(),
            'entity_id' => $this->bigInteger()->null(),
            'old_values' => $this->json()->null(),
            'new_values' => $this->json()->null(),
            'ip_address' => $this->string(45)->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_audit_logs_entity', '{{%audit_logs}}', ['entity_type', 'entity_id']);
        $this->createIndex('idx_audit_logs_user', '{{%audit_logs}}', 'user_id');
        $this->createIndex('idx_audit_logs_created', '{{%audit_logs}}', 'created_at');
        $this->addForeignKey(
            'fk_audit_logs_user',
            '{{%audit_logs}}',
            'user_id',
            '{{%users}}',
            'id',
            'SET NULL',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_audit_logs_user', '{{%audit_logs}}');
        $this->dropTable('{{%audit_logs}}');
    }
}
