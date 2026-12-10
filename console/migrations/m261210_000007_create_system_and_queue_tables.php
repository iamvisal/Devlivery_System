<?php

use yii\db\Migration;

/**
 * System & queue: notifications, notification_templates, audit_logs,
 * system_settings (seeded), queue (yii2-queue 2.3 schema).
 */
class m261210_000007_create_system_and_queue_tables extends Migration
{
    private $opt = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';

    public function up()
    {
        $now = date('Y-m-d H:i:s', time());

        $this->createTable('{{%notifications}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned()->notNull(),
            'channel' => $this->string(20)->notNull()->defaultValue('inapp'),
            'title' => $this->string(255)->notNull(),
            'body' => $this->text(),
            'data' => $this->json(),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'sent_at' => $this->dateTime(),
            'read_at' => $this->dateTime(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-notifications-user', '{{%notifications}}', 'user_id', '{{%users}}', 'id', 'CASCADE');
        $this->createIndex('idx-notifications-status', '{{%notifications}}', ['user_id', 'status']);
        $this->createIndex('idx-notifications-unread', '{{%notifications}}', ['user_id', 'read_at']);

        $this->createTable('{{%notification_templates}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'code' => $this->string(50)->notNull()->unique(),
            'name' => $this->string(100)->notNull(),
            'channel' => $this->string(20)->notNull(),
            'title_en' => $this->string(255)->notNull(),
            'title_km' => $this->string(255),
            'body_en' => $this->text(),
            'body_km' => $this->text(),
            'variables' => $this->text(),
            'is_active' => $this->smallInteger()->notNull()->defaultValue(10),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);

        $this->createTable('{{%audit_logs}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'user_id' => $this->bigInteger()->unsigned(),
            'action' => $this->string(100)->notNull(),
            'entity_type' => $this->string(50),
            'entity_id' => $this->bigInteger()->unsigned(),
            'ip_address' => $this->string(45),
            'user_agent' => $this->string(255),
            'changes' => $this->json(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->opt);
        $this->addForeignKey('fk-audit-logs-user', '{{%audit_logs}}', 'user_id', '{{%users}}', 'id', 'SET NULL');
        $this->createIndex('idx-audit-logs-user-time', '{{%audit_logs}}', ['user_id', 'created_at']);
        $this->createIndex('idx-audit-logs-entity', '{{%audit_logs}}', ['entity_type', 'entity_id']);

        $this->createTable('{{%system_settings}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'setting_key' => $this->string(100)->notNull()->unique(),
            'setting_value' => $this->text(),
            'group_name' => $this->string(50)->notNull()->defaultValue('general'),
            'is_secret' => $this->smallInteger()->notNull()->defaultValue(0),
            'description' => $this->string(255),
            'updated_by' => $this->bigInteger()->unsigned(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime(),
        ], $this->opt);
        $this->addForeignKey('fk-system-settings-updated-by', '{{%system_settings}}', 'updated_by', '{{%users}}', 'id', 'SET NULL');

        // Seed non-secret PayWay/KHQR + delivery setting keys; secret values stay empty.
        // [key, value, group, is_secret, description]
        $settings = [
            ['delivery_tracking_prefix', 'TRK-', 'delivery', 0, 'Prefix used when auto-generating tracking numbers'],
            ['delivery_default_currency', 'USD', 'delivery', 0, 'Default currency for orders (USD or KHR)'],
            ['delivery_max_distance_km', '25', 'delivery', 0, 'Max straight-line distance (km) considered deliverable per zone'],
            ['aba_payway_base_url', '', 'aba_payway', 0, 'ABA PayWay API base URL'],
            ['aba_payway_sandbox', '1', 'aba_payway', 0, '1 = use ABA PayWay sandbox environment, 0 = production'],
            ['aba_payway_client_id', '', 'aba_payway', 0, 'ABA PayWay client id (non-secret)'],
            ['aba_payway_device_id', '', 'aba_payway', 0, 'ABA PayWay device id (non-secret)'],
            ['aba_payway_secret', '', 'aba_payway', 1, 'ABA PayWay API secret (kept empty until configured)'],
            ['bakong_khqr_base_url', '', 'bakong', 0, 'Bakong KHQR API base URL'],
            ['bakong_khqr_merchant_code', '', 'bakong', 0, 'Bakong merchant code for KHQR payment strings'],
            ['bakong_khqr_secret_key', '', 'bakong', 1, 'Bakong KHQR secret key (kept empty until configured)'],
            ['payment_qr_ttl_minutes', '15', 'payment', 0, 'QR / payment-link validity window in minutes'],
        ];
        foreach ($settings as $s) {
            $this->insert('{{%system_settings}}', [
                'setting_key' => $s[0],
                'setting_value' => $s[1],
                'group_name' => $s[2],
                'is_secret' => $s[3],
                'description' => $s[4],
                'created_at' => $now,
            ]);
        }

        // queue — final schema of yii2-queue 2.3 db driver (M161119140200Queue
        // + Later + Retry + Priority + JobQueueSize combined for MySQL).
        $this->createTable('{{%queue}}', [
            'id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'channel' => $this->string(64)->notNull(),
            'job' => 'LONGBLOB NOT NULL',
            'pushed_at' => $this->integer()->notNull(),
            'ttr' => $this->integer()->notNull(),
            'delay' => $this->integer()->notNull()->defaultValue(0),
            'priority' => $this->integer()->unsigned()->notNull()->defaultValue(1024),
            'reserved_at' => $this->integer(),
            'attempt' => $this->integer(),
            'done_at' => $this->integer(),
        ], $this->opt);
        $this->createIndex('idx-queue-channel', '{{%queue}}', 'channel');
        $this->createIndex('idx-queue-priority', '{{%queue}}', 'priority');
        $this->createIndex('idx-queue-reserved-at', '{{%queue}}', 'reserved_at');
        $this->createIndex('idx-queue-done-at', '{{%queue}}', 'done_at');
    }

    public function down()
    {
        $this->dropForeignKey('fk-system-settings-updated-by', '{{%system_settings}}');
        $this->dropTable('{{%system_settings}}');
        $this->dropForeignKey('fk-audit-logs-user', '{{%audit_logs}}');
        $this->dropTable('{{%audit_logs}}');
        $this->dropTable('{{%notification_templates}}');
        $this->dropForeignKey('fk-notifications-user', '{{%notifications}}');
        $this->dropTable('{{%notifications}}');
        $this->dropTable('{{%queue}}');
    }
}
