<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryAttempt;
use common\models\DeliveryProof;
use common\models\DeliveryReturn;
use common\models\DeliveryStatusHistory;
use common\models\Order;
use common\models\OrderAddress;
use common\services\DeliveryService;
use Yii;
use yii\rest\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * API v1 delivery read + return-to-sender endpoints.
 *
 *   GET  /api/v1/delivery?status=&driver_id=
 *   GET  /api/v1/delivery/{id}
 *   GET  /api/v1/delivery/{id}/history
 *   POST /api/v1/delivery/{id}/return   {reason, reason_note?, returned_to?}
 */
class DeliveryController extends Controller
{
    use BearerTokenAuth;

    /**
     * List deliveries, filterable by status and/or driver.
     */
    public function actionIndex(): Response
    {
        $this->requireAuth();

        $query = Delivery::find();
        $status = Yii::$app->request->get('status');
        if ($status !== null && $status !== '') {
            $query->andWhere(['status' => (int) $status]);
        }
        $driverId = Yii::$app->request->get('driver_id');
        if ($driverId !== null && $driverId !== '') {
            $deliveryIds = DeliveryAssignment::find()
                ->select('delivery_id')
                ->where(['driver_id' => (int) $driverId, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->column();
            $query->andWhere(['in', 'id', $deliveryIds === [] ? [0] : $deliveryIds]);
        }

        $rows = [];
        foreach ($query->orderBy(['id' => SORT_DESC])->limit(100)->all() as $d) {
            $rows[] = $this->summarize($d);
        }

        return $this->asArray(['data' => $rows]);
    }

    /**
     * Full delivery detail: order, addresses, assignment, proofs,
     * attempts, recent history.
     */
    public function actionView(int $id): Response
    {
        $this->requireAuth();
        $delivery = $this->findDelivery($id);

        $active = DeliveryAssignment::find()
            ->where(['delivery_id' => $id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();

        return $this->asArray([
            'data' => $this->detail($delivery, $active),
        ]);
    }

    /**
     * The full status history.
     */
    public function actionHistory(int $id): Response
    {
        $this->requireAuth();
        $this->findDelivery($id);

        $rows = DeliveryStatusHistory::find()
            ->where(['delivery_id' => $id])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return $this->asArray([
            'data' => array_map(fn (DeliveryStatusHistory $h) => [
                'id' => (int) $h->id,
                'old_status' => $h->old_status !== null ? (int) $h->old_status : null,
                'new_status' => (int) $h->new_status,
                'new_status_label' => Delivery::STATUS_MAP[(int) $h->new_status] ?? '?',
                'driver_id' => $h->driver_id !== null ? (int) $h->driver_id : null,
                'note' => $h->note,
                'changed_at' => $h->changed_at,
            ], $rows),
        ]);
    }

    /**
     * failed / arrived -> returned (return-to-sender record).
     */
    public function actionReturn(int $id): Response
    {
        $user = $this->requireAuth();
        $body = Yii::$app->request->post();
        $reason = (int) ($body['reason'] ?? DeliveryReturn::REASON_CUSTOMER_REFUSED);

        $this->callService(
            fn () => Yii::createObject(DeliveryService::class)->markReturned(
                $id,
                (int) $user->id,
                $reason,
                $body['reason_note'] ?: null,
                $body['returned_to'] ?: null
            )
        );

        return $this->asArray(['data' => $this->summarize($this->findDelivery($id))]);
    }

    private function findDelivery(int $id): Delivery
    {
        $delivery = Delivery::find()->where(['id' => $id])->one();
        if ($delivery === null) {
            throw new NotFoundHttpException("Delivery #{$id} not found.");
        }

        return $delivery;
    }

    private function summarize(Delivery $d): array
    {
        $active = DeliveryAssignment::find()
            ->where(['delivery_id' => $d->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();

        return [
            'id' => (int) $d->id,
            'delivery_code' => $d->delivery_code,
            'status' => (int) $d->status,
            'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
            'order_number' => $d->order?->order_number,
            'customer' => $d->order?->customer?->name,
            'fee' => (float) $d->fee,
            'currency' => $d->currency,
            'assigned_driver' => $active !== null ? (int) $active->driver_id : null,
        ];
    }

    private function detail(Delivery $d, ?DeliveryAssignment $active): array
    {
        $addresses = array_map(
            fn (OrderAddress $a) => [
                'type' => $a->address_type,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'address_text' => $a->address_text,
                'province' => $a->province,
                'latitude' => $a->latitude !== null ? (float) $a->latitude : null,
                'longitude' => $a->longitude !== null ? (float) $a->longitude : null,
            ],
            OrderAddress::find()->where(['order_id' => $d->order_id])->all()
        );

        $history = array_map(
            fn (DeliveryStatusHistory $h) => [
                'old_status' => $h->old_status !== null ? (int) $h->old_status : null,
                'new_status' => (int) $h->new_status,
                'new_status_label' => Delivery::STATUS_MAP[(int) $h->new_status] ?? '?',
                'driver_id' => $h->driver_id !== null ? (int) $h->driver_id : null,
                'note' => $h->note,
                'changed_at' => $h->changed_at,
            ],
            DeliveryStatusHistory::find()->where(['delivery_id' => $d->id])->orderBy(['id' => SORT_ASC])->all()
        );

        $proofs = array_map(
            fn (DeliveryProof $p) => [
                'id' => (int) $p->id,
                'proof_type' => $p->proof_type,
                'photo_path' => $p->photo_path,
                'signature_path' => $p->signature_path,
                'latitude' => $p->latitude !== null ? (float) $p->latitude : null,
                'longitude' => $p->longitude !== null ? (float) $p->longitude : null,
                'recorded_at' => $p->recorded_at,
            ],
            DeliveryProof::find()->where(['delivery_id' => $d->id])->all()
        );

        $attempts = array_map(
            fn (DeliveryAttempt $a) => [
                'id' => (int) $a->id,
                'outcome' => (int) $a->outcome,
                'outcome_label' => DeliveryAttempt::OUTCOME_MAP[(int) $a->outcome] ?? '?',
                'note' => $a->note,
                'attempted_at' => $a->attempted_at,
            ],
            DeliveryAttempt::find()->where(['delivery_id' => $d->id])->all()
        );

        return [
            'id' => (int) $d->id,
            'delivery_code' => $d->delivery_code,
            'status' => (int) $d->status,
            'status_label' => Delivery::STATUS_MAP[(int) $d->status] ?? '?',
            'order' => $d->order !== null ? [
                'id' => (int) $d->order->id,
                'order_number' => $d->order->order_number,
                'tracking_number' => $d->order->tracking_number,
                'payment_responsibility' => $d->order->payment_responsibility ?? Order::PAYMENT_RESPONSIBILITY_SENDER,
                'total_amount' => $d->order->total_amount !== null ? (float) $d->order->total_amount : null,
                'customer' => $d->order->customer?->name,
            ] : null,
            'fee' => (float) $d->fee,
            'currency' => $d->currency,
            'scheduled_at' => $d->scheduled_at,
            'delivered_at' => $d->delivered_at,
            'cancelled_at' => $d->cancelled_at,
            'notes' => $d->notes,
            'addresses' => $addresses,
            'active_assignment' => $active !== null ? [
                'driver_id' => (int) $active->driver_id,
                'driver_code' => $active->driver?->driver_code,
                'vehicle_id' => $active->vehicle_id !== null ? (int) $active->vehicle_id : null,
                'assigned_at' => $active->assigned_at,
            ] : null,
            'history' => $history,
            'proofs' => $proofs,
            'attempts' => $attempts,
        ];
    }
}
