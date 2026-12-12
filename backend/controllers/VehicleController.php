<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\VehicleForm;
use common\exceptions\ValidationException;
use common\models\Vehicle;
use common\services\VehicleService;
use Yii;
use yii\web\Response;

class VehicleController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['vehicles.view']],
            ['actions' => ['create', 'update'], 'allow' => true, 'roles' => ['vehicles.manage']],
            ['actions' => ['delete'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['vehicles.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Vehicles';
        $this->params['breadcrumbs'][] = 'Vehicles';

        $search = new Vehicle();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $vehicle = $this->findModel(Vehicle::class, $id);
        $this->title = 'Vehicle: ' . $vehicle->plate_number;
        $this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $vehicle->plate_number;

        $active = $vehicle->getActiveDriverVehicle()->with('driver.user.profile')->one();

        return $this->render('view', ['model' => $vehicle, 'active' => $active]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create vehicle';
        $this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new VehicleForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $vehicle = $form->save();
                Yii::$app->session->setFlash('success', 'Vehicle created.');
                return $this->redirect(['view', 'id' => $vehicle->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('create', ['model' => $form]);
    }

    public function actionUpdate(int $id): Response|string
    {
        $vehicle = $this->findModel(Vehicle::class, $id);
        $this->title = 'Edit vehicle: ' . $vehicle->plate_number;
        $this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
        $this->params['breadcrumbs'][] = ['label' => $vehicle->plate_number, 'url' => ['view', 'id' => $vehicle->id]];
        $this->params['breadcrumbs'][] = 'Edit';

        $form = new VehicleForm();
        $form->initFromVehicle($vehicle);

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->save();
                Yii::$app->session->setFlash('success', 'Vehicle updated.');
                return $this->redirect(['view', 'id' => $vehicle->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', ['model' => $form, 'vehicle' => $vehicle]);
    }

    public function actionDelete(int $id): Response
    {
        $vehicle = $this->findModel(Vehicle::class, $id);
        try {
            (new VehicleService())->softDelete($vehicle);
            Yii::$app->session->setFlash('success', 'Vehicle deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }
}
