<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\models\Payment;
use common\models\Vehicle;
use common\services\DeliveryService;
use Yii;
use yii\base\InvalidCallException;
use yii\base\NotSupportedException;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Admin dispatch center (Step 4).
 *
 * Three-panel operations view: pending delivery queue, live driver list
 * with map placeholder, and the selected delivery with its assignment
 * form. All mutations go through [[DeliveryService]] so the web tier and
 * the API tier enforce the same state machine.
 */
class DispatchController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['dispatchDeliveries'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'assign' => ['post'],
                    'assign-multiple' => ['post'],
                    'confirm' => ['post'],
                    'ready' => ['post'],
                    'cancel' => ['post'],
                    'return' => ['post'],
                ],
            ],
        ];
    }

    /**
     * The dispatch floor: queue + drivers + selected delivery.
     *
     * Optimized: batch-fetches order/customer/address/payment/items data in
     * a handful of queries instead of one query bundle per queue row (N+1).
     */
    public function actionIndex()
    {
        // --- Queue: single joined query replaces the per-row fetch loop ---
        $queue = Delivery::find()
            ->alias('d')
            ->select([
                'd.id', 'd.order_id', 'd.delivery_code', 'd.status', 'd.fee', 'd.currency',
                'd.scheduled_at', 'd.created_at',
                'o.order_number', 'o.tracking_number',
                'c.name AS customer_name', 'c.phone AS customer_phone',
                'da.driver_id', 'dr.driver_code', 'dr.availability',
            ])
            ->leftJoin('orders o', 'o.id = d.order_id')
            ->leftJoin('customers c', 'c.id = o.customer_id')
            ->leftJoin('delivery_assignments da', "da.delivery_id = d.id AND da.status = " . DeliveryAssignment::STATUS_ACTIVE)
            ->leftJoin('drivers dr', 'dr.id = da.driver_id')
            ->andWhere(['in', 'd.status', Delivery::ACTIVE_STATUSES])
            ->orderBy(['d.status' => SORT_ASC, 'd.id' => SORT_ASC])
            ->asArray()
            ->all();

        // Batch fetch pickup/dropoff addresses per order_id (2 queries instead of 2 per row).
        $orderIds = array_unique(array_filter(array_map(fn ($r) => (int) ($r['order_id'] ?? null), $queue)));
        $addressesByOrder = [];
        if ($orderIds !== []) {
            $pickupAddrs = OrderAddress::find()
                ->select('order_id, address_text, district, province, latitude, longitude')
                ->where(['address_type' => OrderAddress::TYPE_PICKUP])
                ->andWhere(['in', 'order_id', $orderIds])
                ->asArray()
                ->all();
            $dropoffAddrs = OrderAddress::find()
                ->select('order_id, address_text, district, province, latitude, longitude')
                ->where(['address_type' => OrderAddress::TYPE_DELIVERY])
                ->andWhere(['in', 'order_id', $orderIds])
                ->asArray()
                ->all();
            foreach ($pickupAddrs as $a) {
                $addressesByOrder[(int) $a['order_id']]['pickup'] = $a;
            }
            foreach ($dropoffAddrs as $a) {
                $addressesByOrder[(int) $a['order_id']]['dropoff'] = $a;
            }
        }

        // Batch fetch payment method per delivery_id (1 query instead of 1 per row).
        $deliveryIds = array_unique(array_filter(array_map(fn ($r) => (int) $r['id'], $queue)));
        $paymentsByDelivery = [];
        if ($deliveryIds !== []) {
            $payments = Payment::find()
                ->select('delivery_id, payment_method')
                ->where(['in', 'delivery_id', $deliveryIds])
                ->asArray()
                ->all();
            foreach ($payments as $p) {
                $paymentsByDelivery[(int) $p['delivery_id']] = $p['payment_method'];
            }
        }

        // Batch fetch order items per order_id (1 query instead of 1 per row).
        $itemsByOrder = [];
        if ($orderIds !== []) {
            $items = OrderItem::find()
                ->select('order_id, product_name, quantity, line_total')
                ->where(['in', 'order_id', $orderIds])
                ->orderBy(['position' => SORT_ASC])
                ->asArray()
                ->all();
            foreach ($items as $it) {
                $itemsByOrder[(int) $it['order_id']][] = $it;
            }
        }

        foreach ($queue as &$row) {
            $row['status_label'] = Delivery::STATUS_MAP[$row['status']] ?? '?';
            $orderId = (int) ($row['order_id'] ?? 0);

            // Addresses from the batch cache.
            $addrs = $addressesByOrder[$orderId] ?? [];
            $pickup = $addrs['pickup'] ?? null;
            $dropoff = $addrs['dropoff'] ?? null;
            $row['pickup_address'] = $pickup !== null ? ($pickup['address_text'] . ', ' . $pickup['district'] . ', ' . $pickup['province']) : '—';
            $row['dropoff_address'] = $dropoff !== null ? ($dropoff['address_text'] . ', ' . $dropoff['district'] . ', ' . $dropoff['province']) : '—';

            $row['order'] = $row;

            // Payment method from the batch cache.
            $row['payment_method'] = $paymentsByDelivery[(int) $row['id']] ?? null;

            // Items from the batch cache.
            $items = $itemsByOrder[$orderId] ?? [];
            $row['item_count'] = count($items);
            $row['total_weight_kg'] = null; // order_items has no weight column; sum line_total as a proxy is avoided.
            $row['items'] = array_map(fn ($it) => [
                'product_name' => $it['product_name'],
                'quantity' => (float) $it['quantity'],
                'line_total' => (float) $it['line_total'],
            ], $items);

            // Map coords (from pickup address) for the mini-map pins.
            $row['x'] = 180;
            $row['y'] = 110;
            if ($pickup !== null && $pickup['latitude'] !== null && $pickup['longitude'] !== null) {
                $row['x'] = 100 + (float) $pickup['longitude'] * 0.8;
                $row['y'] = 100 + (float) $pickup['latitude'] * 0.8;
            }
        }
        unset($row);

        $drivers = Driver::find()
            ->alias('dr')
            ->andWhere(['dr.status' => Driver::STATUS_ACTIVE])
            ->leftJoin('user_profiles up', 'up.user_id = dr.user_id')
            ->leftJoin(
                'delivery_assignments da',
                'da.driver_id = dr.id AND da.status = ' . DeliveryAssignment::STATUS_ACTIVE
            )
            ->select([
                'driver_id' => 'dr.id',
                'driver_code' => 'dr.driver_code',
                'license_number' => 'dr.license_number',
                'vehicle_type' => 'dr.vehicle_type',
                'max_active_deliveries' => 'dr.max_active_deliveries',
                'availability' => 'dr.availability',
                'full_name' => 'up.full_name',
                'active_delivery_id' => 'da.delivery_id',
                'delivery_code' => 'dv.delivery_code',
            ])
            ->leftJoin('deliveries dv', 'dv.id = da.delivery_id');

        // Filter drivers by vehicle type when requested (moto / tuktuk / van).
        $vehicleType = Yii::$app->request->get('vehicle_type');
        if ($vehicleType !== null && $vehicleType !== '' && in_array($vehicleType, [Driver::VEHICLE_TYPE_MOTO, Driver::VEHICLE_TYPE_TUKTUK, Driver::VEHICLE_TYPE_VAN], true)) {
            $drivers->andWhere(['dr.vehicle_type' => $vehicleType]);
        }

        $drivers = $drivers->orderBy(['dr.id' => SORT_ASC])
            ->asArray()
            ->all();

        $selected = null;
        $selectedId = (int) Yii::$app->request->get('id', 0);
        if ($selectedId > 0) {
            $selected = $this->findModel($selectedId);
        }

        $vehicles = Vehicle::find()
            ->where(['status' => Vehicle::STATUS_ACTIVE])
            ->orderBy(['vehicle_code' => SORT_ASC])
            ->all();

        // Attach active load / capacity to each driver row for the fleet panel.
        foreach ($drivers as &$d) {
            $driverModel = Driver::findOne((int) $d['driver_id']);
            $d['active_load'] = $driverModel !== null ? (int) $driverModel->getActiveDeliveryCount() : 0;
            $d['capacity'] = $driverModel !== null ? (int) $driverModel->getEffectiveCapacity() : 0;
        }
        unset($d);

        return $this->render('index', [
            'queue' => $queue,
            'drivers' => $drivers,
            'selected' => $selected,
            'vehicles' => $vehicles,
            'vehicleTypes' => Driver::getVehicleTypeOptions(),
        ]);
    }

    /**
     * Assign (or reassign) a driver + optional vehicle to a delivery.
     */
    public function actionAssign()
    {
        $post = Yii::$app->request->post('dispatch', []);
        $deliveryId = (int) ($post['delivery_id'] ?? 0);
        $driverId = (int) ($post['driver_id'] ?? 0);
        $vehicleId = ($post['vehicle_id'] ?? '') !== '' && ($post['vehicle_id'] ?? null) !== null ? (int) $post['vehicle_id'] : null;

        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->assignDriver($deliveryId, $driverId, $vehicleId, (int) Yii::$app->user->id);
            $ok = true;
            $msg = 'Delivery assigned.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index', 'id' => $deliveryId]);
    }

    /**
     * Batch-assign multiple deliveries to a single driver.
     * POST body: dispatch[delivery_ids][] = [...], dispatch[driver_id] = N, dispatch[note] = ...
     */
    public function actionAssignMultiple()
    {
        $post = Yii::$app->request->post('dispatch', []);
        $deliveryIds = [];
        foreach ((array) ($post['delivery_ids'] ?? []) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $deliveryIds[] = $id;
            }
        }
        $driverId = (int) ($post['driver_id'] ?? 0);
        $note = (string) ($post['note'] ?? '');

        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->assignMultipleDeliveries($deliveryIds, $driverId, (int) Yii::$app->user->id, $note !== '' ? $note : null);
            $ok = true;
            $msg = count($deliveryIds) . ' delivery/count assigned.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index']);
    }

    /**
     * pending -> confirmed.
     */
    public function actionConfirm(int $id)
    {
        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->confirmDelivery($id, (int) Yii::$app->user->id, 'Confirmed by dispatcher');
            $ok = true;
            $msg = 'Delivery confirmed.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index', 'id' => $id]);
    }

    /**
     * confirmed -> ready_for_dispatch.
     */
    public function actionReady(int $id)
    {
        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->markReadyForDispatch($id, (int) Yii::$app->user->id, 'Ready for dispatch');
            $ok = true;
            $msg = 'Delivery marked ready for dispatch.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index', 'id' => $id]);
    }

    /**
     * Cancel an active delivery.
     */
    public function actionCancel(int $id)
    {
        $note = Yii::$app->request->post('note');
        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->cancelDelivery($id, (int) Yii::$app->user->id, $note ?: 'Cancelled by dispatcher');
            $ok = true;
            $msg = 'Delivery cancelled.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index']);
    }

    /**
     * failed / arrived -> returned (return-to-sender record).
     */
    public function actionReturn(int $id)
    {
        $post = Yii::$app->request->post('return', []);
        $reason = (int) ($post['reason'] ?? 10);
        $ok = false;
        try {
            Yii::createObject(DeliveryService::class)->markReturned(
                $id,
                (int) Yii::$app->user->id,
                $reason,
                $post['reason_note'] ?? null,
                $post['returned_to'] ?? null
            );
            $ok = true;
            $msg = 'Delivery returned to sender.';
        } catch (InvalidCallException | NotSupportedException $e) {
            $msg = $e->getMessage();
        }

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['ok' => $ok, 'message' => $msg];
        }

        Yii::$app->session->setFlash($ok ? 'success' : 'error', $msg);

        return $this->redirect(['index']);
    }

    /**
     * Find a delivery or 404.
     */
    protected function findModel(int $id): ?Delivery
    {
        $model = Delivery::find()->where(['id' => $id])->one();
        if ($model === null) {
            throw new NotFoundHttpException('The requested delivery does not exist.');
        }

        return $model;
    }

    /**
     * Run a DeliveryService call with flash + redirect error handling.
     */
    private function runService(callable $fn, int $deliveryId, string $successFlash): void
    {
        try {
            $fn(\Yii::createObject(DeliveryService::class));
            Yii::$app->session->setFlash('success', $successFlash);
        } catch (InvalidCallException | NotSupportedException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }
    }
}
