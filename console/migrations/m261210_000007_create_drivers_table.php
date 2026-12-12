<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000007_create_drivers_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%drivers}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->bigInteger()->notNull(),
            'license_number' => $this->string(50)->notNull(),
            'availability_status' => $this->string(20)->notNull()->defaultValue('available'),
            'license_expiry' => $this->date()->null(),
            'deleted_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_drivers_user_id', '{{%drivers}}', 'user_id', true);
        $this->createIndex('uk_drivers_license', '{{%drivers}}', 'license_number', true);
        $this->createIndex('idx_drivers_availability', '{{%drivers}}', 'availability_status');
        $this->createIndex('idx_drivers_deleted', '{{%drivers}}', 'deleted_at');
        $this->addForeignKey(
            'fk_drivers_user',
            '{{%drivers}}',
            'user_id',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_drivers_user', '{{%drivers}}');
        $this->dropTable('{{%drivers}}');
    }
}
