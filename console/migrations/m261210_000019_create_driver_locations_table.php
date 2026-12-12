<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000019_create_driver_locations_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%driver_locations}}', [
            'id' => $this->bigPrimaryKey(),
            'driver_id' => $this->bigInteger()->notNull(),
            'latitude' => $this->decimal(10, 7)->notNull(),
            'longitude' => $this->decimal(10, 7)->notNull(),
            'accuracy' => $this->decimal(8, 2)->null(),
            'speed' => $this->decimal(8, 2)->null(),
            'heading' => $this->decimal(6, 2)->null(),
            'recorded_at' => $this->dateTime()->notNull(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_driver_locations_driver_time', '{{%driver_locations}}', ['driver_id', 'recorded_at']);
        $this->createIndex('idx_driver_locations_recorded', '{{%driver_locations}}', 'recorded_at');
        $this->addForeignKey(
            'fk_driver_locations_driver',
            '{{%driver_locations}}',
            'driver_id',
            '{{%drivers}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_driver_locations_driver', '{{%driver_locations}}');
        $this->dropTable('{{%driver_locations}}');
    }
}
