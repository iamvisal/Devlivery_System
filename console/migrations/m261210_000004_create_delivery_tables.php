<?php

use yii\db\Migration;

/**
 * Deliveries: deliveries, delivery_assignments, delivery_status_history,
 * delivery_proofs, delivery_attempts, delivery_returns.
 */
class m261210_000004_create_delivery_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%deliveries}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_id' => $this->bigInteger()->unsigned()->notNull()->unique(),
            'delivery_code' => $this->string(30)->notNull()->unique(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'fee' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'scheduled_at' => $this->dateTime(),
            'delivered_at' => $this->dateTime(),
            'cancelled_at' => $this->dateTime(),
            'notes' => $this->text(),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-deliveries-order', '{{%deliveries}}', 'order_id', '{{%orders}}', 'id', 'RESTRICT');
        $this->addForeignKey('fk-deliveries-created-by', '{{%deliveries}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-deliveries-status', '{{%deliveries}}', 'status');
        $this->createIndex('idx-deliveries-scheduled', '{{%deliveries}}', 'scheduled_at');

        $this->createTable('{{%delivery_assignments}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull(),
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'vehicle_id' => $this->bigInteger()->unsigned(),
            'assigned_by' => $this->bigInteger()->unsigned()->notNull(),
            'assigned_at' => $this->dateTime()->notNull(),
            'unassigned_at' => $this->dateTime(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-deliveries-assign-delivery', '{{%delivery_assignments}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-deliveries-assign-driver', '{{%delivery_assignments}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-deliveries-assign-vehicle', '{{%delivery_assignments}}', 'vehicle_id', '{{%vehicles}}', 'id', 'SET NULL');
        $this->addForeignKey('fk-deliveries-assign-by', '{{%delivery_assignments}}', 'assigned_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-delivery-assignments-status', '{{%delivery_assignments}}', ['delivery_id', 'status']);
        $this->createIndex('idx-delivery-assignments-driver', '{{%delivery_assignments}}', ['driver_id', 'status']);

        $this->createTable('{{%delivery_status_history}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull(),
            'old_status' => $this->smallInteger(),
            'new_status' => $this->smallInteger()->notNull(),
            'driver_id' => $this->bigInteger()->unsigned(),
            'note' => $this->string(255),
            'changed_at' => $this->dateTime()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-delivery-history-delivery', '{{%delivery_status_history}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-delivery-history-driver', '{{%delivery_status_history}}', 'driver_id', '{{%drivers}}', 'id', 'SET NULL');
        $this->createIndex('idx-delivery-history-delivery', '{{%delivery_status_history}}', 'delivery_id');

        $this->createTable('{{%delivery_proofs}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull(),
            'photo_path' => $this->string(255)->notNull(),
            'signature_path' => $this->string(255),
            'proof_type' => $this->string(30)->notNull()->defaultValue('delivery'),
            'latitude' => $this->decimal(10, 7),
            'longitude' => $this->decimal(10, 7),
            'recorded_at' => $this->dateTime()->notNull(),
            'captured_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-delivery-proofs-delivery', '{{%delivery_proofs}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-delivery-proofs-driver', '{{%delivery_proofs}}', 'captured_by', '{{%drivers}}', 'id', 'RESTRICT');
        $this->createIndex('idx-delivery-proofs-delivery', '{{%delivery_proofs}}', 'delivery_id');

        $this->createTable('{{%delivery_attempts}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull(),
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'attempted_at' => $this->dateTime()->notNull(),
            'outcome' => $this->smallInteger()->notNull(),
            'note' => $this->string(255),
            'latitude' => $this->decimal(10, 7),
            'longitude' => $this->decimal(10, 7),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-delivery-attempts-delivery', '{{%delivery_attempts}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-delivery-attempts-driver', '{{%delivery_attempts}}', 'driver_id', '{{%drivers}}', 'id', 'RESTRICT');
        $this->createIndex('idx-delivery-attempts-order', '{{%delivery_attempts}}', ['delivery_id', 'attempted_at']);

        $this->createTable('{{%delivery_returns}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull()->unique(),
            'reason' => $this->smallInteger()->notNull(),
            'reason_note' => $this->text(),
            'returned_at' => $this->dateTime()->notNull(),
            'returned_to' => $this->string(150),
            'processed_by' => $this->bigInteger()->unsigned()->notNull(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-delivery-returns-delivery', '{{%delivery_returns}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-delivery-returns-processed', '{{%delivery_returns}}', 'processed_by', '{{%users}}', 'id', 'RESTRICT');
    }

    public function down()
    {
        $this->dropForeignKey('fk-delivery-returns-processed', '{{%delivery_returns}}');
        $this->dropForeignKey('fk-delivery-returns-delivery', '{{%delivery_returns}}');
        $this->dropTable('{{%delivery_returns}}');
        $this->dropForeignKey('fk-delivery-attempts-driver', '{{%delivery_attempts}}');
        $this->dropForeignKey('fk-delivery-attempts-delivery', '{{%delivery_attempts}}');
        $this->dropTable('{{%delivery_attempts}}');
        $this->dropForeignKey('fk-delivery-proofs-driver', '{{%delivery_proofs}}');
        $this->dropForeignKey('fk-delivery-proofs-delivery', '{{%delivery_proofs}}');
        $this->dropTable('{{%delivery_proofs}}');
        $this->dropForeignKey('fk-delivery-history-driver', '{{%delivery_status_history}}');
        $this->dropForeignKey('fk-delivery-history-delivery', '{{%delivery_status_history}}');
        $this->dropTable('{{%delivery_status_history}}');
        $this->dropForeignKey('fk-deliveries-assign-by', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk-deliveries-assign-vehicle', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk-deliveries-assign-driver', '{{%delivery_assignments}}');
        $this->dropForeignKey('fk-deliveries-assign-delivery', '{{%delivery_assignments}}');
        $this->dropTable('{{%delivery_assignments}}');
        $this->dropForeignKey('fk-deliveries-created-by', '{{%deliveries}}');
        $this->dropForeignKey('fk-deliveries-order', '{{%deliveries}}');
        $this->dropTable('{{%deliveries}}');
    }
}
