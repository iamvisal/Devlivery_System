<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000002_create_user_profiles_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%user_profiles}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->bigInteger()->notNull(),
            'full_name' => $this->string(150)->notNull(),
            'phone' => $this->string(30)->null(),
            'avatar' => $this->string(255)->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_user_profiles_user_id', '{{%user_profiles}}', 'user_id', true);
        $this->addForeignKey(
            'fk_user_profiles_user',
            '{{%user_profiles}}',
            'user_id',
            '{{%users}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_user_profiles_user', '{{%user_profiles}}');
        $this->dropTable('{{%user_profiles}}');
    }
}
