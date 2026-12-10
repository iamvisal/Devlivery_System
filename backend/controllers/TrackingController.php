<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\DriverLocation;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

/**
 * Dispatcher live map (Step 5).
 *
 * `index` renders the Leaflet + OpenStreetMap tracking board:
 *   - every active driver with its last known position (online = a fix
 *     arrived within the configured window),
 *   - active deliveries with their driver,
 *   - recent GPS trails for drivers who are on a delivery,
 *   - a WebSocket link (websocket/server) that moves markers in real
 *     time and updates the delivery list as statuses change.
 */
class TrackingController extends Controller
{
    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $onlineWindow = (int) (Yii::$app->params['tracking']['onlineWindowSeconds'] ?? 120);
        $now = time();

        $drivers = Driver::find()->where(['status' => Driver::STATUS_ACTIVE])->all();
        $driverIds = array_map(static fn ($d) => (int) $d->id, $drivers);

        // Latest fix per driver (received_at is the authoritative clock).
        $latestByDriver = [];
        if ($driverIds !== []) {
            foreach (
                DriverLocation::find()
                    ->where(['driver_id' => $driverIds])
                    ->orderBy(['received_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->all() as $loc
            ) {
                if (!isset($latestByDriver[$loc->driver_id])) {
                    $latestByDriver[$loc->driver_id] = $loc;
                }
            }
        }

        // Active deliveries + their current drivers.
        $activeStatuses = [
            Delivery::STATUS_ASSIGNED,
            Delivery::STATUS_ACCEPTED,
            Delivery::STATUS_GOING_TO_PICKUP,
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ];

        $deliveries = [];
        $activeDriverIds = [];
        foreach (Delivery::find()->where(['in', 'status', $activeStatuses])->orderBy(['id' => SORT_ASC])->all() as $d) {
            $assignment = DeliveryAssignment::find()
                ->where(['delivery_id' => $d->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->one();
            $driver = $assignment !== null ? Driver::findOne($assignment->driver_id) : null;
            if ($driver !== null) {
                $activeDriverIds[] = (int) $driver->id;
            }

            $deliveries[] = [
                'id' => (int) $d->id,
                'delivery_code' => $d->delivery_code,
                'tracking_number' => $d->order?->tracking_number,
                'order_number' => $d->order?->order_number,
                'status' => (int) $d->status,
                'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
                'driver_code' => $driver !== null ? $driver->driver_code : null,
                'scheduled_at' => $d->scheduled_at !== null ? $this->utcToLocal((string) $d->scheduled_at) : null,
            ];
        }

        // GPS trails (oldest -> newest, last 30 fixes) for on-delivery drivers.
        $trails = [];
        $activeDriverIds = array_values(array_unique($activeDriverIds));
        if ($activeDriverIds !== []) {
            $grouped = [];
            foreach (
                DriverLocation::find()
                    ->where(['driver_id' => $activeDriverIds])
                    ->orderBy(['received_at' => SORT_ASC, 'id' => SORT_ASC])
                    ->all() as $loc
            ) {
                $grouped[$loc->driver_id][] = $loc;
            }
            foreach ($grouped as $driverId => $rows) {
                $trails[(int) $driverId] = array_map(
                    static fn ($l) => [(float) $l->latitude, (float) $l->longitude],
                    array_slice($rows, -30)
                );
            }
        }

        $driverRows = [];
        foreach ($drivers as $d) {
            $driverId = (int) $d->id;
            $loc = $latestByDriver[$driverId] ?? null;
            $lastEpoch = $loc !== null ? $this->utcToEpoch((string) $loc->received_at) : null;
            $driverRows[] = [
                'id' => $driverId,
                'driver_code' => $d->driver_code,
                'availability' => Driver::AVAILABILITY_MAP[(int) $d->availability] ?? '?',
                'last_latitude' => $loc !== null ? (float) $loc->latitude : null,
                'last_longitude' => $loc !== null ? (float) $loc->longitude : null,
                'last_seen_at' => $loc !== null ? $this->utcToLocal((string) $loc->received_at) : null,
                'online' => $lastEpoch !== null && ($now - $lastEpoch) <= $onlineWindow,
            ];
        }

        return $this->render('index', [
            'drivers' => $driverRows,
            'deliveries' => $deliveries,
            'trails' => $trails,
            'wsUrl' => (string) (Yii::$app->params['tracking']['wsClientUrl'] ?? ''),
            'onlineWindow' => $onlineWindow,
        ]);
    }

    // ------------------------------------------------------------------

    /** Epoch seconds of a UTC 'Y-m-d H:i:s' string (the DB stores UTC). */
    private function utcToEpoch(string $utc): int
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));
        return $dt === null ? 0 : $dt->getTimestamp();
    }

    /** UTC string -> the app display timezone, 'M j, H:i'. */
    private function utcToLocal(string $utc): string
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));
        return $dt === null ? '' : $dt->setTimezone(new \DateTimeZone(Yii::$app->timeZone))->format('M j, H:i');
    }
}
