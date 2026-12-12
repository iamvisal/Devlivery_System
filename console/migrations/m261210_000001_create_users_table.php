<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Creates the application user table used by Yii2 identity and RBAC.
 */
class m261210_000001_create_users_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%users}}', [
            'id' => $this->bigPrimaryKey(),
            'username' => $this->string(64)->notNull(),
            'email' => $this->string(255)->notNull(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(64)->notNull(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'deleted_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_users_username', '{{%users}}', 'username', true);
        $this->createIndex('uk_users_email', '{{%users}}', 'email', true);
        $this->createIndex('idx_users_status', '{{%users}}', 'status');
    }

    public function down(): void
    {
        $this->dropTable('{{%users}}');
    }
}
