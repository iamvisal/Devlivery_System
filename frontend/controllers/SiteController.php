<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Customer;
use common\models\Delivery;
use common\models\LoginForm;
use common\models\Order;
use common\models\OrderAddress;
use common\models\User;
use common\services\GuestAccessService;
use common\services\OrderService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;
use yii\helpers\Url;

/**
 * Site controller for the public / driver tier served at `/`.
 */
class SiteController extends Controller
{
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

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goToRoleHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goToRoleHome();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    public function actionDashboard()
    {
        return $this->goToRoleHome();
    }

    private function goToRoleHome(): Response
    {
        $user = Yii::$app->user->identity;
        $role = $user !== null && method_exists($user, 'getRoleName') ? $user->getRoleName() : null;
        if ($role === 'driver') {
            return $this->redirect(['/driver/dashboard']);
        }
        if ($role === 'customer') {
            return $this->redirect(['/customer/dashboard']);
        }
        if (in_array($role, ['super_admin', 'admin', 'dispatcher', 'accountant'], true)) {
            return $this->redirect(['/site/index']);
        }
        return $this->redirect(['/site/index']);
    }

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

        // Recipient & street details (persisted into the delivery order_address so
        // guest phone-verification tracks the real recipient, not the sender).
        $recipientName = trim((string) ($post['recipient_name'] ?? ''));
        $recipientPhone = trim((string) ($post['recipient_phone'] ?? ''));
        $pickupStreet = trim((string) ($post['pickup_street'] ?? ''));
        $dropoffStreet = trim((string) ($post['dropoff_street'] ?? ''));
        if ($recipientName === '') {
            $recipientName = $name;
        }
        if ($recipientPhone === '') {
            $recipientPhone = $phone;
        }

        if ($paymentMethod === 'cod') {
            $paymentResponsibility = Order::PAYMENT_RESPONSIBILITY_RECIPIENT;
        } else {
            $paymentResponsibility = Order::PAYMENT_RESPONSIBILITY_SENDER;
        }

        if ($name === '' || $phone === '') {
            Yii::$app->session->setFlash('error', Yii::t('app', 'Please enter your name and phone number.'));
            return $this->redirect(['/site/index']);
        }

        $customer = Customer::find()->where(['phone' => $phone])->one();
        if ($customer === null) {
            $customer = new Customer();
            $customer->customer_code = 'GST' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $customer->customer_type = Customer::CUSTOMER_TYPE_GUEST;
            $customer->name = $name;
            $customer->phone = $phone;
            $customer->email = null;
            $customer->status = Customer::STATUS_ACTIVE;
            $customer->created_by = $this->resolveSystemUserId();
            if (!$customer->save(false)) {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Could not create customer record.'));
                return $this->redirect(['/site/index']);
            }
        } elseif ($customer->name !== $name) {
            $customer->name = $name;
            $customer->save(false);
        }

        $baseFee = 2.50;
        $perKm = 0.35;
        $totalAmount = $baseFee + max(0, $weight - 0.5) * 0.50 + 1.00;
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
                        'address_text' => $this->composeAddressText('Pickup', $pickupDistrict, $pickupStreet),
                        'phone' => $phone,
                        'district' => $pickupDistrict,
                        'address_notes' => null,
                    ],
                    [
                        'address_type' => OrderAddress::TYPE_DELIVERY,
                        'recipient_name' => $recipientName,
                        'address_text' => $this->composeAddressText('Dropoff', $dropoffDistrict, $dropoffStreet),
                        'phone' => $recipientPhone,
                        'district' => $dropoffDistrict,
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
                $this->resolveSystemUserId(),
                $idempotencyKey,
                true
            );
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(['/site/index']);
        }

        $guestAccess = Yii::createObject(GuestAccessService::class);
        try {
            $tokenResult = $guestAccess->issueToken((int) $order->id);
        } catch (\Throwable $e) {
            $tokenResult = null;
            Yii::$app->session->setFlash('warning', Yii::t('app', 'Order created, but the access link could not be issued.'));
        }

        Yii::$app->session->set('last_guest_order_id', (int) $order->id);
        Yii::$app->session->set('last_guest_token', $tokenResult['token'] ?? null);
        // Authorize this browser session for guest checkout/tracking of this order.
        Yii::$app->session->set('guest_order_id', (int) $order->id);
        Yii::$app->session->set('guest_authorized_at', gmdate('Y-m-d H:i:s'));
        Yii::$app->session->setFlash('success', Yii::t('app', 'Order created! Tracking: {tracking}', [
            'tracking' => $order->tracking_number,
        ]));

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

        // JS-disabled fallback: native POST creates the order (session grant set
        // above) and lands on the real checkout, matching the AJAX path.
        return $this->redirect(Url::toRoute(['checkout/pay', 'order_id' => (int) $order->id]));
    }

    /**
     * Resolve the user id used to attribute system-created records (guest bookings
     * and their deliveries). Resolved by username so a recreated admin does not
     * break the flow; falls back to the well-known admin id when it cannot be read.
     */
    private function resolveSystemUserId(): int
    {
        $admin = User::find()->where(['username' => 'admin'])->one();
        return $admin !== null ? (int) $admin->id : 9;
    }

    /**
     * Compose a readable address line from a khan/district and a street.
     * Falls back to the district alone when no street is supplied.
     */
    private function composeAddressText(string $label, string $district, string $street): string
    {
        if ($street === '') {
            return $label . ': ' . $district;
        }
        return $label . ': ' . $district . ' - ' . $street;
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->redirect(['index']);
    }

    public function actionError()
    {
        $exception = Yii::$app->getErrorHandler()->exception;
        return $this->render('error', [
            'name' => $exception ? $exception->getMessage() : Yii::t('app', 'Error'),
            'message' => $exception ? $exception->getMessage() : Yii::t('app', 'An unexpected error occurred.'),
            'statusCode' => Yii::$app->response->getStatusCode() ?: 500,
            'exception' => $exception,
        ]);
    }
}
