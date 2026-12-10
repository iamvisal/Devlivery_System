<?php

use yii\db\Migration;

/**
 * Step 6: additional ABA PayWay / Bakong system settings.
 *
 * Inserts (idempotently via INSERT IGNORE) the gateway API key, RSA public
 * key, and PayWay checkout base URL setting keys used by PayWaySettingController
 * and the payment engine. Secret values are left empty — operators configure
 * them through the admin UI.
 */
class m261210_000010_add_payway_gateway_rsa_settings extends Migration
{
    public function up()
    {
        $settings = [
            ['payway_gateway_api_key', '', 'aba_payway', 1, 'ABA PayWay gateway API key (x-api-key header)'],
            ['payway_rsa_public_key', '', 'aba_payway', 1, 'ABA PayWay RSA public key for merchant_auth encryption'],
            ['payway_checkout_base_url', 'https://merchant.aba-dkh.kh', 'aba_payway', 0, 'ABA PayWay API base URL for create-tran / check-payment-status'],
        ];
        foreach ($settings as $s) {
            $this->insert('{{%system_settings}}', [
                'setting_key' => $s[0],
                'setting_value' => $s[1],
                'group_name' => $s[2],
                'is_secret' => $s[3],
                'description' => $s[4],
                'created_at' => new \yii\db\Expression('CURRENT_TIMESTAMP'),
                'updated_at' => new \yii\db\Expression('CURRENT_TIMESTAMP'),
            ]);
        }
    }

    public function down()
    {
        foreach (['payway_gateway_api_key', 'payway_rsa_public_key', 'payway_checkout_base_url'] as $key) {
            $this->delete('{{%system_settings}}', ['setting_key' => $key]);
        }
    }
}
