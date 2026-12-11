<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Guest booking & customer access layer.
 *
 * - customers: adds customer_type ('guest'|'registered'), keeps user_id nullable.
 * - orders: adds nullable unique idempotency_key; created_by becomes nullable.
 * - guest_booking_access: SHA-256 token_hash scoped to order_id (token-to-session exchange).
 * - customer_otp_verifications: OTP codes for guest->registered claim flow.
 */
class m261210_000011_guest_booking_customer_access extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        // --- customers: customer_type + nullable user_id ---
        $this->addColumn('{{%customers}}', 'customer_type', $this->string(10)->notNull()->defaultValue('registered')->after('user_id'));
        $this->alterColumn('{{%customers}}', 'user_id', $this->bigInteger()->unsigned());
        $this->createIndex('idx-customers-type', '{{%customers}}', 'customer_type');

        // --- orders: idempotency_key (nullable unique); created_by nullable ---
        $this->addColumn('{{%orders}}', 'idempotency_key', $this->string(64)->unique()->after('tracking_number'));
        $this->alterColumn('{{%orders}}', 'created_by', $this->bigInteger()->unsigned());
        $this->createIndex('idx-orders-idempotency', '{{%orders}}', 'idempotency_key');

        // --- guest_booking_access: token-to-session access scoped to order_id ---
        $this->createTable('{{%guest_booking_access}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'order_id' => $this->bigInteger()->unsigned()->notNull()->unique(),
            'token_hash' => $this->string(64)->notNull()->unique(),
            'expires_at' => $this->dateTime()->notNull(),
            'revoked_at' => $this->dateTime(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-guest-access-order', '{{%guest_booking_access}}', 'order_id', '{{%orders}}', 'id', 'CASCADE');
        $this->createIndex('idx-guest-access-token', '{{%guest_booking_access}}', 'token_hash');
        $this->createIndex('idx-guest-access-order', '{{%guest_booking_access}}', 'order_id');

        // --- customer_otp_verifications: phone OTP for guest claim flow ---
        $this->createTable('{{%customer_otp_verifications}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'customer_id' => $this->bigInteger()->unsigned(),
            'phone' => $this->string(30)->notNull(),
            'code_hash' => $this->string(64)->notNull(),
            'expires_at' => $this->dateTime()->notNull(),
            'verified_at' => $this->dateTime(),
            'attempts' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-otp-customer', '{{%customer_otp_verifications}}', 'customer_id', '{{%customers}}', 'id', 'CASCADE');
        $this->createIndex('idx-otp-phone', '{{%customer_otp_verifications}}', 'phone');
        $this->createIndex('idx-otp-customer', '{{%customer_otp_verifications}}', 'customer_id');
    }

    public function down()
    {
        $this->dropForeignKey('fk-otp-customer', '{{%customer_otp_verifications}}');
        $this->dropTable('{{%customer_otp_verifications}}');
        $this->dropForeignKey('fk-guest-access-order', '{{%guest_booking_access}}');
        $this->dropTable('{{%guest_booking_access}}');
        $this->dropIndex('idx-orders-idempotency', '{{%orders}}');
        $this->dropColumn('{{%orders}}', 'idempotency_key');
        $this->alterColumn('{{%orders}}', 'created_by', $this->bigInteger()->unsigned()->notNull());
        $this->dropIndex('idx-customers-type', '{{%customers}}');
        $this->dropColumn('{{%customers}}', 'customer_type');
        $this->alterColumn('{{%customers}}', 'user_id', $this->bigInteger()->unsigned()->notNull());
    }
}
