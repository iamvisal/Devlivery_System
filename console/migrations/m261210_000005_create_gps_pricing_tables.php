<?php

use yii\db\Migration;

/**
 * GPS & pricing: driver_location_sessions, driver_locations, geofence_events, pricing_rules.
 */
class m261210_000005_create_gps_pricing_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%driver_location_sessions}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'device_id' => $this->string(100),
            'started_at' => $this->dateTime()->notNull(),
            'ended_at' => $this->dateTime(),
            'note' => $this->text(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-loc-sessions-driver', '{{%driver_location_sessions}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->createIndex('idx-loc-sessions-driver', '{{%driver_location_sessions}}', 'driver_id');

        $this->createTable('{{%driver_locations}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'session_id' => $this->bigInteger()->unsigned(),
            'latitude' => $this->decimal(10, 7)->notNull(),
            'longitude' => $this->decimal(10, 7)->notNull(),
            'accuracy' => $this->decimal(10, 2),
            'speed_kmh' => $this->decimal(10, 2),
            'heading' => $this->smallInteger(),
            'battery_level' => $this->smallInteger(),
            'recorded_at' => $this->dateTime()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-loc-driver', '{{%driver_locations}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-loc-session', '{{%driver_locations}}', 'session_id', '{{%driver_location_sessions}}', 'id', 'SET NULL');
        $this->createIndex('idx-driver-locations-time', '{{%driver_locations}}', ['driver_id', 'recorded_at']);
        $this->createIndex('idx-driver-locations-session', '{{%driver_locations}}', 'session_id');

        $this->createTable('{{%geofence_events}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'zone_id' => $this->bigInteger()->unsigned()->notNull(),
            'event_type' => $this->string(30)->notNull(),
            'latitude' => $this->decimal(10, 7)->notNull(),
            'longitude' => $this->decimal(10, 7)->notNull(),
            'occurred_at' => $this->dateTime()->notNull(),
            'payload' => $this->json(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-geofence-driver', '{{%geofence_events}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-geofence-zone', '{{%geofence_events}}', 'zone_id', '{{%delivery_zones}}', 'id', 'CASCADE');
        $this->createIndex('idx-geofence-driver', '{{%geofence_events}}', ['driver_id', 'occurred_at']);
        $this->createIndex('idx-geofence-zone', '{{%geofence_events}}', ['zone_id', 'occurred_at']);

        $this->createTable('{{%pricing_rules}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'zone_id' => $this->bigInteger()->unsigned()->notNull(),
            'rule_type' => $this->string(30)->notNull(),
            'min_value' => $this->decimal(12, 2),
            'max_value' => $this->decimal(12, 2),
            'rate' => $this->decimal(12, 2)->notNull(),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'is_active' => $this->smallInteger()->notNull()->defaultValue(10),
            'valid_from' => $this->date(),
            'valid_until' => $this->date(),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-pricing-zone', '{{%pricing_rules}}', 'zone_id', '{{%delivery_zones}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-pricing-created-by', '{{%pricing_rules}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-pricing-rule-type', '{{%pricing_rules}}', ['zone_id', 'rule_type']);
    }

    public function down()
    {
        $this->dropForeignKey('fk-pricing-created-by', '{{%pricing_rules}}');
        $this->dropForeignKey('fk-pricing-zone', '{{%pricing_rules}}');
        $this->dropTable('{{%pricing_rules}}');
        $this->dropForeignKey('fk-geofence-zone', '{{%geofence_events}}');
        $this->dropForeignKey('fk-geofence-driver', '{{%geofence_events}}');
        $this->dropTable('{{%geofence_events}}');
        $this->dropForeignKey('fk-loc-session', '{{%driver_locations}}');
        $this->dropForeignKey('fk-loc-driver', '{{%driver_locations}}');
        $this->dropTable('{{%driver_locations}}');
        $this->dropForeignKey('fk-loc-sessions-driver', '{{%driver_location_sessions}}');
        $this->dropTable('{{%driver_location_sessions}}');
    }
}
