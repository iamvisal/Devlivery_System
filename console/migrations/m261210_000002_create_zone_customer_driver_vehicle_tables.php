<?php

use yii\db\Migration;

/**
 * Geography & people: delivery_zones, customers, customer_addresses,
 * customer_contacts, drivers, vehicles, driver_vehicles.
 */
class m261210_000002_create_zone_customer_driver_vehicle_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%delivery_zones}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'zone_code' => $this->string(20)->notNull()->unique(),
            'name' => $this->string(100)->notNull(),
            'description' => $this->text(),
            'base_fee' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'min_per_km' => $this->decimal(12, 2),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-zones-created-by', '{{%delivery_zones}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');

        $this->createTable('{{%customers}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned(),
            'customer_code' => $this->string(20)->notNull()->unique(),
            'name' => $this->string(150)->notNull(),
            'phone' => $this->string(30)->notNull(),
            'email' => $this->string(255),
            'notes' => $this->text(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-customers-user', '{{%customers}}', 'user_id', '{{%users}}', 'id', 'SET NULL');
        $this->addForeignKey('fk-customers-created-by', '{{%customers}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-customers-user', '{{%customers}}', 'user_id');
        $this->createIndex('idx-customers-status', '{{%customers}}', 'status');

        $this->createTable('{{%customer_addresses}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'customer_id' => $this->bigInteger()->unsigned()->notNull(),
            'label' => $this->string(50),
            'address_text' => $this->string(255)->notNull(),
            'province' => $this->string(100),
            'commune' => $this->string(100),
            'district' => $this->string(100),
            'latitude' => $this->decimal(10, 7),
            'longitude' => $this->decimal(10, 7),
            'is_primary' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-cust-addresses-customer', '{{%customer_addresses}}', 'customer_id', '{{%customers}}', 'id', 'CASCADE');
        $this->createIndex('idx-cust-addresses-customer', '{{%customer_addresses}}', 'customer_id');

        $this->createTable('{{%customer_contacts}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'customer_id' => $this->bigInteger()->unsigned()->notNull(),
            'name' => $this->string(150),
            'relationship' => $this->string(50),
            'phone' => $this->string(30)->notNull(),
            'is_default' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-cust-contacts-customer', '{{%customer_contacts}}', 'customer_id', '{{%customers}}', 'id', 'CASCADE');
        $this->createIndex('idx-cust-contacts-customer', '{{%customer_contacts}}', 'customer_id');

        $this->createTable('{{%drivers}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned()->notNull()->unique(),
            'driver_code' => $this->string(20)->notNull()->unique(),
            'license_number' => $this->string(50),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'availability' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-drivers-user', '{{%drivers}}', 'user_id', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-drivers-status', '{{%drivers}}', 'status');
        $this->createIndex('idx-drivers-availability', '{{%drivers}}', 'availability');

        $this->createTable('{{%vehicles}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'vehicle_code' => $this->string(20)->notNull()->unique(),
            'plate_number' => $this->string(50)->notNull(),
            'make' => $this->string(50),
            'model' => $this->string(50),
            'year' => $this->string(4),
            'vehicle_type' => $this->string(50)->notNull()->defaultValue('motorbike'),
            'max_weight_kg' => $this->decimal(10, 2),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-vehicles-created-by', '{{%vehicles}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');

        $this->createTable('{{%driver_vehicles}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'vehicle_id' => $this->bigInteger()->unsigned()->notNull(),
            'assigned_at' => $this->dateTime()->notNull(),
            'returned_at' => $this->dateTime(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-driver-vehicles-driver', '{{%driver_vehicles}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-driver-vehicles-vehicle', '{{%driver_vehicles}}', 'vehicle_id', '{{%vehicles}}', 'id', 'CASCADE');
        $this->createIndex('idx-driver-vehicles-driver', '{{%driver_vehicles}}', ['driver_id', 'status']);
        $this->createIndex('idx-driver-vehicles-vehicle', '{{%driver_vehicles}}', 'vehicle_id');
    }

    public function down()
    {
        $this->dropForeignKey('fk-driver-vehicles-vehicle', '{{%driver_vehicles}}');
        $this->dropForeignKey('fk-driver-vehicles-driver', '{{%driver_vehicles}}');
        $this->dropTable('{{%driver_vehicles}}');
        $this->dropForeignKey('fk-vehicles-created-by', '{{%vehicles}}');
        $this->dropTable('{{%vehicles}}');
        $this->dropForeignKey('fk-drivers-user', '{{%drivers}}');
        $this->dropTable('{{%drivers}}');
        $this->dropForeignKey('fk-cust-contacts-customer', '{{%customer_contacts}}');
        $this->dropTable('{{%customer_contacts}}');
        $this->dropForeignKey('fk-cust-addresses-customer', '{{%customer_addresses}}');
        $this->dropTable('{{%customer_addresses}}');
        $this->dropForeignKey('fk-customers-created-by', '{{%customers}}');
        $this->dropForeignKey('fk-customers-user', '{{%customers}}');
        $this->dropTable('{{%customers}}');
        $this->dropForeignKey('fk-zones-created-by', '{{%delivery_zones}}');
        $this->dropTable('{{%delivery_zones}}');
    }
}
