<?php

declare(strict_types=1);

namespace backend\controllers;

use common\enums\DeliveryStatus;
use common\enums\OrderStatus;
use common\enums\PaymentStatus;
use common\models\Customer;
use common\models\Delivery;
use common\models\Driver;
use common\models\LoginForm;
use common\models\Notification;
use common\models\Order;
use common\models\Payment;
use common\services\DriverLocationService;
use common\services\NotificationService;
use Yii;
use yii\filters\AccessControl;
use yii\web\Response;

class SiteController extends BaseController
{
    public $layout = 'blank';

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['access']['rules'] = $this->accessRules();
        return $behaviors;
    }

    protected function accessRules(): array
    {
        return [
            ['actions' => ['login'], 'allow' => true, 'roles' => ['?']],
            ['actions' => ['login'], 'allow' => true, 'roles' => ['@']],
            ['actions' => ['error'], 'allow' => true],
            ['actions' => ['index'], 'allow' => true, 'roles' => ['dashboard.view']],
            ['actions' => ['logout'], 'allow' => true, 'roles' => ['@']],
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

            if (!Yii::$app->user->can('dashboard.view')) {
                Yii::$app->user->logout();
                $model->addError('password', 'This account does not have back-office access. Drivers must use the driver portal.');
                return $this->render('login', ['model' => $model]);
            }

            Yii::$app->session->setFlash('success', 'Welcome back, ' . $identity->getDisplayName() . '.');
            return $this->redirect(Yii::$app->user->getReturnUrl(['/site/index']));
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
        $this->title = 'Dashboard';
        $this->params['breadcrumbs'][] = 'Dashboard';

        $tz = new \DateTimeZone(Yii::$app->params['displayTimeZone']);
        $today = new \DateTime('today', $tz);
        $start = $today->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end = (clone $today)->modify('+1 day')->format('Y-m-d H:i:s');

        $stats = [
            'ordersToday' => (int) Order::find()->andWhere(['>=', 'created_at', $start])->andWhere(['<', 'created_at', $end])->count(),
            'pendingOrders' => (int) Order::find()->andWhere(['status' => OrderStatus::PENDING])->count(),
            'activeDeliveries' => (int) Delivery::find()->andWhere(['status' => [DeliveryStatus::ASSIGNED, DeliveryStatus::PICKED_UP, DeliveryStatus::IN_TRANSIT]])->count(),
            'unassignedDeliveries' => (int) Delivery::find()->andWhere(['status' => DeliveryStatus::PENDING])->count(),
            'availableDrivers' => (int) Driver::find()->andWhere(['availability_status' => 'available', 'deleted_at' => null])->count(),
            'customers' => (int) Customer::find()->andWhere(['deleted_at' => null])->count(),
            'revenueToday' => (float) Payment::find()
                ->andWhere(['payment_status' => PaymentStatus::PAID])
                ->andWhere(['>=', 'paid_at', $start])
                ->andWhere(['<', 'paid_at', $end])
                ->sum('amount'),
            'unread' => (new NotificationService())->unreadCount((int) Yii::$app->user->id),
        ];

        $recentOrders = Order::find()
            ->with(['customer', 'payment'])
            ->orderBy(['id' => SORT_DESC])
            ->limit(6)
            ->all();

        $activeDeliveries = Delivery::find()
            ->with(['order.customer', 'activeAssignment.driver.user.profile', 'activeAssignment.vehicle'])
            ->andWhere(['status' => [DeliveryStatus::ASSIGNED, DeliveryStatus::PICKED_UP, DeliveryStatus::IN_TRANSIT]])
            ->orderBy(['id' => SORT_DESC])
            ->limit(6)
            ->all();

        $latestLocations = [];
        if (Yii::$app->user->can('gps.view')) {
            $latestLocations = (new DriverLocationService())->latestByDriver();
        }

        $latestDeliveries = Delivery::find()
            ->with(['order.customer', 'activeAssignment.driver.user.profile'])
            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)
            ->all();

        $orderStatusCounts = [];
        foreach (Order::find()->select(['status', 'total' => 'COUNT(*)'])->groupBy('status')->asArray()->all() as $row) {
            $orderStatusCounts[(string) $row['status']] = (int) $row['total'];
        }

        $deliveryStatusCounts = [];
        foreach (Delivery::find()->select(['status', 'total' => 'COUNT(*)'])->groupBy('status')->asArray()->all() as $row) {
            $deliveryStatusCounts[(string) $row['status']] = (int) $row['total'];
        }

        $paymentSummary = [];
        foreach (
            Payment::find()
                ->select(['payment_status', 'count' => 'COUNT(*)', 'total' => 'COALESCE(SUM(amount), 0)'])
                ->groupBy('payment_status')
                ->asArray()
                ->all() as $row
        ) {
            $paymentSummary[(string) $row['payment_status']] = [
                'count' => (int) $row['count'],
                'amount' => (float) $row['total'],
            ];
        }

        $recentNotifications = [];
        if (Yii::$app->user->can('notifications.view')) {
            $recentNotifications = Notification::find()
                ->andWhere(['user_id' => (int) Yii::$app->user->id])
                ->orderBy(['id' => SORT_DESC])
                ->limit(3)
                ->all();
        }

        return $this->render('index', compact(
            'stats',
            'recentOrders',
            'activeDeliveries',
            'latestDeliveries',
            'latestLocations',
            'orderStatusCounts',
            'deliveryStatusCounts',
            'paymentSummary',
            'recentNotifications',
        ));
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
