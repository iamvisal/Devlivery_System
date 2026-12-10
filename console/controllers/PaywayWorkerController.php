<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\Payment;
use common\models\PaymentTransaction;
use common\services\PaymentService;
use common\services\PayWayGatewayService;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Console worker for PayWay / Bakong payment maintenance (Step 6).
 *
 *   yii payway-worker/poll-pending        poll active pending QR / PayWay
 *                                           payments and verify them via the
 *                                           multi-layer service
 *   yii payway-worker/auto-refund-expired auto-refund (or flag) payments
 *                                           whose QR/link expired on a
 *                                           non-active delivery
 *
 * Intended to be run on a cron schedule (e.g. every 5 minutes).
 */
class PaywayWorkerController extends Controller
{
    /** @var PaymentService */
    private $paymentService;

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();
        $this->paymentService = Yii::createObject(PaymentService::class);
    }

    /**
     * Poll all active pending payments and verify them.
     *
     * "Active" = linked to a delivery still in ACTIVE_STATUSES (not yet
     * delivered/cancelled/failed), so we don't keep re-checking closed
     * deliveries forever.
     */
    public function actionPollPending(): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $query = Payment::find()
            ->alias('p')
            ->joinWith('delivery d')
            ->andWhere(['p.status' => Payment::STATUS_PENDING])
            ->andWhere(['p.payment_method' => [
                Payment::METHOD_BAKONG_KHQR,
                Payment::METHOD_ABA_PAYWAY_MODAL,
                Payment::METHOD_ABA_PAYWAY_LINK,
            ]])
            ->andWhere(['in', 'd.status', \common\models\Delivery::ACTIVE_STATUSES]);

        $count = 0;
        $verified = 0;
        foreach ($query->all() as $payment) {
            $count++;
            $result = $this->paymentService->verifyPayment($payment);
            if ($result['paid']) {
                $verified++;
                $this->stdout("Payment #{$payment->id} (delivery #{$payment->delivery_id}) verified PAID via {$result['method']}\n", \yii\helpers\Console::FG_GREEN);
            }
        }

        $this->stdout("Polled $count pending payment(s); $verified newly paid.\n");
        return ExitCode::OK;
    }

    /**
     * Auto-refund / flag payments whose QR or link expired while the linked
     * delivery is no longer active.
     */
    public function actionAutoRefundExpired(): int
    {
        $expired = $this->paymentService->findExpiredPendingPayments();
        $refunded = 0;
        $flagged = 0;

        foreach ($expired as $payment) {
            $outcome = $this->paymentService->autoRefundExpired($payment);
            $payment->status = Payment::STATUS_EXPIRED;
            $payment->save(false);

            if ($outcome['outcome'] === PayWayGatewayService::REFUND_COMPLETED) {
                $refunded++;
                $this->stdout("Expired payment #{$payment->id}: refunded (tran {$outcome['tranId']})\n", \yii\helpers\Console::FG_GREEN);
            } else {
                $flagged++;
                $this->stdout("Expired payment #{$payment->id}: marked EXPIRED / manual refund needed\n", \yii\helpers\Console::FG_YELLOW);
            }

            $this->recordTransaction($payment, 'expire', (string) $payment->delivery->delivery_code, Payment::STATUS_EXPIRED, $payment->amount, $payment->currency, $outcome['raw'] ?? []);
        }

        $this->stdout("Expired pending payments handled: " . count($expired) . " (refunded $refunded, flagged $flagged).\n");

        return ExitCode::OK;
    }

    /**
     * Record one raw transaction event on the payment.
     */
    private function recordTransaction(
        Payment $payment,
        string $txnType,
        string $reference,
        string $status,
        ?float $amount,
        ?string $currency,
        array $raw
    ): void {
        $txn = new PaymentTransaction();
        $txn->payment_id = (int) $payment->id;
        $txn->txn_type = $txnType;
        $txn->channel = $payment->payment_method;
        $txn->reference = $reference;
        $txn->status = $status === PayWayGatewayService::STATUS_PAID ? PaymentTransaction::STATUS_SUCCESS
            : ($status === PayWayGatewayService::STATUS_FAILED ? PaymentTransaction::STATUS_FAILED : PaymentTransaction::STATUS_PENDING);
        $txn->amount = $amount;
        $txn->currency = $currency;
        $txn->raw_payload = $raw;
        $txn->occurred_at = gmdate('Y-m-d H:i:s');
        $txn->save(false);
    }
}
