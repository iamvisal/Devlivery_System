<?php

use yii\db\Migration;

/**
 * Finance: payments (ABA PayWay + Bakong KHQR), payment_transactions,
 * driver_cash_collections, expenses.
 */
class m261210_000006_create_payment_finance_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $this->createTable('{{%payments}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'delivery_id' => $this->bigInteger()->unsigned()->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'payment_method' => $this->string(30)->notNull(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'payway_tran_id' => $this->string(100),
            'khqr_string' => $this->text(),
            'khqr_md5' => $this->string(32),
            'aba_deeplink' => $this->text(),
            'payway_client_id' => $this->string(100),
            'payway_device_id' => $this->string(100),
            'payway_session_token' => $this->string(255),
            'payment_link_used' => $this->smallInteger()->notNull()->defaultValue(0),
            'qr_expires_at' => $this->dateTime(),
            'paid_at' => $this->dateTime(),
            'verified_at' => $this->dateTime(),
            'receipt_image_path' => $this->string(255),
            'refund_status' => $this->string(20)->notNull()->defaultValue('NONE'),
            'refunded_amount' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'refund_reason' => $this->text(),
            'refund_tran_id' => $this->string(100),
            'refunded_at' => $this->dateTime(),
            'created_by' => $this->bigInteger()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-payments-delivery', '{{%payments}}', 'delivery_id', '{{%deliveries}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-payments-created-by', '{{%payments}}', 'created_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('uk-payments-payway-tran', '{{%payments}}', 'payway_tran_id', true);
        $this->createIndex('uk-payments-khqr-md5', '{{%payments}}', 'khqr_md5', true);
        $this->createIndex('idx-payments-delivery', '{{%payments}}', 'delivery_id');
        $this->createIndex('idx-payments-status', '{{%payments}}', 'status');

        $this->createTable('{{%payment_transactions}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'payment_id' => $this->bigInteger()->unsigned()->notNull(),
            'txn_type' => $this->string(30)->notNull(),
            'channel' => $this->string(30),
            'reference' => $this->string(255),
            'status' => $this->smallInteger()->notNull(),
            'amount' => $this->decimal(12, 2),
            'currency' => $this->string(3),
            'raw_payload' => $this->json(),
            'occurred_at' => $this->dateTime()->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-payment-txn-payment', '{{%payment_transactions}}', 'payment_id', '{{%payments}}', 'id', 'CASCADE');
        $this->createIndex('idx-payment-txn-type', '{{%payment_transactions}}', ['payment_id', 'txn_type']);
        $this->createIndex('idx-payment-txn-occurred', '{{%payment_transactions}}', 'occurred_at');

        $this->createTable('{{%driver_cash_collections}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'driver_id' => $this->bigInteger()->unsigned()->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'collected_at' => $this->dateTime()->notNull(),
            'collected_by' => $this->bigInteger()->unsigned()->notNull(),
            'receipt_no' => $this->string(50),
            'note' => $this->text(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-cash-coll-driver', '{{%driver_cash_collections}}', 'driver_id', '{{%drivers}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-cash-coll-by', '{{%driver_cash_collections}}', 'collected_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-cash-coll-driver', '{{%driver_cash_collections}}', 'driver_id');
        $this->createIndex('idx-cash-coll-collected', '{{%driver_cash_collections}}', 'collected_at');

        $this->createTable('{{%expenses}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'category' => $this->string(50)->notNull(),
            'amount' => $this->decimal(12, 2)->notNull(),
            'currency' => $this->string(3)->notNull()->defaultValue('USD'),
            'expense_date' => $this->date()->notNull(),
            'reference_no' => $this->string(50),
            'paid_by' => $this->bigInteger()->unsigned()->notNull(),
            'receipt_path' => $this->string(255),
            'note' => $this->text(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-expenses-paid-by', '{{%expenses}}', 'paid_by', '{{%users}}', 'id', 'RESTRICT');
        $this->createIndex('idx-expenses-category-date', '{{%expenses}}', ['category', 'expense_date']);
        $this->createIndex('idx-expenses-status', '{{%expenses}}', 'status');
    }

    public function down()
    {
        $this->dropForeignKey('fk-expenses-paid-by', '{{%expenses}}');
        $this->dropTable('{{%expenses}}');
        $this->dropForeignKey('fk-cash-coll-by', '{{%driver_cash_collections}}');
        $this->dropForeignKey('fk-cash-coll-driver', '{{%driver_cash_collections}}');
        $this->dropTable('{{%driver_cash_collections}}');
        $this->dropForeignKey('fk-payment-txn-payment', '{{%payment_transactions}}');
        $this->dropTable('{{%payment_transactions}}');
        $this->dropForeignKey('fk-payments-created-by', '{{%payments}}');
        $this->dropForeignKey('fk-payments-delivery', '{{%payments}}');
        $this->dropTable('{{%payments}}');
    }
}
