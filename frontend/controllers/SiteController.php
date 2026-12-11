<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Customer;
use common\models\Delivery;
use common\models\DeliveryZone;
use common\models\LoginForm;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\models\PricingRule;
use common\services\GuestAccessService;
use common\services\OrderService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\helpers\Url;

/**
 * Site controller for the public / driver tier served at `/`.
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'dashboard'],
                'rules' => [
                    [
                        'actions' => ['logout', 'dashboard'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'book' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Displays the public landing page (package tracking lands here in Step 4+).
     * Passes recent deliveries to the tracking panel (real data, no mock array).
     */
    public function actionIndex()
    {
        $recentDeliveries = [];
        try {
            $recentDeliveries = Delivery::find()
                ->alias('d')
                ->leftJoin('orders o', 'o.id = d.order_id')
                ->leftJoin('customers c', 'c.id = o.customer_id')
                ->orderBy(['d.id' => SORT_DESC])
                ->limit(6)
                ->all();
        } catch (\Exception $e) {
            Yii::error('Unable to load recent deliveries: ' . $e->getMessage(), __METHOD__);
        }

        return $this->render('index', [
            'recentDeliveries' => $recentDeliveries,
        ]);
    }

    /**
     * Driver / customer login.
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->redirect(['index']);
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            $user = $model->getUser();
            $role = $user !== null ? $user->getRoleName() : null;
            if ($role === 'driver') {
                return $this->redirect(['/driver/dashboard']);
            }
            return $this->redirect(['index']);
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Driver dashboard (Step 4+ builds it out; placeholder for now).
     */
    public function actionDashboard()
    {
        return $this->redirect(['/driver/dashboard']);
    }

    /**
     * Guest booking: create an order from the public booking form on /site/index.
     *
     * Creates (or reuses) a guest customer record from the submitted phone +
     * name, then creates an order via [[OrderService]] with an idempotency key
     * so a page refresh never duplicates the order. Returns a guest access
     * token so the customer can view full order details on /track/{tracking}.
     */
    public function actionBook()
    {
        $request = Yii::$app->request;
        if (!$request->isPost) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid request.'));
        }

        $post = $request->post();
        $name = trim((string) ($post['sender_name'] ?? $post['name'] ?? ''));
        $phone = trim((string) ($post['sender_phone'] ?? $post['phone'] ?? ''));
        $pickupDistrict = trim((string) ($post['pickup_khan'] ?? $post['pickup_district'] ?? 'BKK1'));
        $dropoffDistrict = trim((string) ($post['dropoff_khan'] ?? $post['dropoff_district'] ?? 'Toul Kork'));
        $weight = (float) ($post['weight'] ?? 1.0);
        $paymentMethod = trim((string) ($post['payment_method'] ?? 'cod'));
        $currency = trim((string) ($post['currency'] ?? 'USD'));

        // Determine who pays the delivery fee from the chosen payment method.
        // Prepaid methods (Bakong KHQR, ABA PayWay, cash upfront) = sender pays.
        // COD = recipient pays on delivery.
        if ($paymentMethod === 'cod') {
            $paymentResponsibility = Order::PAYMENT_RESPONSIBILITY_RECIPIENT;
        } else {
            $paymentResponsibility = Order::PAYMENT_RESPONSIBILITY_SENDER;
        }

        if ($name === '' || $phone === '') {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Please enter your name and phone number.'));
            return $this->redirect(['/site/index']);
        }

        // Resolve or create a guest customer for this phone.
        $customer = Customer::find()->where(['phone' => $phone])->one();
        $isNewCustomer = false;
        if ($customer === null) {
            $customer = new Customer();
            $customer->customer_code = 'GST' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $customer->customer_type = Customer::CUSTOMER_TYPE_GUEST;
            $customer->name = $name;
            $customer->phone = $phone;
            $customer->email = null;
            $customer->status = Customer::STATUS_ACTIVE;
            $customer->created_by = 9; // admin system user for guest-created customers (FK to users.id)
            if (!$customer->save(false)) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Could not create customer record.'));
                return $this->redirect(['/site/index']);
            }
            $isNewCustomer = true;
        } elseif ($customer->name !== $name) {
            // Update name if it changed.
            $customer->name = $name;
            $customer->save(false);
        }

        // Delivery fee estimate.
        $baseFee = 2.50;
        $perKm = 0.35;
        $totalAmount = $baseFee + max(0, $weight - 0.5) * 0.50 + 1.00;

        // Idempotency key: deterministic from phone + district + weight so a
        // retry (refresh) returns the same order instead of duplicating it.
        $idempotencyKey = hash('sha256', $phone . '|' . $pickupDistrict . '|' . $dropoffDistrict . '|' . $weight);

        $orderService = Yii::createObject(OrderService::class);
        try {
            $order = $orderService->createOrder(
                [
                    'customer_id' => (int) $customer->id,
                    'currency' => $currency,
                    'subtotal' => $totalAmount,
                    'delivery_fee' => $baseFee,
                    'discount_amount' => 0.0,
                    'total_amount' => $totalAmount,
                    'payment_responsibility' => $paymentResponsibility,
                    'notes' => 'Guest booking via ' . $paymentMethod . '. Weight: ' . $weight . ' kg.',
                ],
                [
                    [
                        'address_type' => OrderAddress::TYPE_PICKUP,
                        'recipient_name' => $name,
                        'address_text' => 'Pickup: ' . $pickupDistrict,
                        'phone' => $phone,
                        'address_notes' => null,
                    ],
                    [
                        'address_type' => OrderAddress::TYPE_DELIVERY,
                        'recipient_name' => $name,
                        'address_text' => 'Dropoff: ' . $dropoffDistrict,
                        'phone' => $phone,
                        'address_notes' => null,
                    ],
                ],
                [
                    [
                        'product_name' => 'Parcel (' . $weight . ' kg)',
                        'quantity' => 1,
                        'unit_price' => $totalAmount,
                        'line_total' => $totalAmount,
                        'notes' => 'Guest booking',
                    ],
                ],
                9, // created_by: admin system user for guest bookings
                $idempotencyKey,
                true // confirm -> creates Delivery ready for dispatch
            );
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['/site/index']);
        }

        // Issue a guest access token so the customer can see full details.
        $guestAccess = Yii::createObject(GuestAccessService::class);
        try {
            $tokenResult = $guestAccess->issueToken((int) $order->id);
        } catch (\Throwable $e) {
            $tokenResult = null;
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Order created, but the access link could not be issued.'));
        }

        Yii::$app->session->set('last_guest_order_id', (int) $order->id);
        Yii::$app->session->set('last_guest_token', $tokenResult['token'] ?? null);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Order created! Tracking: {tracking}', [
            'tracking' => $order->tracking_number,
        ]));

        // Respond JSON for AJAX (booking form POST), otherwise redirect.
        // isAjax() can miss X-Requested-With behind PHP's built-in server,
        // so check the raw $_SERVER header too.
        $accept = (string) $request->headers->get('Accept');
        $xRequestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $isAjax = $request->getIsAjax()
            || strpos($accept, 'application/json') !== false
            || $xRequestedWith === 'xmlhttprequest';

        if ($isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return [
                'ok' => true,
                'tracking' => $order->tracking_number,
                'delivery_code' => $order->delivery ? $order->delivery->delivery_code : null,
                'order_id' => (int) $order->id,
                'token' => $tokenResult['token'] ?? null,
                'url' => Url::to(['/track', 't' => $order->tracking_number]),
            ];
        }

        return $this->redirect(['/track', 't' => $order->tracking_number]);
    }

    /**
     * Logs out the current user.
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->redirect(['index']);
    }

    /**
     * Displays the error page.
     */
    public function actionError()
    {
        return $this->render(
            'error',
            [
                'name' => Yii::$app->name,
                'statusCode' => Yii::$app->response->getStatusCode(),
                'exception' => Yii::$app->getErrorHandler()->exception,
            ]
        );
    }
}
