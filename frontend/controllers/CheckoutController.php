<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Customer;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\Driver;
use common\models\Order;
use common\models\Payment;
use common\services\PaymentService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Customer/driver checkout page.
 *
 * Renders payment choice for a delivery: COD, Bakong KHQR, or ABA PayWay.
 * Accessible by the delivery's assigned driver OR the order's owning customer.
 */
class CheckoutController extends Controller
{
    private PaymentService $paymentService;

    public function init(): void
    {
        parent::init();
        $this->paymentService = Yii::createObject(PaymentService::class);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@', '?'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'create-payment' => ['post'],
                    'verify' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Checkout page for one delivery/order.
     * Accepts delivery id (?id=deliveryId) or order id (?order_id= / ?id= matching order).
     */
    public function actionPay(int $id = 0, int $order_id = 0)
    {
        $delivery = null;
        $lookupId = $order_id > 0 ? $order_id : $id;
        if ($lookupId > 0) {
            $delivery = Delivery::findOne($lookupId);
            if ($delivery === null) {
                // Allow passing an order id for customer-friendly links.
                $delivery = Delivery::find()->where(['order_id' => $lookupId])->orderBy(['id' => SORT_DESC])->one();
            }
        }
        if ($delivery === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Delivery not found.'));
        }

        $this->requireCheckoutAccess($delivery);

        $order = $delivery->order;
        $payment = $delivery->payment;

        $currencies = [PaymentService::CURRENCY_USD];
        $methods = [
            PaymentService::METHOD_COD => Yii::t('app', 'Cash on Delivery'),
            PaymentService::METHOD_BAKONG_KHQR => Yii::t('app', 'Bakong KHQR'),
            PaymentService::METHOD_PAYWAY_LINK => Yii::t('app', 'ABA PayWay Link'),
        ];

        $defaultAmount = (float) ($order ? $order->total_amount : $delivery->fee);
        if ($defaultAmount <= 0) {
            $defaultAmount = (float) ($delivery->fee ?? 0);
        }

        $khqrPayload = $khqrMd5 = $abaDeeplink = $qrExpiresAt = null;
        $paywayQrString = $paywayQrImage = $paywayDeeplink = $paywayLink = $paywayExpiresAt = null;
        $paywayAmountUsd = null;

        if ($payment !== null && $payment->status === Payment::STATUS_PENDING) {
            if ($payment->payment_method === PaymentService::METHOD_BAKONG_KHQR) {
                $khqrPayload = $payment->khqr_string;
                $khqrMd5 = $payment->khqr_md5;
                $abaDeeplink = $payment->aba_deeplink;
                $qrExpiresAt = $payment->qr_expires_at;
            } elseif ($payment->payment_method === PaymentService::METHOD_PAYWAY_LINK) {
                $paywayQrString = $payment->khqr_string;
                $paywayDeeplink = $payment->aba_deeplink;
                $paywayLink = $payment->aba_deeplink;
                $paywayExpiresAt = $payment->qr_expires_at;
                $paywayAmountUsd = $payment->amount;
            }
        }

        return $this->render('pay', [
            'delivery' => $delivery,
            'order' => $order,
            'payment' => $payment,
            'methods' => $methods,
            'currencies' => $currencies,
            'defaultAmount' => $defaultAmount,
            'khqrPayload' => $khqrPayload,
            'khqrMd5' => $khqrMd5,
            'abaDeeplink' => $abaDeeplink,
            'qrExpiresAt' => $qrExpiresAt,
            'paywayQrString' => $paywayQrString,
            'paywayQrImage' => $paywayQrImage,
            'paywayDeeplink' => $paywayDeeplink,
            'paywayLink' => $paywayLink,
            'paywayExpiresAt' => $paywayExpiresAt,
            'paywayAmountUsd' => $paywayAmountUsd,
        ]);
    }

    public function actionCreatePayment()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->getBodyParams();
        $deliveryId = (int) ($post['delivery_id'] ?? 0);
        $method = (string) ($post['method'] ?? '');
        // The posted currency only chooses USD vs KHR for cash/COD; the amount
        // itself is never trusted. Digital methods are USD-only.
        $currency = (string) ($post['currency'] ?? PaymentService::CURRENCY_USD);

        $delivery = Delivery::findOne($deliveryId);
        if ($delivery === null) {
            return ['ok' => false, 'error' => Yii::t('app', 'Delivery not found.')];
        }
        try {
            $this->requireCheckoutAccess($delivery);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        // Digital (PayWay / KHQR) transactions are USD-only; cash/COD may be
        // settled in USD or KHR. The chargeable amount is always recomputed from
        // server state (order total -> fee fallback), never from $post['amount'].
        $isDigital = in_array($method, [PaymentService::METHOD_BAKONG_KHQR, PaymentService::METHOD_PAYWAY_LINK], true);
        $effectiveCurrency = $isDigital
            ? PaymentService::CURRENCY_USD
            : (in_array($currency, [PaymentService::CURRENCY_USD, PaymentService::CURRENCY_KHR], true) ? $currency : PaymentService::CURRENCY_USD);
        $amount = $this->paymentService->canonicalAmount($delivery, $effectiveCurrency);

        // Attribute the payment to a real user. A signed-in customer/driver uses
        // their own id; a guest checkout (user id 0) attributes to the delivery's
        // owning system user so the payments.created_by foreign key is satisfied.
        $createdBy = (int) Yii::$app->user->id;
        if ($createdBy <= 0) {
            $createdBy = (int) $delivery->created_by;
        }

        try {
            $payment = $this->paymentService->createPayment(
                $delivery,
                $method,
                $amount,
                $effectiveCurrency,
                $createdBy
            );

            $result = ['ok' => true, 'payment_id' => (int) $payment->id, 'status' => $payment->status];
            if ($payment->payment_method === PaymentService::METHOD_BAKONG_KHQR) {
                $result['khqr_string'] = $payment->khqr_string;
                $result['khqr_md5'] = $payment->khqr_md5;
                $result['aba_deeplink'] = $payment->aba_deeplink;
                $result['qr_expires_at'] = $payment->qr_expires_at;
            } elseif ($payment->payment_method === PaymentService::METHOD_PAYWAY_LINK) {
                $result['khqr_string'] = $payment->khqr_string;
                $result['khqr_md5'] = $payment->khqr_md5;
                $result['aba_deeplink'] = $payment->aba_deeplink;
                $result['qr_expires_at'] = $payment->qr_expires_at;
                $result['amount'] = $payment->amount;
            }
            return $result;
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function actionVerify()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->getBodyParams();
        $paymentId = (int) ($post['payment_id'] ?? 0);
        $payment = Payment::findOne($paymentId);
        if ($payment === null) {
            return ['ok' => false, 'error' => Yii::t('app', 'Payment not found.')];
        }
        try {
            $this->requireCheckoutAccess($payment->delivery);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $result = $this->paymentService->verifyPayment($payment);

        return [
            'ok' => true,
            'payment_id' => (int) $payment->id,
            'status' => $payment->status,
            'paid' => $result['paid'],
            'verified' => $result['verified'],
            'layers' => $result['layers'],
        ];
    }

    private function requireCheckoutAccess(Delivery $delivery): void
    {
        $user = Yii::$app->user->identity;
        $order = $delivery->order;

        // Guest checkout is allowed only when the current session holds a valid
        // guest authorization for this specific order (issued after booking or
        // after guest tracking phone verification). No order details are exposed
        // without this session-bound grant.
        if (Yii::$app->user->isGuest) {
            $guestAccess = Yii::createObject(\common\services\GuestAccessService::class);
            if ($order !== null && $guestAccess->sessionAuthorizes((int) $order->id)) {
                return;
            }
            Yii::$app->session->setFlash('error', Yii::t('app', 'Please verify your tracking details to continue to guest checkout, or sign in.'));
            throw new ForbiddenHttpException(Yii::t('app', 'Guest checkout requires a verified tracking session.'));
        }

        if ($user === null) {
            throw new ForbiddenHttpException(Yii::t('app', 'Please sign in to open checkout.'));
        }

        // Assigned driver can access.
        $driver = Driver::find()->where(['user_id' => $user->id])->one();
        if ($driver !== null) {
            $assignment = DeliveryAssignment::find()
                ->where(['delivery_id' => $delivery->id, 'driver_id' => $driver->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
                ->one();
            if ($assignment !== null) {
                return;
            }
        }

        // Owning customer can access.
        if ($order !== null) {
            $customer = Customer::find()->where(['user_id' => $user->id])->one();
            if ($customer !== null && (int) $order->customer_id === (int) $customer->id) {
                return;
            }
        }

        // Admin/staff fallback.
        $role = method_exists($user, 'getRoleName') ? $user->getRoleName() : null;
        if (in_array($role, ['super_admin', 'admin', 'dispatcher', 'accountant'], true)) {
            return;
        }

        // As a safe fallback, allow a verified guest-session grant even for signed-in
        // users who are not the owner (e.g. switched accounts) only when it matches.
        $guestAccess = Yii::createObject(\common\services\GuestAccessService::class);
        if ($order !== null && $guestAccess->sessionAuthorizes((int) $order->id)) {
            return;
        }

        Yii::$app->session->setFlash('error', Yii::t('app', 'You are not allowed to access this checkout. Please sign in with the correct account.'));
        throw new ForbiddenHttpException(Yii::t('app', 'You are not allowed to access this checkout.'));
    }
}



