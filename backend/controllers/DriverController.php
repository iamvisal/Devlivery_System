<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\DriverForm;
use common\exceptions\ValidationException;
use common\models\Driver;
use common\models\DriverVehicle;
use common\services\DriverService;
use Yii;
use yii\web\Response;

class DriverController extends BaseController
{
    protected function accessRules(): array
    {
        return [
            ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['drivers.view']],
            ['actions' => ['create', 'update', 'availability'], 'allow' => true, 'roles' => ['drivers.manage']],
            ['actions' => ['delete'], 'verbs' => ['POST'], 'allow' => true, 'roles' => ['drivers.manage']],
        ];
    }

    public function actionIndex(): string
    {
        $this->title = 'Drivers';
        $this->params['breadcrumbs'][] = 'Drivers';

        $search = new Driver();
        $dataProvider = $search->search(Yii::$app->request->get());

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => Yii::$app->request->get(),
        ]);
    }

    public function actionView(int $id): string
    {
        $driver = $this->findModel(Driver::class, $id);
        $this->title = 'Driver: ' . $driver->getDisplayName();
        $this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = $driver->getDisplayName();

        $activeFleet = DriverVehicle::find()->with('vehicle')
            ->andWhere(['driver_id' => $driver->id, 'unassigned_at' => null])
            ->one();

        $assignments = $driver->getDeliveryAssignments()
            ->with(['delivery.order'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(15)
            ->all();

        return $this->render('view', [
            'model' => $driver,
            'activeFleet' => $activeFleet,
            'assignments' => $assignments,
        ]);
    }

    public function actionCreate(): Response|string
    {
        $this->title = 'Create driver';
        $this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = 'Create';

        $form = new DriverForm();
        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $driver = $form->save();
                Yii::$app->session->setFlash('success', 'Driver created.');
                return $this->redirect(['view', 'id' => $driver->id]);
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
        $driver = $this->findModel(Driver::class, $id);
        $this->title = 'Edit driver: ' . $driver->getDisplayName();
        $this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
        $this->params['breadcrumbs'][] = ['label' => $driver->getDisplayName(), 'url' => ['view', 'id' => $driver->id]];
        $this->params['breadcrumbs'][] = 'Edit';

        $form = new DriverForm();
        $form->initFromDriver($driver);

        if ($form->load(Yii::$app->request->post()) && $form->validate()) {
            try {
                $form->save();
                Yii::$app->session->setFlash('success', 'Driver updated.');
                return $this->redirect(['view', 'id' => $driver->id]);
            } catch (ValidationException $e) {
                $form->addErrors($e->errors);
            } catch (\Throwable $e) {
                $this->flashError($e);
            }
        }

        return $this->render('update', ['model' => $form, 'driver' => $driver]);
    }

    public function actionAvailability(int $id, string $status): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view', 'id' => $id]);
        }
        $driver = $this->findModel(Driver::class, $id);
        try {
            (new DriverService())->setAvailability($driver, $status);
            Yii::$app->session->setFlash('success', 'Availability updated.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['view', 'id' => $id]);
    }

    public function actionDelete(int $id): Response
    {
        $driver = $this->findModel(Driver::class, $id);
        try {
            (new DriverService())->softDelete($driver);
            Yii::$app->session->setFlash('success', 'Driver deleted.');
        } catch (\Throwable $e) {
            $this->flashError($e);
        }
        return $this->redirect(['index']);
    }
}
