<?php

declare(strict_types=1);

namespace backend\controllers;

use common\enums\DeliveryStatus;
use common\enums\OrderStatus;
use common\enums\PaymentStatus;
use common\models\Delivery;
use common\models\Order;
use common\models\Payment;
use Yii;
use yii\db\Query;
use yii\web\Response;

class ReportController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['allow' => true, 'roles' => ['reports.view']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Reports';
        $this->params['breadcrumbs'][] = 'Reports';

        [$from, $to] = $this->resolveRange();
        $data = $this->buildSummary($from, $to);

        return $this->render('index', [
            'data' => $data,
            'dateFrom' => Yii::$app->request->get('date_from', $from->format('Y-m-d')),
            'dateTo' => Yii::$app->request->get('date_to', $to->format('Y-m-d')),
        ]);
    }

    public function actionExport(string $type = 'orders'): Response
    {
        if (!in_array($type, ['orders', 'deliveries', 'payments'], true)) {
            $type = 'orders';
        }

        [$from, $to] = $this->resolveRange();
        $utcFrom = $this->utc($from, '00:00:00');
        $utcTo = $this->utc($to, '23:59:59');

        $rows = [];
        if ($type === 'orders') {
            $rows[] = ['Order number', 'Tracking number', 'Customer', 'Status', 'Delivery fee', 'Total', 'Created (UTC)'];
            foreach ($this->orderQuery($utcFrom, $utcTo)->each() as $order) {
                $rows[] = [
                    $order['order_number'],
                    $order['tracking_number'],
                    $order['customer_name'],
                    $order['status'],
                    number_format((float) $order['delivery_fee'], 2, '.', ''),
                    number_format((float) $order['total_amount'], 2, '.', ''),
                    $order['created_at'],
                ];
            }
        } elseif ($type === 'deliveries') {
            $rows[] = ['Delivery number', 'Order', 'Customer', 'Status', 'Scheduled', 'Delivered', 'Created (UTC)'];
            foreach ($this->deliveryQuery($utcFrom, $utcTo)->each() as $delivery) {
                $rows[] = [
                    $delivery['delivery_number'],
                    $delivery['order_number'],
                    $delivery['customer_name'],
                    $delivery['status'],
                    $delivery['scheduled_at'] ?? '',
                    $delivery['delivered_at'] ?? '',
                    $delivery['created_at'],
                ];
            }
        } else {
            $rows[] = ['Payment ID', 'Order', 'Customer', 'Amount', 'Method', 'Status', 'Paid at', 'Created (UTC)'];
            foreach ($this->paymentQuery($utcFrom, $utcTo)->each() as $payment) {
                $rows[] = [
                    $payment['id'],
                    $payment['order_number'],
                    $payment['customer_name'],
                    number_format((float) $payment['amount'], 2, '.', ''),
                    $payment['payment_method'],
                    $payment['payment_status'],
                    $payment['paid_at'] ?? '',
                    $payment['created_at'],
                ];
            }
        }

        $filename = sprintf('%s-report-%s-to-%s.csv', $type, $from->format('Ymd'), $to->format('Ymd'));

        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return Yii::$app->response->sendContentAsFile($csv, $filename, ['mimeType' => 'text/csv']);
    }

    /**
     * @return array{from: \DateTimeImmutable, to: \DateTimeImmutable}
     */
    private function resolveRange(): array
    {
        $tz = new \DateTimeZone(Yii::$app->params['displayTimeZone']);
        $request = Yii::$app->request;

        $toStr = $request->get('date_to');
        $fromStr = $request->get('date_from');

        try {
            $to = $toStr ? new \DateTimeImmutable($toStr, $tz) : new \DateTimeImmutable('today', $tz);
        } catch (\Throwable) {
            $to = new \DateTimeImmutable('today', $tz);
        }
        try {
            $from = $fromStr ? new \DateTimeImmutable($fromStr, $tz) : $to->modify('-29 days');
        } catch (\Throwable) {
            $from = $to->modify('-29 days');
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function utc(\DateTimeImmutable $date, string $time): string
    {
        return $date->setTime((int) substr($time, 0, 2), (int) substr($time, 3, 2), (int) substr($time, 6, 2))
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $utcFrom = $this->utc($from, '00:00:00');
        $utcTo = $this->utc($to, '23:59:59');

        $orderStatusCounts = $this->orderQuery($utcFrom, $utcTo)
            ->select(['status' => 'o.status', 'total' => 'COUNT(*)'])
            ->groupBy('o.status')
            ->indexBy('status')
            ->column();
        $orderStatusCounts = array_map('intval', $orderStatusCounts);

        $orderTotals = $this->orderQuery($utcFrom, $utcTo)
            ->select(['count' => 'COUNT(*)', 'sum' => 'COALESCE(SUM(total_amount), 0)'])
            ->one();
        $orderCount = (int) ($orderTotals['count'] ?? 0);
        $orderSum = (float) ($orderTotals['sum'] ?? 0);

        $deliveryStatusCounts = $this->deliveryQuery($utcFrom, $utcTo)
            ->select(['status' => 'd.status', 'total' => 'COUNT(*)'])
            ->groupBy('d.status')
            ->indexBy('status')
            ->column();
        $deliveryStatusCounts = array_map('intval', $deliveryStatusCounts);

        $paymentTotals = $this->paymentQuery($utcFrom, $utcTo)
            ->select([
                'paid' => "COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0)",
                'pending' => "COALESCE(SUM(CASE WHEN payment_status = 'pending' THEN amount ELSE 0 END), 0)",
                'refunded' => "COALESCE(SUM(CASE WHEN payment_status = 'refunded' THEN amount ELSE 0 END), 0)",
                'count' => 'COUNT(*)',
            ])
            ->one();

        $daily = $this->orderQuery($utcFrom, $utcTo)
            ->select(['day' => 'DATE(o.created_at)', 'total' => 'COUNT(*)', 'revenue' => 'COALESCE(SUM(o.total_amount), 0)'])
            ->groupBy('DATE(o.created_at)')
            ->orderBy(['DATE(o.created_at)' => SORT_ASC])
            ->all();

        return [
            'orderCount' => $orderCount,
            'orderSum' => $orderSum,
            'orderAvg' => $orderCount > 0 ? $orderSum / $orderCount : 0.0,
            'orderStatusCounts' => $orderStatusCounts,
            'deliveryStatusCounts' => $deliveryStatusCounts,
            'deliveryCount' => array_sum($deliveryStatusCounts),
            'paid' => (float) ($paymentTotals['paid'] ?? 0),
            'pending' => (float) ($paymentTotals['pending'] ?? 0),
            'refunded' => (float) ($paymentTotals['refunded'] ?? 0),
            'paymentCount' => (int) ($paymentTotals['count'] ?? 0),
            'daily' => $daily,
            'utcFrom' => $utcFrom,
            'utcTo' => $utcTo,
        ];
    }

    private function orderQuery(string $utcFrom, string $utcTo): Query
    {
        return (new Query())
            ->from(['o' => '{{%orders}}'])
            ->leftJoin(['c' => '{{%customers}}'], 'c.id = o.customer_id')
            ->andWhere(['>=', 'o.created_at', $utcFrom])
            ->andWhere(['<=', 'o.created_at', $utcTo])
            ->select(['o.*', 'customer_name' => 'c.customer_name']);
    }

    private function deliveryQuery(string $utcFrom, string $utcTo): Query
    {
        return (new Query())
            ->from(['d' => '{{%deliveries}}'])
            ->leftJoin(['o' => '{{%orders}}'], 'o.id = d.order_id')
            ->leftJoin(['c' => '{{%customers}}'], 'c.id = o.customer_id')
            ->andWhere(['>=', 'd.created_at', $utcFrom])
            ->andWhere(['<=', 'd.created_at', $utcTo])
            ->select(['d.*', 'order_number' => 'o.order_number', 'customer_name' => 'c.customer_name']);
    }

    private function paymentQuery(string $utcFrom, string $utcTo): Query
    {
        return (new Query())
            ->from(['p' => '{{%payments}}'])
            ->leftJoin(['o' => '{{%orders}}'], 'o.id = p.order_id')
            ->leftJoin(['c' => '{{%customers}}'], 'c.id = o.customer_id')
            ->andWhere(['>=', 'p.created_at', $utcFrom])
            ->andWhere(['<=', 'p.created_at', $utcTo])
            ->select(['p.*', 'order_number' => 'o.order_number', 'customer_name' => 'c.customer_name']);
    }
}
