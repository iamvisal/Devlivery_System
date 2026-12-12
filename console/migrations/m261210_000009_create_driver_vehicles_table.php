<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000009_create_driver_vehicles_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%driver_vehicles}}', [
            'id' => $this->bigPrimaryKey(),
            'driver_id' => $this->bigInteger()->notNull(),
            'vehicle_id' => $this->bigInteger()->notNull(),
            'assigned_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'unassigned_at' => $this->dateTime()->null(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_driver_vehicles_driver_active', '{{%driver_vehicles}}', ['driver_id', 'unassigned_at']);
        $this->createIndex('idx_driver_vehicles_vehicle_active', '{{%driver_vehicles}}', ['vehicle_id', 'unassigned_at']);
        $this->addForeignKey(
            'fk_driver_vehicles_driver',
            '{{%driver_vehicles}}',
            'driver_id',
            '{{%drivers}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_driver_vehicles_vehicle',
            '{{%driver_vehicles}}',
            'vehicle_id',
            '{{%vehicles}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_driver_vehicles_vehicle', '{{%driver_vehicles}}');
        $this->dropForeignKey('fk_driver_vehicles_driver', '{{%driver_vehicles}}');
        $this->dropTable('{{%driver_vehicles}}');
    }
}
