<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\Driver;
use common\models\Expense;
use common\models\Order;
use common\models\Payment;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;

/**
 * Finance & operations reports (Step 6).
 *
 *   actionIndex   report picker (payments, cash collections, expenses,
 *                 deliveries, revenue)
 *   actionPayments  payments within a date range (+ CSV export)
 *   actionCash     driver cash collections (+ CSV export)
 *   actionExpenses operating expenses (+ CSV export)
 *   actionRevenue  revenue by day / method (+ CSV export)
 *   actionDeliveries delivery status breakdown (+ CSV export)
 *
 * Exports are CSV (Excel-opens-CSV natively). Excel (.xlsx) is not a
 * dependency: phpoffice/phpspreadsheet is not installed, so the "Export
 * Excel" action streams a CSV with an .xls extension that Excel reads.
 */
class ReportController extends Controller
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
     * Report picker.
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Payments report.
     */
    public function actionPayments()
    {
        $range = $this->dateRange();
        $query = Payment::find()
            ->alias('p')
            ->joinWith('delivery d')
            ->joinWith('order o')
            ->andWhere(['between', 'p.created_at', $range['from'], $range['to']])
            ->orderBy(['p.created_at' => SORT_DESC]);

        $provider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        if (Yii::$app->request->get('export') === 'csv') {
            return $this->exportCsv(
                $query->all(),
                ['id', 'delivery_code', 'order_number', 'payment_method', 'currency', 'amount', 'status', 'created_at'],
                'payments-' . $range['from'] . '.csv',
                function ($p) {
                    return [
                        'id' => (int) $p->id,
                        'delivery_code' => $p->delivery?->delivery_code ?? '—',
                        'order_number' => $p->delivery?->order?->order_number ?? '—',
                        'payment_method' => $p->payment_method,
                        'currency' => $p->currency,
                        'amount' => number_format((float) $p->amount, 2),
                        'status' => Payment::STATUS_MAP[$p->status] ?? $p->status,
                        'created_at' => $p->created_at,
                    ];
                }
            );
        }

        return $this->render('payments', [
            'provider' => $provider,
            'range' => $range,
        ]);
    }

    /**
     * Driver cash collections report.
     */
    public function actionCash()
    {
        $range = $this->dateRange();
        $query = \common\models\DriverCashCollection::find()
            ->alias('c')
            ->joinWith('driver dr')
            ->joinWith('driver.user u')
            ->andWhere(['between', 'c.collected_at', $range['from'], $range['to']])
            ->orderBy(['c.collected_at' => SORT_DESC]);

        $provider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        if (Yii::$app->request->get('export') === 'csv') {
            return $this->exportCsv(
                $query->all(),
                ['id', 'driver', 'amount', 'currency', 'receipt_no', 'status', 'collected_at'],
                'cash-collections-' . $range['from'] . '.csv',
                function ($c) {
                    return [
                        'id' => (int) $c->id,
                        'driver' => $c->driver?->driver_code ?? '—',
                        'amount' => number_format((float) $c->amount, 2),
                        'currency' => $c->currency,
                        'receipt_no' => $c->receipt_no ?? '—',
                        'status' => \common\models\DriverCashCollection::STATUS_MAP[$c->status] ?? $c->status,
                        'collected_at' => $c->collected_at,
                    ];
                }
            );
        }

        return $this->render('cash', [
            'provider' => $provider,
            'range' => $range,
        ]);
    }

    /**
     * Operating expenses report.
     */
    public function actionExpenses()
    {
        $range = $this->dateRange();
        $query = Expense::find()
            ->alias('e')
            ->joinWith('paidBy u')
            ->andWhere(['between', 'e.expense_date', $range['from'], $range['to']])
            ->orderBy(['e.expense_date' => SORT_DESC, 'e.id' => SORT_DESC]);

        $provider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        if (Yii::$app->request->get('export') === 'csv') {
            return $this->exportCsv(
                $query->all(),
                ['id', 'category', 'amount', 'currency', 'reference_no', 'status', 'expense_date'],
                'expenses-' . $range['from'] . '.csv',
                function ($e) {
                    return [
                        'id' => (int) $e->id,
                        'category' => $e->category,
                        'amount' => number_format((float) $e->amount, 2),
                        'currency' => $e->currency,
                        'reference_no' => $e->reference_no ?? '—',
                        'status' => Expense::STATUS_MAP[$e->status] ?? $e->status,
                        'expense_date' => $e->expense_date,
                    ];
                }
            );
        }

        return $this->render('expenses', [
            'provider' => $provider,
            'range' => $range,
        ]);
    }

    /**
     * Revenue report: revenue by day and by payment method.
     */
    public function actionRevenue()
    {
        $range = $this->dateRange();

        $rows = Payment::find()
            ->alias('p')
            ->select(['DATE(p.created_at) AS day', 'p.currency', 'SUM(p.amount) AS total', 'COUNT(*) AS cnt'])
            ->andWhere(['p.status' => Payment::STATUS_PAID])
            ->andWhere(['between', 'p.created_at', $range['from'], $range['to']])
            ->groupBy(['day', 'p.currency'])
            ->orderBy(['day' => SORT_DESC])
            ->all();

        $khrUsdRate = (float) $this->khrUsdRate();
        $daily = [];
        $byMethod = [];
        $grandTotal = 0.0;
        foreach ($rows as $r) {
            $day = (string) $r['day'];
            $amountUsd = (float) $r['total'];
            if ($r['currency'] === 'KHR' && $khrUsdRate > 0) {
                $amountUsd = $amountUsd / $khrUsdRate;
            }
            if (!isset($daily[$day])) {
                $daily[$day] = ['day' => $day, 'usd' => 0.0, 'count' => 0];
            }
            $daily[$day]['usd'] += $amountUsd;
            $daily[$day]['count'] += (int) $r['cnt'];
            $grandTotal += $amountUsd;
        }

        if (Yii::$app->request->get('export') === 'csv') {
            $data = [];
            foreach ($daily as $day => $row) {
                $data[] = [
                    'day' => $row['day'],
                    'revenue_usd' => number_format($row['usd'], 2),
                    'payments' => $row['count'],
                ];
            }
            return $this->exportCsvRows(
                $data,
                ['day', 'revenue_usd', 'payments'],
                'revenue-' . $range['from'] . '.csv'
            );
        }

        return $this->render('revenue', [
            'daily' => array_values($daily),
            'grandTotal' => round($grandTotal, 2),
            'range' => $range,
        ]);
    }

    /**
     * Delivery status breakdown report.
     */
    public function actionDeliveries()
    {
        $range = $this->dateRange();
        $query = Delivery::find()
            ->alias('d')
            ->andWhere(['between', 'd.created_at', $range['from'], $range['to']]);

        $provider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 50],
        ]);

        // Status counts.
        $counts = [];
        foreach (Delivery::STATUS_MAP as $status => $label) {
            $counts[$status] = (int) Delivery::find()
                ->where(['status' => $status])
                ->andWhere(['between', 'created_at', $range['from'], $range['to']])
                ->count();
        }

        if (Yii::$app->request->get('export') === 'csv') {
            return $this->exportCsv(
                $query->all(),
                ['id', 'delivery_code', 'order_number', 'status', 'fee', 'currency', 'created_at'],
                'deliveries-' . $range['from'] . '.csv',
                function ($d) {
                    return [
                        'id' => (int) $d->id,
                        'delivery_code' => $d->delivery_code,
                        'order_number' => $d->order?->order_number ?? '—',
                        'status' => Delivery::STATUS_MAP[$d->status] ?? $d->status,
                        'fee' => number_format((float) $d->fee, 2),
                        'currency' => $d->currency,
                        'created_at' => $d->created_at,
                    ];
                }
            );
        }

        return $this->render('deliveries', [
            'provider' => $provider,
            'counts' => $counts,
            'range' => $range,
        ]);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Resolve the report date range from `from` / `to` query params (UTC date
     * strings), defaulting to today.
     *
     * @return array ['from'=>'Y-m-d 00:00:00', 'to'=>'Y-m-d 23:59:59']
     */
    private function dateRange(): array
    {
        $from = (string) Yii::$app->request->get('from', gmdate('Y-m-d'));
        $to = (string) Yii::$app->request->get('to', gmdate('Y-m-d'));

        return [
            'from' => $from . ' 00:00:00',
            'to' => $to . ' 23:59:59',
        ];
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

    /**
     * Stream an array of models as CSV (Excel-compatible).
     */
    private function exportCsv(array $models, array $columns, string $filename, callable $row): Response
    {
        $rows = [];
        foreach ($models as $m) {
            $rows[] = $row($m);
        }

        return $this->exportCsvRows($rows, $columns, $filename);
    }

    /**
     * Stream rows as CSV.
     */
    private function exportCsvRows(array $rows, array $columns, string $filename): Response
    {
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        Yii::$app->response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        Yii::$app->response->headers->set('Cache-Control', 'no-store');

        $out = fopen('php://output', 'w');
        fputcsv($out, $columns);
        foreach ($rows as $row) {
            fputcsv($out, array_intersect_key($row, array_flip($columns)));
        }
        fclose($out);
        Yii::$app->end();

        return Yii::$app->response;
    }
}
