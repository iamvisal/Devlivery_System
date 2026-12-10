<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\services\DeliveryService;
use Yii;
use yii\rest\Controller;
use yii\web\Response;

/**
 * API v1 dispatch center (same [[DeliveryService]] state machine the
 * admin tier drives).
 *
 *   GET  /api/v1/dispatch/queue?status=
 *   POST /api/v1/dispatch/assign   {delivery_id, driver_id, vehicle_id?}
 *   POST /api/v1/dispatch/confirm  {delivery_id}
 *   POST /api/v1/dispatch/ready    {delivery_id}
 *   POST /api/v1/dispatch/cancel   {delivery_id, note?}
 *   GET  /api/v1/dispatch/drivers
 */
class DispatchController extends Controller
{
    use BearerTokenAuth;

    /**
     * Active delivery queue, optionally filtered by status.
     */
    public function actionQueue(): Response
    {
        $this->requireAuth();

        $status = Yii::$app->request->get('status');
        $statuses = $status !== null && $status !== ''
            ? [(int) $status]
            : Delivery::ACTIVE_STATUSES;

        $rows = [];
        foreach (Delivery::find()->where(['in', 'status', $statuses])->orderBy(['status' => SORT_ASC, 'id' => SORT_ASC])->all() as $d) {
            $rows[] = $this->summarizeDelivery($d);
        }

        return $this->asArray(['data' => $rows]);
    }

    /**
     * Assign or reassign a driver (previous assignment row is closed as
     * REASSIGNED, never overwritten).
     */
    public function actionAssign(): Response
    {
        $user = $this->requireAuth();
        $body = Yii::$app->request->post();

        $deliveryId = (int) ($body['delivery_id'] ?? 0);
        $driverId = (int) ($body['driver_id'] ?? 0);
        $vehicleRaw = $body['vehicle_id'] ?? null;
        $vehicleId = ($vehicleRaw !== null && $vehicleRaw !== '') ? (int) $vehicleRaw : null;

        if ($deliveryId <= 0 || $driverId <= 0) {
            throw new \yii\web\BadRequestHttpException('"delivery_id" and "driver_id" are required.');
        }

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->assignDriver($deliveryId, $driverId, $vehicleId, (int) $user->id));

        return $this->asArray(['data' => $this->summarizeDelivery(Delivery::findOne($deliveryId))]);
    }

    /**
     * pending -> confirmed.
     */
    public function actionConfirm(): Response
    {
        $user = $this->requireAuth();
        $deliveryId = (int) (Yii::$app->request->post()['delivery_id'] ?? 0);
        if ($deliveryId <= 0) {
            throw new \yii\web\BadRequestHttpException('"delivery_id" is required.');
        }

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->confirmDelivery($deliveryId, (int) $user->id, 'Confirmed via API'));

        return $this->asArray(['data' => $this->summarizeDelivery(Delivery::findOne($deliveryId))]);
    }

    /**
     * confirmed -> ready_for_dispatch.
     */
    public function actionReady(): Response
    {
        $user = $this->requireAuth();
        $deliveryId = (int) (Yii::$app->request->post()['delivery_id'] ?? 0);
        if ($deliveryId <= 0) {
            throw new \yii\web\BadRequestHttpException('"delivery_id" is required.');
        }

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->markReadyForDispatch($deliveryId, (int) $user->id, 'Ready via API'));

        return $this->asArray(['data' => $this->summarizeDelivery(Delivery::findOne($deliveryId))]);
    }

    /**
     * Cancel an active delivery.
     */
    public function actionCancel(): Response
    {
        $user = $this->requireAuth();
        $body = Yii::$app->request->post();
        $deliveryId = (int) ($body['delivery_id'] ?? 0);
        if ($deliveryId <= 0) {
            throw new \yii\web\BadRequestHttpException('"delivery_id" is required.');
        }

        $this->callService(fn () => Yii::createObject(DeliveryService::class)->cancelDelivery($deliveryId, (int) $user->id, $body['note'] ?: null));

        return $this->asArray(['data' => $this->summarizeDelivery(Delivery::findOne($deliveryId))]);
    }

    /**
     * Active drivers with availability + current delivery.
     */
    public function actionDrivers(): Response
    {
        $this->requireAuth();

        $rows = [];
        foreach (Driver::find()->where(['status' => Driver::STATUS_ACTIVE])->all() as $driver) {
            $active = DeliveryAssignment::find()
                ->where(['driver_id' => $driver->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->one();

            $rows[] = [
                'id' => (int) $driver->id,
                'driver_code' => $driver->driver_code,
                'full_name' => $driver->profile?->full_name,
                'phone' => $driver->profile?->phone,
                'availability' => Driver::AVAILABILITY_MAP[(int) $driver->availability] ?? '?',
                'current_delivery_id' => $active !== null ? (int) $active->delivery_id : null,
            ];
        }

        return $this->asArray(['data' => $rows]);
    }

    private function summarizeDelivery(?Delivery $d): ?array
    {
        if ($d === null) {
            return null;
        }

        $active = DeliveryAssignment::find()
            ->where(['delivery_id' => $d->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();

        return [
            'id' => (int) $d->id,
            'delivery_code' => $d->delivery_code,
            'status' => (int) $d->status,
            'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
            'order_id' => (int) $d->order_id,
            'order_number' => $d->order?->order_number,
            'customer' => $d->order?->customer?->name,
            'fee' => (float) $d->fee,
            'currency' => $d->currency,
            'scheduled_at' => $d->scheduled_at,
            'delivered_at' => $d->delivered_at,
            'assigned_driver' => $active !== null ? (int) $active->driver_id : null,
        ];
    }
}
