<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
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

        // Attach the order/customer/fee + active driver to each queue row.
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
            $row['order'] = $delivery;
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
        $vehicleId = $post['vehicle_id'] !== '' && $post['vehicle_id'] !== null ? (int) $post['vehicle_id'] : null;

        $this->runService(
            fn (DeliveryService $svc) => $svc->assignDriver($deliveryId, $driverId, $vehicleId, (int) Yii::$app->user->id),
            $deliveryId,
            'Delivery assigned.'
        );

        return $this->redirect(['index', 'id' => $deliveryId]);
    }

    /**
     * pending -> confirmed.
     */
    public function actionConfirm(int $id)
    {
        $this->runService(
            fn (DeliveryService $svc) => $svc->confirmDelivery($id, (int) Yii::$app->user->id, 'Confirmed by dispatcher'),
            $id,
            'Delivery confirmed.'
        );

        return $this->redirect(['index', 'id' => $id]);
    }

    /**
     * confirmed -> ready_for_dispatch.
     */
    public function actionReady(int $id)
    {
        $this->runService(
            fn (DeliveryService $svc) => $svc->markReadyForDispatch($id, (int) Yii::$app->user->id, 'Ready for dispatch'),
            $id,
            'Delivery marked ready for dispatch.'
        );

        return $this->redirect(['index', 'id' => $id]);
    }

    /**
     * Cancel an active delivery.
     */
    public function actionCancel(int $id)
    {
        $note = Yii::$app->request->post('note');
        $this->runService(
            fn (DeliveryService $svc) => $svc->cancelDelivery($id, (int) Yii::$app->user->id, $note ?: 'Cancelled by dispatcher'),
            $id,
            'Delivery cancelled.'
        );

        return $this->redirect(['index']);
    }

    /**
     * failed / arrived -> returned (return-to-sender record).
     */
    public function actionReturn(int $id)
    {
        $post = Yii::$app->request->post('return', []);
        $reason = (int) ($post['reason'] ?? 10);
        $this->runService(
            fn (DeliveryService $svc) => $svc->markReturned(
                $id,
                (int) Yii::$app->user->id,
                $reason,
                $post['reason_note'] ?? null,
                $post['returned_to'] ?? null
            ),
            $id,
            'Delivery returned to sender.'
        );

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
