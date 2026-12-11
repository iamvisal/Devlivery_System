<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Add the `payway_payment_link` system setting.
 *
 * The ABA PayWay exclusive payment link used by the gateway service and the
 * checkout modal was previously a hard-coded constant in
 * PayWayGatewayService. It is now a (non-secret) system setting so the admin
 * can enter the merchant's own PayWay link on /admin/payway-setting. The row
 * is seeded with the previous hard-coded default so behavior is unchanged
 * until the admin edits it.
 */
class m261211_000001_add_payway_payment_link_setting extends Migration
{
    /** The previous hard-coded default (PayWayGatewayService::PAYWAY_PAYMENT_LINK). */
    const DEFAULT_LINK = 'https://link.payway.com.kh/ABAPAYbe572466w';

    public function safeUp()
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->insert('{{%system_settings}}', [
            'setting_key' => 'payway_payment_link',
            'setting_value' => self::DEFAULT_LINK,
            'group_name' => 'aba_payway',
            'is_secret' => 0,
            'description' => 'ABA PayWay exclusive payment link — enter your PayWay link from the ABA merchant portal',
            'created_at' => $now,
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%system_settings}}', ['setting_key' => 'payway_payment_link']);
    }
}
