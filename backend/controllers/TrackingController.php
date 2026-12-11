<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\DriverLocation;
use common\models\DriverVehicle;
use common\models\Order;
use common\models\OrderAddress;
use common\models\Vehicle;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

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
                    ['allow' => true, 'roles' => ['viewLiveTracking']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get'],
                    'locations' => ['get'],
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

        // --- Batch load: orders, addresses, assignments, drivers, vehicles ---
        $deliveriesQ = Delivery::find()->where(['in', 'status', $activeStatuses])->orderBy(['id' => SORT_ASC])->all();
        $deliveryIds = array_map(fn ($d) => (int) $d->id, $deliveriesQ);

        // Orders (batch) for tracking numbers / order numbers.
        $orderIds = [];
        $deliveryOrderIds = [];
        foreach ($deliveriesQ as $d) {
            $oid = (int) $d->order_id;
            $deliveryOrderIds[(int) $d->id] = $oid;
            if ($oid > 0 && !in_array($oid, $orderIds, true)) {
                $orderIds[] = $oid;
            }
        }
        $ordersById = [];
        if ($orderIds !== []) {
            foreach (Order::find()->where(['id' => $orderIds])->all() as $o) {
                $ordersById[(int) $o->id] = $o;
            }
        }

        // Pickup/dropoff addresses per order_id (2 queries instead of 2 per delivery).
        $addressesByOrder = [];
        if ($orderIds !== []) {
            $pickupAddrs = OrderAddress::find()
                ->where(['address_type' => OrderAddress::TYPE_PICKUP])
                ->andWhere(['in', 'order_id', $orderIds])
                ->all();
            $dropoffAddrs = OrderAddress::find()
                ->where(['address_type' => OrderAddress::TYPE_DELIVERY])
                ->andWhere(['in', 'order_id', $orderIds])
                ->all();
            foreach ($pickupAddrs as $a) {
                $addressesByOrder[(int) $a->order_id]['pickup'] = $a;
            }
            foreach ($dropoffAddrs as $a) {
                $addressesByOrder[(int) $a->order_id]['dropoff'] = $a;
            }
        }

        // Active assignments per delivery_id (1 query instead of 1 per delivery).
        $assignmentsByDelivery = [];
        $activeDriverIds = [];
        if ($deliveryIds !== []) {
            foreach (
                DeliveryAssignment::find()
                    ->where(['in', 'delivery_id', $deliveryIds, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                    ->all() as $a
            ) {
                $assignmentsByDelivery[(int) $a->delivery_id] = $a;
                $did = (int) $a->driver_id;
                if ($did > 0 && !in_array($did, $activeDriverIds, true)) {
                    $activeDriverIds[] = $did;
                }
            }
        }

        // Drivers (batch) for those on active assignments.
        $driversById = [];
        if ($activeDriverIds !== []) {
            foreach (Driver::find()->where(['id' => $activeDriverIds])->all() as $dr) {
                $driversById[(int) $dr->id] = $dr;
            }
        }

        // Current vehicle per driver (batch).
        $vehicleCodesByDriver = [];
        if ($activeDriverIds !== []) {
            foreach (
                DriverVehicle::find()
                    ->where(['in', 'driver_id', $activeDriverIds, 'status' => DriverVehicle::STATUS_ASSIGNED])
                    ->andWhere(['is', 'returned_at', null])
                    ->all() as $dv
            ) {
                $driverId = (int) $dv->driver_id;
                if (isset($vehicleCodesByDriver[$driverId])) {
                    continue; // first assigned vehicle wins
                }
                $v = Vehicle::findOne((int) $dv->vehicle_id);
                $vehicleCodesByDriver[$driverId] = $v !== null ? $v->vehicle_code : null;
            }
        }

        $deliveries = [];
        foreach ($deliveriesQ as $d) {
            $deliveryId = (int) $d->id;
            $orderId = $deliveryOrderIds[$deliveryId] ?? 0;
            $order = $ordersById[$orderId] ?? null;
            $assignment = $assignmentsByDelivery[$deliveryId] ?? null;
            $driver = $assignment !== null ? ($driversById[(int) $assignment->driver_id] ?? null) : null;
            if ($driver !== null) {
                $activeDriverIds[] = (int) $driver->id; // ensure trails include all drivers w/ active deliveries
            }

            // Pickup / dropoff coordinates from order_addresses (for route drawing).
            $pickupLat = $pickupLng = $dropoffLat = $dropoffLng = null;
            $addrs = $addressesByOrder[$orderId] ?? [];
            $pickup = $addrs['pickup'] ?? null;
            $dropoff = $addrs['dropoff'] ?? null;
            if ($pickup !== null && $pickup->latitude !== null && $pickup->longitude !== null) {
                $pickupLat = (float) $pickup->latitude;
                $pickupLng = (float) $pickup->longitude;
            }
            if ($dropoff !== null && $dropoff->latitude !== null && $dropoff->longitude !== null) {
                $dropoffLat = (float) $dropoff->latitude;
                $dropoffLng = (float) $dropoff->longitude;
            }

            // Current vehicle (if any) for popup display.
            $vehicleCode = null;
            if ($driver !== null) {
                $vehicleCode = $vehicleCodesByDriver[(int) $driver->id] ?? null;
            }

            $deliveries[] = [
                'id' => $deliveryId,
                'delivery_code' => $d->delivery_code,
                'tracking_number' => $order !== null ? $order->tracking_number : null,
                'order_number' => $order !== null ? $order->order_number : null,
                'status' => (int) $d->status,
                'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
                'driver_code' => $driver !== null ? $driver->driver_code : null,
                'driver_id' => $driver !== null ? (int) $driver->id : null,
                'vehicle_code' => $vehicleCode,
                'pickup_lat' => $pickupLat,
                'pickup_lng' => $pickupLng,
                'dropoff_lat' => $dropoffLat,
                'dropoff_lng' => $dropoffLng,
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

    /**
     * AJAX polling fallback: latest location per active driver.
     * Returns JSON: { drivers: [{id, driver_code, latitude, longitude, received_at, online}], deliveries: [...] }
     * Used when the WebSocket server is unavailable so markers still move without a page reload.
     */
    public function actionLocations()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $onlineWindow = (int) (Yii::$app->params['tracking']['onlineWindowSeconds'] ?? 120);
        $now = time();

        $drivers = Driver::find()->where(['status' => Driver::STATUS_ACTIVE])->all();
        $driverIds = array_map(static fn ($d) => (int) $d->id, $drivers);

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

        $out = [];
        foreach ($drivers as $d) {
            $driverId = (int) $d->id;
            $loc = $latestByDriver[$driverId] ?? null;
            $lastEpoch = $loc !== null ? $this->utcToEpoch((string) $loc->received_at) : null;
            $online = $lastEpoch !== null && ($now - $lastEpoch) <= $onlineWindow;
            $out[] = [
                'id' => $driverId,
                'driver_code' => $d->driver_code,
                'latitude' => $loc !== null ? (float) $loc->latitude : null,
                'longitude' => $loc !== null ? (float) $loc->longitude : null,
                'received_at' => $loc !== null ? (string) $loc->received_at : null,
                'online' => $online,
            ];
        }

        return ['drivers' => $out];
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
