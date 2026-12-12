<?php

declare(strict_types=1);

namespace backend\controllers;

use common\enums\DriverAvailability;
use common\enums\VehicleStatus;
use common\models\Driver;
use common\models\DriverVehicle;
use common\models\Vehicle;
use common\services\DriverService;
use Yii;
use yii\web\Response;

class FleetAssignmentController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index'], 'allow' => true, 'roles' => ['fleet.view']],
            ['actions' => ['assign', 'unassign'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['fleet.assign']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Driver-Vehicle Assignment';
        $this->params['breadcrumbs'][] = 'Fleet';

        $active = DriverVehicle::find()
            ->with(['driver.user.profile', 'vehicle'])
            ->andWhere(['unassigned_at' => null])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        $assignedDriverIds = array_map(static fn (DriverVehicle $row) => (int) $row->driver_id, $active);
        $assignedVehicleIds = array_map(static fn (DriverVehicle $row) => (int) $row->vehicle_id, $active);

        $availableDrivers = Driver::findActive()
            ->andWhere(['not in', 'd.id', $assignedDriverIds ?: [0]])
            ->andWhere(['<>', 'd.availability_status', DriverAvailability::OFFLINE])
            ->orderBy(['d.id' => SORT_DESC])
            ->all();

        $availableVehicles = Vehicle::findActive()
            ->andWhere(['not in', 'id', $assignedVehicleIds ?: [0]])
            ->andWhere(['not in', 'status', [VehicleStatus::MAINTENANCE, VehicleStatus::INACTIVE]])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        return $this->render('index', [
            'active' => $active,
            'availableDrivers' => $availableDrivers,
            'availableVehicles' => $availableVehicles,
        ]);
    }

    public function actionAssign(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }
        $driverId = (int) Yii::$app->request->post('driver_id');
        $vehicleId = (int) Yii::$app->request->post('vehicle_id');

        if ($driverId <= 0 || $vehicleId <= 0) {
            Yii::$app->session->setFlash('error', 'Select both a driver and a vehicle.');
            return $this->redirect(['index']);
        }

        try {
            (new DriverService())->assignVehicle($driverId, $vehicleId);
            Yii::$app->session->setFlash('success', 'Vehicle assigned to driver.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }

    public function actionUnassign(int $id): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }
        $assignment = DriverVehicle::findOne(['id' => $id]);
        if ($assignment === null) {
            Yii::$app->session->setFlash('error', 'Assignment not found.');
            return $this->redirect(['index']);
        }

        try {
            (new DriverService())->unassignVehicle($assignment);
            Yii::$app->session->setFlash('success', 'Vehicle unassigned.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }
}
