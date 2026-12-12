<?php

declare(strict_types=1);

use yii\db\Migration;

class m261210_000015_create_delivery_assignments_table extends Migration
{
    public function up(): void
    {
        $this->createTable('{{%delivery_assignments}}', [
            'id' => $this->bigPrimaryKey(),
            'delivery_id' => $this->bigInteger()->notNull(),
            'driver_id' => $this->bigInteger()->notNull(),
            'vehicle_id' => $this->bigInteger()->notNull(),
            'assigned_by' => $this->bigInteger()->notNull(),
            'assigned_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'unassigned_at' => $this->dateTime()->null(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx_delivery_assignments_delivery_active', '{{%delivery_assignments}}', ['delivery_id', 'unassigned_at']);
        $this->createIndex('idx_delivery_assignments_driver_active', '{{%delivery_assignments}}', ['driver_id', 'unassigned_at']);
        $this->createIndex('idx_delivery_assignments_vehicle_active', '{{%delivery_assignments}}', ['vehicle_id', 'unassigned_at']);
        $this->addForeignKey(
            'fk_delivery_assignments_delivery',
            '{{%delivery_assignments}}',
            'delivery_id',
            '{{%deliveries}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_delivery_assignments_driver',
            '{{%delivery_assignments}}',
            'driver_id',
            '{{%drivers}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_delivery_assignments_vehicle',
            '{{%delivery_assignments}}',
            'vehicle_id',
            '{{%vehicles}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
        $this->addForeignKey(
            'fk_delivery_assignments_user',
            '{{%delivery_assignments}}',
            'assigned_by',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE',
        );
    }

    public function down(): void
    {
        $this->dropForeignKey('fk_delivery_assignments_user', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk_delivery_assignments_vehicle', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk_delivery_assignments_driver', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk_delivery_assignments_delivery', '{{%delivery_assignments}}');
        $this->dropTable('{{%delivery_assignments}}');
    }
}
