<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Delivery;
use common\models\Driver;
use common\models\Order;
use common\models\Payment;
use common\services\PaymentService;
use common\services\PayWayGatewayService;
use common\services\PayWayQrService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Customer checkout page (Step 6).
 *
 * Renders the payment choice for an assigned/accepted delivery: Cash, COD,
 * Bakong KHQR (static QR canvas + 15-minute countdown + ABA Mobile deeplink)
 * or ABA PayWay (Checkout 2.0 modal via server-side HMAC purchase hash).
 *
 * Only the delivery's driver may open the page; payment creation runs through
 * [[PaymentService]] so currency rules (USD for PayWay/KHQR, USD+KHR for
 * cash/COD) are enforced in one place.
 */
class CheckoutController extends Controller
{
    /** @var PaymentService */
    private $paymentService;

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();
        $this->paymentService = Yii::createObject(PaymentService::class);
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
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
     * Checkout page for one delivery.
     *
     * @param int $id delivery id
     * @return string|yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionPay(int $id)
    {
        $delivery = Delivery::findOne($id);
        if ($delivery === null) {
            throw new NotFoundHttpException('Delivery not found.');
        }

        $driver = $this->requireDriverForDelivery($delivery);

        $order = $delivery->order;
        $payment = $delivery->payment;

        // Currency offered: USD default; KHR allowed only for cash/COD.
        $currencies = [PaymentService::CURRENCY_USD];
        $methods = [
            PaymentService::METHOD_CASH => 'Cash',
            PaymentService::METHOD_COD => 'Cash on Delivery',
            PaymentService::METHOD_BAKONG_KHQR => 'Bakong KHQR',
            PaymentService::METHOD_ABA_PAYWAY_MODAL => 'ABA PayWay (Checkout)',
            PaymentService::METHOD_ABA_PAYWAY_LINK => 'ABA PayWay (Link)',
        ];

        $defaultAmount = (float) ($order ? $order->total_amount : $delivery->fee);
        if ($defaultAmount <= 0) {
            $defaultAmount = (float) ($delivery->fee ?? 0);
        }

        $khqrPayload = null;
        $khqrMd5 = null;
        $abaDeeplink = null;
        $payWayLink = null;
        $qrExpiresAt = null;

        if ($payment !== null && $payment->status === Payment::STATUS_PENDING) {
            if ($payment->payment_method === PaymentService::METHOD_BAKONG_KHQR) {
                $khqrPayload = $payment->khqr_string;
                $khqrMd5 = $payment->khqr_md5;
                $abaDeeplink = $payment->aba_deeplink;
                $qrExpiresAt = $payment->qr_expires_at;
            } elseif (in_array($payment->payment_method, [PaymentService::METHOD_ABA_PAYWAY_MODAL, PaymentService::METHOD_ABA_PAYWAY_LINK], true)) {
                $payWayLink = $payment->payway_tran_id !== null
                    ? PayWayGatewayService::PAYWAY_PAYMENT_LINK
                    : null;
            }
        }

        return $this->render('pay', [
            'delivery' => $delivery,
            'order' => $order,
            'driver' => $driver,
            'payment' => $payment,
            'methods' => $methods,
            'currencies' => $currencies,
            'defaultAmount' => $defaultAmount,
            'khqrPayload' => $khqrPayload,
            'khqrMd5' => $khqrMd5,
            'abaDeeplink' => $abaDeeplink,
            'payWayLink' => $payWayLink,
            'qrExpiresAt' => $qrExpiresAt,
            'payWayApiBase' => (string) \common\models\SystemSetting::find()
                ->where(['setting_key' => 'aba_payway_checkout_base_url'])
                ->scalar(),
        ]);
    }

    /**
     * Create a pending payment for the delivery (AJAX).
     *
     * Body (JSON): {method, amount, currency}
     */
    public function actionCreatePayment()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->getBodyParams();
        $deliveryId = (int) ($post['delivery_id'] ?? 0);
        $method = (string) ($post['method'] ?? '');
        $amount = (float) ($post['amount'] ?? 0);
        $currency = (string) ($post['currency'] ?? PaymentService::CURRENCY_USD);

        $delivery = Delivery::findOne($deliveryId);
        if ($delivery === null) {
            return ['ok' => false, 'error' => 'Delivery not found.'];
        }
        $this->requireDriverForDelivery($delivery);

        try {
            $payment = $this->paymentService->createPayment(
                $delivery,
                $method,
                $amount,
                $currency,
                (int) Yii::$app->user->id
            );

            $result = ['ok' => true, 'payment_id' => (int) $payment->id, 'status' => $payment->status];
            if ($payment->payment_method === PaymentService::METHOD_BAKONG_KHQR) {
                $result['khqr_string'] = $payment->khqr_string;
                $result['khqr_md5'] = $payment->khqr_md5;
                $result['aba_deeplink'] = $payment->aba_deeplink;
                $result['qr_expires_at'] = $payment->qr_expires_at;
            } elseif (in_array($payment->payment_method, [PaymentService::METHOD_ABA_PAYWAY_MODAL, PaymentService::METHOD_ABA_PAYWAY_LINK], true)) {
                $result['payway_tran_id'] = $payment->payway_tran_id;
                $result['payway_link'] = PayWayGatewayService::PAYWAY_PAYMENT_LINK;
            }

            return $result;
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Verify a pending payment through the multi-layer service (AJAX).
     */
    public function actionVerify()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $post = Yii::$app->request->getBodyParams();
        $paymentId = (int) ($post['payment_id'] ?? 0);
        $payment = Payment::findOne($paymentId);
        if ($payment === null) {
            return ['ok' => false, 'error' => 'Payment not found.'];
        }
        $this->requireDriverForDelivery($payment->delivery);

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

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * The authenticated user must be the driver assigned to this delivery.
     *
     * @throws NotFoundHttpException
     */
    private function requireDriverForDelivery(Delivery $delivery): Driver
    {
        if (Yii::$app->user->isGuest) {
            throw new NotFoundHttpException('Log in as a driver to open checkout.');
        }
        $user = Yii::$app->user->identity;
        $driver = $user !== null ? Driver::find()->where(['user_id' => $user->id])->one() : null;
        if ($driver === null) {
            throw new NotFoundHttpException('No driver profile for this account.');
        }
        $assignment = \common\models\DeliveryAssignment::find()
            ->where(['delivery_id' => $delivery->id, 'driver_id' => $driver->id, 'status' => \common\models\DeliveryAssignment::STATUS_ACTIVE])
            ->one();
        if ($assignment === null) {
            throw new NotFoundHttpException('You are not assigned to this delivery.');
        }

        return $driver;
    }
}
