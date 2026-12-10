<?php

use yii\db\Migration;

/**
 * Orders: orders, order_items, order_addresses, order_status_history.
 */
class m261210_000003_create_order_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%orders}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_number' => $this->string(30)->notNull()->unique(),
            'tracking_number' => $this->string(30)->notNull()->unique(),
            'customer_id' => $this->bigInteger()->unsigned()->notNull(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'notes' => $this->text(),
            'subtotal' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'delivery_fee' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'discount_amount' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'total_amount' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-orders-customer', '{{%orders}}', 'customer_id', '{{%customers}}', 'id', 'RESTRICT');
        $this->addForeignKey('fk-orders-created-by', '{{%orders}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-orders-customer', '{{%orders}}', 'customer_id');
        $this->createIndex('idx-orders-status', '{{%orders}}', 'status');
        $this->createIndex('idx-orders-created-at', '{{%orders}}', 'created_at');

        $this->createTable('{{%order_items}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_id' => $this->bigInteger()->unsigned()->notNull(),
            'position' => $this->integer()->notNull()->defaultValue(1),
            'product_name' => $this->string(255)->notNull(),
            'quantity' => $this->decimal(10, 2)->notNull()->defaultValue(1),
            'unit_price' => $this->decimal(12, 2)->notNull(),
            'line_total' => $this->decimal(12, 2)->notNull(),
            'notes' => $this->text(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-order-items-order', '{{%order_items}}', 'order_id', '{{%orders}}', 'id', 'CASCADE');
        $this->createIndex('idx-order-items-order', '{{%order_items}}', 'order_id');

        $this->createTable('{{%order_addresses}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_id' => $this->bigInteger()->unsigned()->notNull(),
            'address_type' => $this->string(20)->notNull(),
            'recipient_name' => $this->string(150)->notNull(),
            'phone' => $this->string(30)->notNull(),
            'address_text' => $this->string(255)->notNull(),
            'province' => $this->string(100),
            'commune' => $this->string(100),
            'district' => $this->string(100),
            'latitude' => $this->decimal(10, 7),
            'longitude' => $this->decimal(10, 7),
            'notes' => $this->text(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-order-addresses-order', '{{%order_addresses}}', 'order_id', '{{%orders}}', 'id', 'CASCADE');
        $this->createIndex('idx-order-addresses-type', '{{%order_addresses}}', ['order_id', 'address_type']);

        $this->createTable('{{%order_status_history}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_id' => $this->bigInteger()->unsigned()->notNull(),
            'old_status' => $this->smallInteger(),
            'new_status' => $this->smallInteger()->notNull(),
            'changed_by' => $this->bigInteger()->unsigned()->notNull(),
            'note' => $this->string(255),
            'changed_at' => $this->dateTime()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-order-history-order', '{{%order_status_history}}', 'order_id', '{{%orders}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-order-history-changed-by', '{{%order_status_history}}', 'changed_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-order-history-order', '{{%order_status_history}}', 'order_id');
    }

    public function down()
    {
        $this->dropForeignKey('fk-order-history-changed-by', '{{%order_status_history}}');
        $this->dropForeignKey('fk-order-history-order', '{{%order_status_history}}');
        $this->dropTable('{{%order_status_history}}');
        $this->dropForeignKey('fk-order-addresses-order', '{{%order_addresses}}');
        $this->dropTable('{{%order_addresses}}');
        $this->dropForeignKey('fk-order-items-order', '{{%order_items}}');
        $this->dropTable('{{%order_items}}');
        $this->dropForeignKey('fk-orders-created-by', '{{%orders}}');
        $this->dropForeignKey('fk-orders-customer', '{{%orders}}');
        $this->dropTable('{{%orders}}');
    }
}
