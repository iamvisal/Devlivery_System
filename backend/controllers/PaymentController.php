<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Delivery;
use common\models\Payment;
use common\models\PaymentTransaction;
use common\services\PaymentService;
use Yii;
use yii\bootstrap5\ActiveForm;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Admin payment management + cash/COD reconciliation (Step 6).
 *
 * - List / view payments with status + method + currency.
 * - Mark a payment paid / failed (manual confirmation for cash & COD).
 * - Refund a paid payment via the PayWay gateway (degrades to manual flag).
 * - Verify a payment through the multi-layer service.
 */
class PaymentController extends Controller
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
                        'roles' => ['managePayments'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'mark-paid' => ['post'],
                    'mark-failed' => ['post'],
                    'refund' => ['post'],
                    'verify' => ['post'],
                    'generate-khqr' => ['post'],
                ],
            ],
        ];
    }

    /**
     * List payments (newest first), optionally filtered by method/status.
     */
    public function actionIndex()
    {
        $query = Payment::find()
            ->alias('p')
            ->joinWith('delivery d')
            ->orderBy(['p.created_at' => SORT_DESC]);

        $method = (string) Yii::$app->request->get('method', '');
        $status = (string) Yii::$app->request->get('status', '');
        if ($method !== '') {
            $query->andWhere(['p.payment_method' => $method]);
        }
        if ($status !== '') {
            $query->andWhere(['p.status' => (int) $status]);
        }

        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
        ]);

        return $this->render('index', [
            'provider' => $provider,
            'methods' => [
                Payment::METHOD_COD => 'COD',
                Payment::METHOD_BAKONG_KHQR => 'Bakong KHQR',
            ],
            'statuses' => Payment::STATUS_MAP,
            'methodFilter' => $method,
            'statusFilter' => $status,
        ]);
    }

    /**
     * View one payment with its raw transaction history.
     */
    public function actionView(int $id)
    {
        $payment = $this->findModel($id);

        $txnProvider = new ActiveDataProvider([
            'query' => $payment->getTransactions()->orderBy(['occurred_at' => SORT_DESC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        $gateway = Yii::createObject(\common\services\PayWayGatewayService::class);
        // Note: use the model's own helper — a raw Query::scalar() returns the
        // first table column (`id`), not `setting_value`.
        $merchantCode = (string) (\common\models\SystemSetting::getValue('bakong_khqr_merchant_code') ?? '');

        return $this->render('view', [
            'payment' => $payment,
            'txnProvider' => $txnProvider,
            'paywayLink' => $gateway->paymentLink(),
            'merchantCodeConfigured' => $merchantCode !== '',
        ]);
    }

    /**
     * (Re)generate the Bakong KHQR string + ABA deeplink for a pending KHQR
     * payment (admin action — the QR may have been missed at creation time,
     * e.g. the merchant code was configured afterwards).
     */
    public function actionGenerateKhqr(int $id)
    {
        $payment = $this->findModel($id);
        try {
            $this->paymentService->generateKhqr($payment);
            Yii::$app->session->setFlash('success', 'KHQR generated for payment #' . $payment->id . ' — ABA deeplink ready to share.');
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'KHQR generation failed: ' . $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Manually mark a payment paid (cash / COD reconciliation).
     */
    public function actionMarkPaid(int $id)
    {
        $payment = $this->findModel($id);
        try {
            $this->paymentService->markPaid($payment);
            Yii::$app->session->setFlash('success', 'Payment marked paid.');
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Mark a payment failed.
     */
    public function actionMarkFailed(int $id)
    {
        $payment = $this->findModel($id);
        $reason = Yii::$app->request->post('reason', 'Marked failed by admin.');
        try {
            $this->paymentService->markFailed($payment, $reason);
            Yii::$app->session->setFlash('success', 'Payment marked failed.');
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Verify a payment through the multi-layer service (AJAX).
     */
    public function actionVerify(int $id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $payment = $this->findModel($id);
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

    /**
     * Refund a paid payment via the PayWay gateway.
     */
    public function actionRefund(int $id)
    {
        $payment = $this->findModel($id);
        $amount = (float) (Yii::$app->request->post('amount') ?? $payment->amount);
        $reason = (string) (Yii::$app->request->post('reason') ?? '');

        try {
            $outcome = $this->paymentService->refund($payment, $amount, $reason);
            $label = $outcome['outcome'] === PaymentService::REFUND_COMPLETED
                ? 'Refund completed.'
                : ($outcome['outcome'] === PaymentService::REFUND_REQUIRED ? 'Refund required (manual).' : 'Manual refund needed.');
            Yii::$app->session->setFlash('success', $label);
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    protected function findModel(int $id): Payment
    {
        $model = Payment::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Payment not found.');
        }

        return $model;
    }
}
