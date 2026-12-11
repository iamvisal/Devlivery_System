<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\Payment;
use common\models\OrderAddress;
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
     */
    public function actionIndex()
    {
        $queue = Delivery::find()
            ->alias('d')
            ->andWhere(['in', 'd.status', Delivery::ACTIVE_STATUSES])
            ->orderBy(['d.status' => SORT_ASC, 'd.id' => SORT_ASC])
            ->asArray()
            ->all();

        // Attach the order/customer/fee + active driver + payment method to each queue row.
        foreach ($queue as &$row) {
            $row['status_label'] = Delivery::STATUS_MAP[$row['status']] ?? '?';
            $delivery = Delivery::find()->select(
                'd.id, d.order_id, d.delivery_code, d.status, d.fee, d.currency, d.scheduled_at, '
                . 'o.order_number, o.tracking_number, c.name AS customer_name, c.phone AS customer_phone, '
                . 'da.driver_id, dr.driver_code, dr.availability'
            )
                ->from('deliveries d')
                ->leftJoin('orders o', 'o.id = d.order_id')
                ->leftJoin('customers c', 'c.id = o.customer_id')
                ->leftJoin('delivery_assignments da', "da.delivery_id = d.id AND da.status = " . DeliveryAssignment::STATUS_ACTIVE)
                ->leftJoin('drivers dr', 'dr.id = da.driver_id')
                ->where(['d.id' => $row['id']])
                ->asArray()
                ->one();

            // Pickup / dropoff addresses for route display.
            $pickupAddr = \common\models\OrderAddress::find()
                ->where(['order_id' => $delivery['order_id'] ?? null, 'address_type' => \common\models\OrderAddress::TYPE_PICKUP])
                ->one();
            $dropoffAddr = \common\models\OrderAddress::find()
                ->where(['order_id' => $delivery['order_id'] ?? null, 'address_type' => \common\models\OrderAddress::TYPE_DELIVERY])
                ->one();

            $row['pickup_address'] = $pickupAddr !== null ? ($pickupAddr->address_text . ', ' . $pickupAddr->district . ', ' . $pickupAddr->province) : '—';
            $row['dropoff_address'] = $dropoffAddr !== null ? ($dropoffAddr->address_text . ', ' . $dropoffAddr->district . ', ' . $dropoffAddr->province) : '—';

            $row['order'] = $delivery;

            // Payment method for the badge (from the order's payment record).
            $row['payment_method'] = null;
            if (!empty($delivery['id'])) {
                $payment = \common\models\Payment::find()->where(['delivery_id' => $delivery['id']])->one();
                $row['payment_method'] = $payment !== null ? $payment->payment_method : null;
            }

            // Map coords (from pickup/dropoff addresses) for the mini-map pins.
            $row['x'] = 180; $row['y'] = 110;
            $pickupAddr = \common\models\OrderAddress::find()
                ->where(['order_id' => $delivery['order_id'], 'address_type' => \common\models\OrderAddress::TYPE_PICKUP])
                ->one();
            if ($pickupAddr !== null && $pickupAddr->latitude !== null && $pickupAddr->longitude !== null) {
                $row['x'] = 100 + (float) $pickupAddr->longitude * 0.8;
                $row['y'] = 100 + (float) $pickupAddr->latitude * 0.8;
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
                'availability' => 'dr.availability',
                'full_name' => 'up.full_name',
                'active_delivery_id' => 'da.delivery_id',
                'delivery_code' => 'dv.delivery_code',
            ])
            ->leftJoin('deliveries dv', 'dv.id = da.delivery_id')
            ->orderBy(['dr.id' => SORT_ASC])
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

        return $this->render('index', [
            'queue' => $queue,
            'drivers' => $drivers,
            'selected' => $selected,
            'vehicles' => $vehicles,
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
