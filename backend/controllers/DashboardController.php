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
     *
     * Global KPI cards (today/UTC) stay stable; a date-range filter
     * (today/week/month/custom) adds range-scoped KPIs: delivery status
     * breakdown, revenue, outstanding payments and cash collection.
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

        // --- Range-scoped KPIs (filterable by today/week/month/custom) ---
        [$rangeStart, $rangeEnd, $rangeLabel] = $this->buildRange();

        // Status breakdown among deliveries created in the range, bucketed by
        // their current status.
        $statusCounts = $this->statusBreakdownInRange($rangeStart, $rangeEnd);

        // Revenue: paid payments created in the range (KHR -> USD).
        $rangeRevenue = 0.0;
        $outstanding = 0.0;
        $outstandingCount = 0;
        $cashCollection = 0.0;
        $rangePayments = Payment::find()
            ->alias('p')
            ->andWhere(['between', 'p.created_at', $rangeStart, $rangeEnd])
            ->all();
        foreach ($rangePayments as $p) {
            $amountUsd = (float) $p->amount;
            if ($p->currency === 'KHR') {
                $amountUsd = $amountUsd / $khrUsdRate;
            }
            if ((int) $p->status === Payment::STATUS_PAID) {
                $rangeRevenue += $amountUsd;
                if (in_array($p->payment_method, [Payment::METHOD_CASH, Payment::METHOD_COD], true)) {
                    $cashCollection += $amountUsd;
                }
            } elseif ((int) $p->status === Payment::STATUS_PENDING) {
                $outstanding += $amountUsd;
                $outstandingCount++;
            }
        }

        return $this->render('index', [
            'deliveriesToday' => $deliveriesToday,
            'activeDeliveries' => $activeDeliveries,
            'availableDrivers' => $availableDrivers,
            'dailyRevenue' => $dailyRevenue,
            'successRate' => $successRate,
            'delivered' => $delivered,
            'terminal' => $terminal,
            // range-scoped
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'rangeLabel' => $rangeLabel,
            'range' => $this->requestedRangeKey(),
            'rangeFrom' => $this->requestedParam('from'),
            'rangeTo' => $this->requestedParam('to'),
            'deliveriesInRange' => array_sum($statusCounts),
            'statusPending' => $statusCounts['pending'],
            'statusAssigned' => $statusCounts['assigned'],
            'statusInTransit' => $statusCounts['in_transit'],
            'statusDelivered' => $statusCounts['delivered'],
            'statusFailed' => $statusCounts['failed'],
            'rangeRevenue' => $rangeRevenue,
            'outstanding' => $outstanding,
            'outstandingCount' => $outstandingCount,
            'cashCollection' => $cashCollection,
        ]);
    }

    /**
     * Resolve the requested range key (today/week/month/custom) from GET.
     */
    private function requestedRangeKey(): string
    {
        $allowed = ['today', 'week', 'month', 'custom'];
        $key = strtolower((string) Yii::$app->request->get('range', 'today'));
        return in_array($key, $allowed, true) ? $key : 'today';
    }

    private function requestedParam(string $name): string
    {
        return (string) Yii::$app->request->get($name, '');
    }

    /**
     * Build the UTC [start, end] window and a label for the active range filter.
     *
     * @return array{0:string,1:string,2:string} [start, end, label]
     */
    private function buildRange(): array
    {
        $key = $this->requestedRangeKey();
        $today = gmdate('Y-m-d');

        switch ($key) {
            case 'week':
                $start = gmdate('Y-m-d', strtotime('-6 days'));
                return [$start . ' 00:00:00', $today . ' 23:59:59', 'Last 7 days'];
            case 'month':
                $start = gmdate('Y-m-01');
                $end = gmdate('Y-m-t');
                return [$start . ' 00:00:00', $end . ' 23:59:59', gmdate('F Y')];
            case 'custom':
                $from = $this->validDate($this->requestedParam('from'), $today);
                $to = $this->validDate($this->requestedParam('to'), $today);
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                return [$from . ' 00:00:00', $to . ' 23:59:59', "$from to $to"];
            case 'today':
            default:
                return [$today . ' 00:00:00', $today . ' 23:59:59', $today];
        }
    }

    private function validDate(string $value, string $fallback): string
    {
        $value = trim($value);
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        if ($d === false) {
            return $fallback;
        }
        return $d->format('Y-m-d');
    }

    /**
     * Bucket delivery counts (created in [start,end]) by current status:
     * pending / assigned / in_transit / delivered / failed.
     *
     * @return array<string,int>
     */
    private function statusBreakdownInRange(string $start, string $end): array
    {
        $rows = Delivery::find()
            ->select(['status', 'COUNT(*) AS total'])
            ->andWhere(['between', 'created_at', $start, $end])
            ->groupBy('status')
            ->asArray()
            ->all();

        $counts = ['pending' => 0, 'assigned' => 0, 'in_transit' => 0, 'delivered' => 0, 'failed' => 0];
        $buckets = [
            'pending' => [Delivery::STATUS_PENDING, Delivery::STATUS_CONFIRMED, Delivery::STATUS_READY_FOR_DISPATCH],
            'assigned' => [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED],
            'in_transit' => [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED],
            'delivered' => [Delivery::STATUS_DELIVERED],
            'failed' => [Delivery::STATUS_FAILED, Delivery::STATUS_RETURNED, Delivery::STATUS_CANCELLED],
        ];
        $byStatus = [];
        foreach ($rows as $row) {
            $byStatus[(int) $row['status']] = (int) $row['total'];
        }
        foreach ($buckets as $bucket => $statuses) {
            foreach ($statuses as $s) {
                $counts[$bucket] += $byStatus[$s] ?? 0;
            }
        }
        return $counts;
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
