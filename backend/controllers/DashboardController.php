<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\Driver;
use common\models\Payment;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * Admin dashboard KPIs (Step 6).
 *
 * Deliveries today, active deliveries, available drivers, daily revenue and
 * delivery success rate — all computed from `deliveries` / `payments` in UTC.
 */
class DashboardController extends Controller
{
    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['viewFinancialReports'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Admin dashboard with key performance indicators.
     */
    public function actionIndex()
    {
        $today = gmdate('Y-m-d');
        $todayStart = $today . ' 00:00:00';
        $todayEnd = $today . ' 23:59:59';

        $deliveriesToday = (int) Delivery::find()
            ->andWhere(['between', 'created_at', $todayStart, $todayEnd])
            ->count();

        $activeDeliveries = (int) Delivery::find()
            ->where(['in', 'status', Delivery::ACTIVE_STATUSES])
            ->count();

        $availableDrivers = (int) Driver::find()
            ->where(['status' => Driver::STATUS_ACTIVE, 'availability' => Driver::AVAILABILITY_AVAILABLE])
            ->count();

        // Daily revenue: paid payments created today (USD + KHR converted at
        // the configured rate).
        $dailyRevenue = 0.0;
        $paidToday = Payment::find()
            ->alias('p')
            ->andWhere(['p.status' => Payment::STATUS_PAID])
            ->andWhere(['between', 'p.created_at', $todayStart, $todayEnd])
            ->all();
        $khrUsdRate = (float) $this->khrUsdRate();
        foreach ($paidToday as $p) {
            $amount = (float) $p->amount;
            if ($p->currency === 'KHR') {
                $amount = $amount / $khrUsdRate;
            }
            $dailyRevenue += $amount;
        }

        // Delivery success rate = delivered / (delivered + failed + returned + cancelled).
        $delivered = (int) Delivery::find()->where(['status' => Delivery::STATUS_DELIVERED])->count();
        $terminal = (int) Delivery::find()
            ->where(['in', 'status', Delivery::TERMINAL_STATUSES])
            ->count();
        $successRate = $terminal > 0 ? round(($delivered / $terminal) * 100, 1) : 0.0;

        return $this->render('index', [
            'deliveriesToday' => $deliveriesToday,
            'activeDeliveries' => $activeDeliveries,
            'availableDrivers' => $availableDrivers,
            'dailyRevenue' => $dailyRevenue,
            'successRate' => $successRate,
            'delivered' => $delivered,
            'terminal' => $terminal,
        ]);
    }

    private function khrUsdRate(): float
    {
        $row = \common\models\SystemSetting::find()
            ->where(['setting_key' => 'payment_khr_usd_rate'])
            ->one();
        if ($row !== null) {
            $rate = (float) $row->setting_value;
            if ($rate > 0) {
                return $rate;
            }
        }

        return 4100.0;
    }
}
