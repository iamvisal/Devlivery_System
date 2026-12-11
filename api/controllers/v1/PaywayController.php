<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\models\Delivery;
use common\models\Payment;
use common\services\PaymentService;
use common\services\PayWayGatewayService;
use common\services\PayWayQrService;
use Yii;
use yii\base\InvalidCallException;
use yii\filters\VerbFilter;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

/**
 * ABA PayWay API v1 (Step 6).
 *
 *   POST /api/v1/payway/prepare-checkout
 *        Server-side HMAC-SHA512 purchase hash for the PayWay Checkout 2.0
 *        modal (checkout2-0.js). The `PayWayApiKey` never leaves the server.
 *        Body: {delivery_id, amount, currency, order_reference}
 *   POST /api/v1/payway/callback   webhook pushback from ABA PayWay
 *   GET  /api/v1/payway/callback   webhook verification (GET challenge)
 *   POST /api/v1/payway/verify     multi-layer verification for one payment
 *   POST /api/v1/payway/refund     RSA-encrypted merchant_auth refund
 *
 * All mutating actions require a bearer token (authenticated staff/driver).
 */
class PaywayController extends Controller
{
    use BearerTokenAuth;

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
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'prepare-checkout' => ['post'],
                    'callback' => ['post', 'get'],
                    'verify' => ['post'],
                    'refund' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Server-side purchase hash for the PayWay Checkout 2.0 modal.
     *
     * The modal (checkout2-0.js) is loaded client-side and needs a
     * `purchaseHash` (HMAC-SHA512 over amount + currency + order reference +
     * timestamp). Computing it here keeps `PayWayApiKey` out of the browser.
     *
     * @return array ['purchaseHash'=>string, 'timestamp'=>string, 'amount'=>string, 'currency'=>string]
     * @throws UnauthorizedHttpException when no bearer token / no driver profile
     * @throws BadRequestHttpException when the body is invalid
     */
    public function actionPrepareCheckout(): array
    {
        $this->requireDriver();

        $body = Yii::$app->request->getBodyParams();
        $deliveryId = (int) ($body['delivery_id'] ?? 0);
        $amount = (float) ($body['amount'] ?? 0);
        $currency = (string) ($body['currency'] ?? PaymentService::CURRENCY_USD);
        $orderReference = (string) ($body['order_reference'] ?? '');

        if ($deliveryId <= 0) {
            throw new BadRequestHttpException('delivery_id is required.');
        }
        $delivery = Delivery::findOne($deliveryId);
        if ($delivery === null) {
            throw new NotFoundHttpException('Delivery not found.');
        }
        if ($amount <= 0) {
            throw new BadRequestHttpException('amount must be greater than 0.');
        }
        if ($currency !== PaymentService::CURRENCY_USD) {
            throw new BadRequestHttpException('PayWay checkout requires USD.');
        }

        $apiKey = $this->payWayApiKey();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $canonical = 'amount=' . number_format($amount, 2, '.', '')
            . '&currency=' . $currency
            . '&order_reference=' . $orderReference
            . '&timestamp=' . $timestamp;
        $purchaseHash = hash_hmac('sha512', $canonical, $apiKey);

        return [
            'purchaseHash' => $purchaseHash,
            'timestamp' => $timestamp,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'orderReference' => $orderReference,
            'deliveryId' => $deliveryId,
            'paymentLink' => Yii::createObject(PayWayGatewayService::class)->paymentLink(),
        ];
    }

    /**
     * ABA PayWay webhook pushback (POST) + verification challenge (GET).
     *
     * The gateway posts payment status updates here; we verify via the
     * multi-layer service and mark the payment paid/failed accordingly.
     */
    public function actionCallback()
    {
        if (Yii::$app->request->isGet) {
            // GET challenge: echo back the challenge token for gateway handshake.
            return $this->asJson(['challenge' => Yii::$app->request->get('challenge', '')]);
        }

        $payload = Yii::$app->request->getBodyParams();
        $tranId = (string) ($payload['tran_id'] ?? $payload['transaction_id'] ?? '');
        $status = (string) ($payload['status'] ?? $payload['payment_status'] ?? '');

        $payment = Payment::find()->where(['payway_tran_id' => $tranId])->one();
        if ($payment === null) {
            Yii::warning('PayWay callback for unknown tran_id ' . $tranId, 'payway');
            return $this->asJson(['ack' => false, 'reason' => 'unknown tran_id'], 404);
        }

        $verified = false;
        if ($apiKey = $this->payWayApiKey()) {
            $canonical = 'tran_id=' . $tranId . '&status=' . $status;
            $expected = base64_encode(hash_hmac('sha512', $canonical, $apiKey, true));
            $provided = (string) ($payload['signature'] ?? $payload['hmac'] ?? '');
            $verified = $provided !== '' && hash_equals($expected, $provided);
        }

        $isPaid = strtoupper($status) === 'PAID';
        if ($verified && $isPaid) {
            $this->paymentService->markPaid($payment);
        } elseif ($verified) {
            $this->paymentService->markFailed($payment, 'webhook status ' . $status);
        }

        return $this->asJson(['ack' => true]);
    }

    /**
     * Run multi-layer verification for one payment (staff/driver initiated).
     */
    public function actionVerify(): array
    {
        $this->requireDriver();

        $body = Yii::$app->request->getBodyParams();
        $paymentId = (int) ($body['payment_id'] ?? 0);
        $payment = Payment::findOne($paymentId);
        if ($payment === null) {
            throw new NotFoundHttpException('Payment not found.');
        }

        $result = $this->paymentService->verifyPayment($payment);

        return [
            'payment_id' => (int) $payment->id,
            'delivery_id' => (int) $payment->delivery_id,
            'method' => $payment->payment_method,
            'status' => $payment->status,
            'verified' => $result['verified'],
            'paid' => $result['paid'],
            'layers' => $result['layers'],
        ];
    }

    /**
     * Request a refund (RSA-encrypted merchant_auth + HMAC-SHA512).
     */
    public function actionRefund(): array
    {
        $this->requireDriver();

        $body = Yii::$app->request->getBodyParams();
        $paymentId = (int) ($body['payment_id'] ?? 0);
        $amount = (float) ($body['amount'] ?? 0);
        $reason = (string) ($body['reason'] ?? '');

        $payment = Payment::findOne($paymentId);
        if ($payment === null) {
            throw new NotFoundHttpException('Payment not found.');
        }

        try {
            $outcome = $this->paymentService->refund($payment, $amount, $reason);
        } catch (InvalidCallException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        return [
            'payment_id' => (int) $payment->id,
            'outcome' => $outcome['outcome'],
            'refund_tran_id' => $outcome['tranId'],
            'raw' => $outcome['raw'],
        ];
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * The authenticated bearer user must hold an active driver profile.
     *
     * @return \common\models\Driver
     * @throws UnauthorizedHttpException
     */
    private function requireDriver(): \common\models\Driver
    {
        $session = $this->bearerSession();
        if ($session === null) {
            throw new UnauthorizedHttpException('Bearer token required.');
        }
        $user = $session->user;
        $driver = $user !== null ? \common\models\Driver::find()->where(['user_id' => $user->id])->one() : null;
        if ($driver === null || $driver->status !== \common\models\Driver::STATUS_ACTIVE) {
            throw new UnauthorizedHttpException('Only active drivers may call this endpoint.');
        }

        return $driver;
    }

    /**
     * PayWay gateway API key from system settings.
     */
    private function payWayApiKey(): string
    {
        // getValue() reads `setting_value`; a raw Query::scalar() would return
        // the row's `id` (first column) and silently "configure" a fake key.
        return (string) (\common\models\SystemSetting::getValue('payway_gateway_api_key') ?? '');
    }
}
