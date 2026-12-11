<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Driver;
use common\models\DriverVehicle;
use common\models\Vehicle;
use common\models\User;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Driver management for the admin tier.
 *
 * Manages driver profiles, availability status (available / busy / offline)
 * and driver-vehicle assignment history.
 */
class DriverController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['manageUsers'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'toggle-availability' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Lists all drivers.
     */
    public function actionIndex()
    {
        $query = Driver::find()->with(['user', 'vehicleAssignments.vehicle']);
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single driver with vehicle assignment history.
     */
    public function actionView(int $id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new driver profile.
     */
    public function actionCreate()
    {
        $model = new Driver();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $model->created_at = gmdate('Y-m-d H:i:s');
            $model->updated_at = gmdate('Y-m-d H:i:s');
            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Driver created.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing driver.
     */
    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Driver updated.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes a driver.
     */
    public function actionDelete(int $id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Driver deleted.');

        return $this->redirect(['index']);
    }

    /**
     * Toggle driver availability between available / busy / offline.
     */
    public function actionToggleAvailability(int $id)
    {
        $model = $this->findModel($id);
        $post = Yii::$app->request->post();
        $availability = $post['availability'] ?? null;

        if (!in_array($availability, [Driver::AVAILABILITY_UNAVAILABLE, Driver::AVAILABILITY_AVAILABLE, Driver::AVAILABILITY_ON_DELIVERY], true)) {
            Yii::$app->session->setFlash('error', 'Invalid availability value.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        $model->availability = $availability;
        if ($model->save(false)) {
            Yii::$app->session->setFlash('success', 'Availability updated to ' . Driver::AVAILABILITY_MAP[$availability] ?? '');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to update availability.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Assigns a vehicle to a driver (creates an assignment window).
     */
    public function actionAssignVehicle(int $driverId, int $vehicleId)
    {
        $driver = $this->findModel($driverId);
        $vehicle = $this->findVehicle($vehicleId);

        $assignment = new DriverVehicle();
        $assignment->driver_id = $driver->id;
        $assignment->vehicle_id = $vehicle->id;
        $assignment->status = DriverVehicle::STATUS_ASSIGNED;
        $assignment->assigned_at = gmdate('Y-m-d H:i:s');

        if ($assignment->save(false)) {
            Yii::$app->session->setFlash('success', 'Vehicle assigned to driver.');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to assign vehicle.');
        }

        return $this->redirect(['view', 'id' => $driver->id]);
    }

    protected function findModel(int $id): Driver
    {
        if (($model = Driver::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested driver does not exist.');
    }

    protected function findVehicle(int $id): Vehicle
    {
        if (($model = Vehicle::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested vehicle does not exist.');
    }
}
