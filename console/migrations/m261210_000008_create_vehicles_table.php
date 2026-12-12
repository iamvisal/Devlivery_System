<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000008_create_vehicles_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%vehicles}}', [
            'id' => $this->bigPrimaryKey(),
            'plate_number' => $this->string(30)->notNull(),
            'vehicle_type' => $this->string(50)->notNull(),
            'model' => $this->string(100)->null(),
            'status' => $this->string(20)->notNull()->defaultValue('available'),
            'deleted_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('uk_vehicles_plate', '{{%vehicles}}', 'plate_number', true);
        $this->createIndex('idx_vehicles_status', '{{%vehicles}}', 'status');
        $this->createIndex('idx_vehicles_deleted', '{{%vehicles}}', 'deleted_at');
    }

    public function down(): void
    {
        $this->dropTable('{{%vehicles}}');
    }
}
