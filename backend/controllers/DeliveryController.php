<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\DeliveryForm;
use common\enums\DeliveryStatus;
use common\enums\DriverAvailability;
use common\enums\VehicleStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DriverVehicle;
use common\models\Order;
use common\services\DeliveryAssignmentService;
use common\services\DeliveryService;
use Yii;
use yii\web\Response;

class DeliveryController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['deliveries.view']],
            ['actions' => ['create'], 'allow' => true, 'roles' => ['deliveries.manage']],
            ['actions' => ['assignments'], 'allow' => true, 'roles' => ['deliveries.assign']],
            ['actions' => ['assign'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['deliveries.assign']],
            ['actions' => ['status'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['deliveries.status']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Deliveries';
        $this->params['breadcrumbs'][] = 'Deliveries';

        $search = new Delivery();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $delivery = $this->findModel(Delivery::class, $id);
        $this->title = 'Delivery: ' . $delivery->delivery_number;
        $this->params['breadcrumbs'][] = ['label' => 'Deliveries', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $delivery->delivery_number;

        $allowedStatuses = [];
        foreach (DeliveryStatus::transitions()[$delivery->status] ?? [] as $status) {
            if ($status !== DeliveryStatus::ASSIGNED) {
                $allowedStatuses[$status] = DeliveryStatus::labels()[$status];
            }
        }

        $fleetPairs = Yii::$app->user->can('deliveries.assign') ? $this->fleetPairs() : [];

        return $this->render('view', [
            'model' => $delivery,
            'allowedStatuses' => $allowedStatuses,
            'fleetPairs' => $fleetPairs,
        ]);
    }

    public function actionCreate(int $order_id): Response|string
    {
        $order = $this->findModel(Order::class, $order_id);
        $this->title = 'Create delivery for ' . $order->order_number;
        $this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['/order/index']];
        $this->params['breadcrumbs'][] = ['label' => $order->order_number, 'url' => ['/order/view', 'id' => $order->id]];
        $this->params['breadcrumbs'][] = 'Create delivery';

        $form = new DeliveryForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $delivery = $form->create($order, (int) Yii::$app->user->id);
                Yii::$app->session->setFlash('success', 'Delivery ' . $delivery->delivery_number . ' created.');
                return $this->redirect(['view', 'id' => $delivery->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $form, 'order' => $order]);
    }

    public function actionAssignments(): string
    {
        $this->title = 'Delivery Assignment';
        $this->params['breadcrumbs'][] = 'Delivery assignment';

        $unassigned = Delivery::find()
            ->with(['order.customer'])
            ->andWhere(['status' => [DeliveryStatus::PENDING, DeliveryStatus::FAILED]])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        $activeAssignments = DeliveryAssignment::find()
            ->with(['delivery.order', 'driver.user.profile', 'vehicle'])
            ->andWhere(['unassigned_at' => null])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        return $this->render('assignments', [
            'unassigned' => $unassigned,
            'activeAssignments' => $activeAssignments,
            'fleetPairs' => $this->fleetPairs(),
        ]);
    }

    public function actionAssign(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['assignments']);
        }
        $delivery = $this->findModel(Delivery::class, $id);
        $driverId = (int) Yii::$app->request->post('driver_id');
        $vehicleId = (int) Yii::$app->request->post('vehicle_id');

        $pair = (string) Yii::$app->request->post('pair', '');
        if ($pair !== '' && str_contains($pair, ':')) {
            [$driverId, $vehicleId] = array_map('intval', explode(':', $pair, 2));
        }

        if ($driverId <= 0 || $vehicleId <= 0) {
            Yii::$app->session->setFlash('error', 'Select a driver and vehicle pairing.');
            return $this->redirect(['assignments']);
        }

        try {
            (new DeliveryAssignmentService())->assign($delivery, $driverId, $vehicleId, (int) Yii::$app->user->id);
            Yii::$app->session->setFlash('success', 'Driver and vehicle assigned to ' . $delivery->delivery_number . '.');
            return $this->redirect(['view', 'id' => $delivery->id]);
        } catch (ServiceException $e) {
            $this->flashError($e);
            return $this->redirect(['assignments']);
        } catch (\Throwable $e) {
            $this->flashError($e);
            return $this->redirect(['assignments']);
        }
    }

    public function actionStatus(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $delivery = $this->findModel(Delivery::class, $id);
        $newStatus = (string) Yii::$app->request->post('new_status', '');
        $remarks = trim((string) Yii::$app->request->post('remarks', ''));
        $failureReason = trim((string) Yii::$app->request->post('failure_reason', ''));

        try {
            if (!array_key_exists($newStatus, DeliveryStatus::labels())) {
                throw new ServiceException('Invalid delivery status.');
            }
            if ($newStatus === DeliveryStatus::ASSIGNED) {
                throw new ServiceException('Use the assignment action to assign a driver and vehicle.');
            }
            (new DeliveryService())->transition(
                $delivery,
                $newStatus,
                (int) Yii::$app->user->id,
                $remarks ?: null,
                $failureReason ?: null,
            );
            Yii::$app->session->setFlash('success', 'Delivery status updated.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $delivery->id]);
    }

    /**
     * Driver+vehicle pairs currently linked in the fleet.
     *
     * @return DriverVehicle[]
     */
    private function fleetPairs(): array
    {
        return DriverVehicle::find()
            ->with(['driver.user.profile', 'vehicle'])
            ->alias('dv')
            ->innerJoin('{{%drivers}} d', 'd.id = dv.driver_id')
            ->innerJoin('{{%vehicles}} v', 'v.id = dv.vehicle_id')
            ->andWhere(['dv.unassigned_at' => null, 'd.deleted_at' => null, 'v.deleted_at' => null])
            ->andWhere(['<>', 'd.availability_status', DriverAvailability::OFFLINE])
            ->andWhere(['not in', 'v.status', [VehicleStatus::MAINTENANCE, VehicleStatus::INACTIVE]])
            ->orderBy(['dv.id' => SORT_DESC])
            ->all();
    }
}
