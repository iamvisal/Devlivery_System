<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\SystemSetting;
use Yii;
use yii\base\InvalidCallException;
use yii\bootstrap5\ActiveForm;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * ABA PayWay / Bakong KHQR admin settings (Step 6).
 *
 * Admin-only. Stores gateway API key, RSA public key, checkout base URL,
 * client/device ids and secrets in `system_settings`. Secret fields
 * (`payway_gateway_api_key`, `payway_rsa_public_key`, `aba_payway_secret`,
 * `bakong_khqr_secret_key`) are masked on display (only the last 4 chars are
 * shown) and can only be updated in full by re-typing the value.
 */
class PaywaySettingController extends Controller
{
    /** Settings that must never be shown in full. */
    private const SECRET_KEYS = [
        'payway_gateway_api_key',
        'payway_rsa_public_key',
        'aba_payway_secret',
        'bakong_khqr_secret_key',
    ];

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['managePaywaySettings'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'update' => ['post'],
                ],
            ],
        ];
    }

    /**
     * List all PayWay / Bakong settings (masked).
     */
    public function actionIndex()
    {
        $query = SystemSetting::find()
            ->where(['group_name' => ['aba_payway', 'bakong', 'payment']])
            ->orderBy(['group_name' => SORT_ASC, 'setting_key' => SORT_ASC]);

        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => false,
        ]);

        return $this->render('index', ['provider' => $provider]);
    }

    /**
     * Update one setting (AJAX). Secret fields require the full new value;
     * non-secret fields are stored as-is.
     */
    public function actionUpdate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->post('Setting', []);
        $key = (string) ($post['setting_key'] ?? '');
        $value = $post['setting_value'] ?? null;

        if ($key === '') {
            return ['ok' => false, 'error' => 'setting_key is required.'];
        }

        $model = SystemSetting::find()->where(['setting_key' => $key])->one();
        if ($model === null) {
            return ['ok' => false, 'error' => 'Setting not found.'];
        }

        // Secrets: only accept a full re-entry (never store a masked value).
        if (in_array($key, self::SECRET_KEYS, true)) {
            if (!is_string($value) || $value === '') {
                return ['ok' => false, 'error' => 'Secret fields must be provided in full.'];
            }
            $model->setting_value = $value;
        } else {
            $model->setting_value = is_string($value) ? $value : (string) $value;
        }

        $model->updated_by = (int) Yii::$app->user->id;
        $model->updated_at = gmdate('Y-m-d H:i:s');

        if (!$model->save(false)) {
            return ['ok' => false, 'error' => json_encode($model->getErrors())];
        }

        return ['ok' => true, 'masked' => $this->mask($key, $model->setting_value)];
    }

    /**
     * Mask a setting value for display: secrets show only the last 4 chars.
     */
    public function mask(string $key, string $value): string
    {
        return self::maskValue($key, $value);
    }

    /**
     * Mask a setting value for display (static, usable from views without
     * instantiating the controller).
     */
    public static function maskValue(string $key, string $value): string
    {
        if (!in_array($key, self::SECRET_KEYS, true)) {
            return $value;
        }
        if ($value === '' || $value === null) {
            return '';
        }
        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', $len - 4) . substr($value, -4);
    }

    /**
     * Setting model or 404.
     */
    protected function findModel(string $key): SystemSetting
    {
        $model = SystemSetting::find()->where(['setting_key' => $key])->one();
        if ($model === null) {
            throw new NotFoundHttpException('Setting not found.');
        }

        return $model;
    }
}
