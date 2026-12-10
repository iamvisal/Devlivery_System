<?php

use yii\db\Migration;

/**
 * Auth & users: users, user_profiles, user_sessions.
 */
class m261210_000001_create_user_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%users}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'username' => $this->string(50)->notNull()->unique(),
            'email' => $this->string(255)->notNull()->unique(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(32)->notNull(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'last_login_at' => $this->dateTime(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->createIndex('idx-users-status', '{{%users}}', 'status');

        $this->createTable('{{%user_profiles}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned()->notNull()->unique(),
            'full_name' => $this->string(150)->notNull(),
            'phone' => $this->string(30),
            'avatar_path' => $this->string(255),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-user-profiles-user', '{{%user_profiles}}', 'user_id', '{{%users}}', 'id', 'CASCADE');

        $this->createTable('{{%user_sessions}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned()->notNull(),
            'token_hash' => $this->string(64)->notNull()->unique(),
            'expires_at' => $this->dateTime()->notNull(),
            'revoked_at' => $this->dateTime(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-user-sessions-user', '{{%user_sessions}}', 'user_id', '{{%users}}', 'id', 'CASCADE');
        $this->createIndex('idx-user-sessions-user', '{{%user_sessions}}', 'user_id');
        $this->createIndex('idx-user-sessions-expiry', '{{%user_sessions}}', 'expires_at');
    }

    public function down()
    {
        $this->dropForeignKey('fk-user-sessions-user', '{{%user_sessions}}');
        $this->dropTable('{{%user_sessions}}');
        $this->dropForeignKey('fk-user-profiles-user', '{{%user_profiles}}');
        $this->dropTable('{{%user_profiles}}');
        $this->dropTable('{{%users}}');
    }
}
