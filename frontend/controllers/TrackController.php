<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\Order;
use common\models\OrderItem;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 * Public customer tracking (Step 5).
 *
 * Unauthenticated customers enter a tracking number (order
 * `tracking_number` or the `delivery_code`) and see the status timeline,
 * key timestamps and — while the delivery is in transit — a live driver
 * pin fed by the WebSocket server.
 *
 * Privacy: phone numbers, addresses and internal notes are NEVER part of
 * this view. Lookups are rate limited per client IP (FileCache).
 */
class TrackController extends Controller
{
    /** Lookups per window per IP. */
    private const RATE_LIMIT_MAX = 20;
    /** Window length in seconds. */
    private const RATE_LIMIT_WINDOW = 300;

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get', 'post'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $rateLimited = !$this->hitRateLimit();

        $term = strtoupper(trim((string) (
            Yii::$app->request->get('t') ?? Yii::$app->request->post('tracking_number') ?? ''
        )));

        $order = null;
        $delivery = null;
        $notFound = false;

        if (!$rateLimited && $term !== '') {
            $order = Order::find()->where(['tracking_number' => $term])->one();
            if ($order === null) {
                // Accept the delivery code as an alternate public identifier.
                $delivery = Delivery::find()->where(['delivery_code' => $term])->one();
                if ($delivery !== null) {
                    $order = $delivery->order;
                }
            }
            if ($order !== null) {
                $delivery = $order->delivery;
            }
            if ($delivery === null) {
                $notFound = true;
            }
        }

        $live = $delivery !== null ? $this->buildLiveState($delivery) : null;

        if ($rateLimited) {
            Yii::$app->response->statusCode = 429;
        }

        return $this->render('index', [
            'term' => $term,
            'rateLimited' => $rateLimited,
            'notFound' => $notFound,
            'order' => $order,
            'delivery' => $delivery,
            'timeline' => $delivery !== null ? $this->buildTimeline($delivery) : [],
            'items' => $order !== null ? OrderItem::find()->where(['order_id' => $order->id])->all() : [],
            'live' => $live,
            'wsUrl' => (string) (Yii::$app->params['tracking']['wsClientUrl'] ?? ''),
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * Per-IP lookup limiter on top of the app FileCache.
     * Returns false when the client should be held back.
     */
    private function hitRateLimit(): bool
    {
        $ip = (string) Yii::$app->request->getUserIP();
        $key = 'track.rl.' . md5($ip);
        $cache = Yii::$app->cache;

        $entry = $cache->get($key);
        if (!is_array($entry)) {
            $entry = ['n' => 0, 't' => time()];
        }
        if (time() - (int) $entry['t'] > self::RATE_LIMIT_WINDOW) {
            $entry = ['n' => 0, 't' => time()];
        }

        if ((int) $entry['n'] >= self::RATE_LIMIT_MAX) {
            $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);
            return false;
        }

        $entry['n'] = (int) $entry['n'] + 1;
        $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);

        return true;
    }

    /**
     * The public-safe timeline: status labels + timestamps only
     * (internal notes from the history rows are dropped on purpose).
     *
     * @return array<int, array{label:string, at:string}>
     */
    private function buildTimeline(Delivery $delivery): array
    {
        $rows = DeliveryStatusHistory::find()
            ->where(['delivery_id' => $delivery->id])
            ->orderBy(['changed_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'label' => Delivery::STATUS_MAP[(int) $row->new_status] ?? '?',
                'at' => $row->changed_at !== null ? $this->utcToLocal((string) $row->changed_at) : '',
            ];
        }

        return $out;
    }

    /**
     * Live pin state — only while a driver is actively on the delivery
     * (assigned..arrived). Returns null otherwise (no map shown).
     */
    private function buildLiveState(Delivery $delivery): ?array
    {
        $status = (int) $delivery->status;
        if (!in_array($status, [
            Delivery::STATUS_ASSIGNED,
            Delivery::STATUS_ACCEPTED,
            Delivery::STATUS_GOING_TO_PICKUP,
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ], true)) {
            return null;
        }

        $assignment = DeliveryAssignment::find()
            ->where(['delivery_id' => $delivery->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();
        $driver = $assignment !== null ? Driver::findOne($assignment->driver_id) : null;
        if ($driver === null) {
            return null;
        }

        $location = Yii::createObject(\common\services\TrackingService::class)->latestLocation((int) $driver->id);

        return [
            'delivery_code' => $delivery->delivery_code,
            'driver_code' => $driver->driver_code,
            'latitude' => $location !== null ? (float) $location->latitude : null,
            'longitude' => $location !== null ? (float) $location->longitude : null,
            'last_seen_at' => $location !== null ? $this->utcToLocal((string) $location->received_at) : null,
        ];
    }

    /** UTC 'Y-m-d H:i:s' -> app display timezone, human readable. */
    private function utcToLocal(string $utc): string
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));
        return $dt === null ? $utc : $dt->setTimezone(new \DateTimeZone(Yii::$app->timeZone))->format('M j, Y H:i');
    }
}
