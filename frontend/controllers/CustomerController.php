<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Order;
use common\services\GuestAccessService;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * Customer dashboard and order history for registered + guest customers.
 *
 * Registered customers (user linked to a customer record) see all their
 * orders. Guest customers (no user account) can only see the single order
 * their session is authorized for (via /customer/unlock token exchange).
 */
class CustomerController extends Controller
{
    /** @var GuestAccessService */
    private $guestAccess;

    public function init(): void
    {
        parent::init();
        $this->guestAccess = Yii::createObject(GuestAccessService::class);
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['dashboard', 'orders', 'view'],
                'rules' => [
                    // Registered customers: fully authenticated.
                    [
                        'actions' => ['dashboard', 'orders', 'view'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    // Guest customers: only when a session-scoped guest order
                    // authorization exists (set by /customer/unlock).
                    [
                        'actions' => ['view'],
                        'allow' => true,
                        'matchCallback' => function () {
                            return Yii::$app->user->isGuest
                                && $this->guestAccess->authorizedOrderId() !== null;
                        },
                    ],
                ],
            ],
        ];
    }

    /**
     * Customer dashboard: order summary + quick actions.
     */
    public function actionDashboard()
    {
        $orders = [];
        $guestOrder = null;

        if (!Yii::$app->user->isGuest) {
            $userId = (int) Yii::$app->user->id;
            $customer = \common\models\Customer::find()->where(['user_id' => $userId])->one();
            if ($customer !== null) {
                $orders = Order::find()->where(['customer_id' => (int) $customer->id])
                    ->orderBy(['id' => SORT_DESC])
                    ->all();
            }
        } else {
            $guestOrderId = $this->guestAccess->authorizedOrderId();
            if ($guestOrderId !== null) {
                $guestOrder = Order::findOne($guestOrderId);
            }
        }

        return $this->render('dashboard', [
            'orders' => $orders,
            'guestOrder' => $guestOrder,
            'isGuest' => Yii::$app->user->isGuest,
        ]);
    }

    /**
     * List of the customer's orders.
     */
    public function actionOrders()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['/customer/dashboard']);
        }

        $userId = (int) Yii::$app->user->id;
        $customer = \common\models\Customer::find()->where(['user_id' => $userId])->one();
        $orders = [];
        if ($customer !== null) {
            $orders = Order::find()->where(['customer_id' => (int) $customer->id])
                ->orderBy(['id' => SORT_DESC])
                ->all();
        }

        return $this->render('orders', [
            'orders' => $orders,
            'customer' => $customer,
        ]);
    }

    /**
     * View a single order's details.
     *
     * Registered customers: any of their own orders.
     * Guest customers: only the order their session is authorized for.
     */
    public function actionView(int $id)
    {
        $order = Order::findOne($id);
        if ($order === null) {
            throw new \yii\web\NotFoundHttpException(Yii::t('app', 'The requested order does not exist.'));
        }

        if (!Yii::$app->user->isGuest) {
            $userId = (int) Yii::$app->user->id;
            $customer = \common\models\Customer::find()->where(['user_id' => $userId])->one();
            if ($customer === null || (int) $order->customer_id !== (int) $customer->id) {
                throw new \yii\web\ForbiddenHttpException(Yii::t('app', 'You are not allowed to view this order.'));
            }
        } else {
            // Guest: only the session-authorized order.
            if (!$this->guestAccess->sessionAuthorizes((int) $id)) {
                throw new \yii\web\ForbiddenHttpException(Yii::t('app', 'You are not authorized to view this order.'));
            }
        }

        return $this->render('view', [
            'order' => $order,
            'delivery' => $order->delivery,
            'items' => $order->items,
            'addresses' => $order->addresses,
            'isGuest' => Yii::$app->user->isGuest,
        ]);
    }
}
