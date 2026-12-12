<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\enums\DeliveryStatus;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\LoginForm;
use Yii;
use yii\web\Response;

class SiteController extends BaseController
{
    public $layout = 'blank';

    protected function accessRules(): array
    {
        return [
            ['actions' => ['login'], 'allow' => true, 'roles' => ['?', '@']],
            ['actions' => ['error'], 'allow' => true],
            ['actions' => ['logout'], 'allow' => true, 'roles' => ['driver.access']],
            ['actions' => ['index'], 'allow' => true, 'roles' => ['driver.access']],
        ];
    }

    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['index']);
        }

        $this->layout = 'blank';
        $model = new LoginForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $identity = $model->getUser();
            if ($identity === null || !$model->login()) {
                Yii::$app->session->setFlash('error', 'Unable to sign in.');
                return $this->refresh();
            }

            if (!Yii::$app->user->can('driver.access')) {
                Yii::$app->user->logout();
                $model->addError('password', 'This account does not have driver access.');
                return $this->render('login', ['model' => $model]);
            }
            if ($identity->driver === null) {
                Yii::$app->user->logout();
                $model->addError('password', 'No driver profile is linked to this account. Contact dispatch.');
                return $this->render('login', ['model' => $model]);
            }

            Yii::$app->session->setFlash('success', 'Welcome, ' . $identity->getDisplayName() . '.');
            return $this->redirect(['index']);
        }

        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout(): Response
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['index']);
        }
        Yii::$app->user->logout();
        Yii::$app->session->setFlash('success', 'You have been signed out.');
        return $this->redirect(['login']);
    }

    public function actionIndex(): string
    {
        $this->layout = 'main';
        $this->title = 'My deliveries';
        $driver = $this->currentDriver();

        $active = Delivery::find()
            ->alias('d')
            ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
            ->andWhere(['a.driver_id' => (int) $driver->id, 'a.unassigned_at' => null])
            ->andWhere(['d.status' => [DeliveryStatus::ASSIGNED, DeliveryStatus::PICKED_UP, DeliveryStatus::IN_TRANSIT]])
            ->with(['order.customer'])
            ->orderBy(['d.id' => SORT_DESC])
            ->all();

        $history = Delivery::find()
            ->alias('d')
            ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
            ->andWhere(['a.driver_id' => (int) $driver->id])
            ->andWhere(['d.status' => [DeliveryStatus::DELIVERED, DeliveryStatus::FAILED, DeliveryStatus::RETURNED]])
            ->with(['order.customer'])
            ->groupBy(['d.id'])
            ->orderBy(['d.id' => SORT_DESC])
            ->limit(15)
            ->all();

        $stats = [
            'active' => count($active),
            'delivered' => (int) Delivery::find()
                ->alias('d')
                ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
                ->andWhere(['a.driver_id' => (int) $driver->id, 'd.status' => DeliveryStatus::DELIVERED])
                ->count('DISTINCT d.id'),
            'failed' => (int) Delivery::find()
                ->alias('d')
                ->innerJoin(['a' => '{{%delivery_assignments}}'], 'a.delivery_id = d.id')
                ->andWhere(['a.driver_id' => (int) $driver->id, 'd.status' => DeliveryStatus::FAILED])
                ->count('DISTINCT d.id'),
        ];

        return $this->render('index', [
            'driver' => $driver,
            'active' => $active,
            'history' => $history,
            'stats' => $stats,
        ]);
    }

    public function actionError(): string
    {
        $this->layout = 'blank';
        $exception = Yii::$app->errorHandler->exception;
        if ($exception !== null) {
            $this->title = 'Error';
            return $this->render('error', ['exception' => $exception]);
        }
        return $this->render('error', ['exception' => null]);
    }
}
