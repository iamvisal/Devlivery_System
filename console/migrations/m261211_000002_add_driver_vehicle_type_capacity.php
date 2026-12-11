<?php

use yii\db\Migration;

/**
 * Driver vehicle types + per-driver delivery capacity.
 *
 * Adds driver-scoped vehicle_type (moto / tuktuk / van) and capacity
 * (max_active_deliveries, max_weight_kg) so a driver can hold 1 or more
 * simultaneous active deliveries within their limit.
 *
 * Idempotent: every column addition is guarded by a schema check so the
 * migration is safe to re-apply.
 */
class m261211_000002_add_driver_vehicle_type_capacity extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $schema = Yii::$app->db->getTableSchema('{{%drivers}}', true);

        // ---- vehicle_type on drivers (moto / tuktuk / van) ----
        if (!isset($schema->columns['vehicle_type'])) {
            $this->addColumn('{{%drivers}}', 'vehicle_type', $this->string(20)->notNull()->defaultValue('moto')->after('availability'));
            $this->createIndex('idx-drivers-vehicle-type', '{{%drivers}}', 'vehicle_type');
        }

        // ---- max_active_deliveries on drivers ----
        if (!isset($schema->columns['max_active_deliveries'])) {
            $this->addColumn('{{%drivers}}', 'max_active_deliveries', $this->integer()->notNull()->defaultValue(3)->after('vehicle_type'));
        }

        // ---- max_weight_kg on drivers ----
        if (!isset($schema->columns['max_weight_kg'])) {
            $this->addColumn('{{%drivers}}', 'max_weight_kg', $this->decimal(8, 2)->after('max_active_deliveries'));
        }

        // Ensure delivery_assignments imposes no per-driver unique cap.
        // The existing indexes (delivery_id,status) and (driver_id,status) are
        // non-unique, so a driver may hold many active assignments. Nothing to
        // do here — verified by inspection of m261210_000004.

        // order_items already supports 1:N items per order (no unique constraint
        // on order_id). Nothing to do here — verified by inspection of
        // m261210_000003.
    }

    public function down()
    {
        $schema = Yii::$app->db->getTableSchema('{{%drivers}}', true);

        if (isset($schema->columns['vehicle_type'])) {
            $this->dropIndex('idx-drivers-vehicle-type', '{{%drivers}}');
            $this->dropColumn('{{%drivers}}', 'vehicle_type');
        }
        if (isset($schema->columns['max_active_deliveries'])) {
            $this->dropColumn('{{%drivers}}', 'max_active_deliveries');
        }
        if (isset($schema->columns['max_weight_kg'])) {
            $this->dropColumn('{{%drivers}}', 'max_weight_kg');
        }
    }
}
