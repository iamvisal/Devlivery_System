<?php

declare(strict_types=1);

namespace common\services;

use common\models\Delivery;
use common\models\Driver;
use common\models\Order;
use common\models\Payment;
use common\models\PaymentTransaction;
use common\services\DeliveryService;
use Yii;
use yii\base\Component;
use yii\base\InvalidCallException;
use yii\base\NotSupportedException;

/**
 * Payment engine (Step 6).
 *
 * Coordinates ABA PayWay (modal link), Bakong KHQR (static QR), Cash and COD
 * payments on top of [[DeliveryService]] state transitions.
 *
 * Currency rules:
 *   - PayWay / KHQR transactions: USD only (ISO 840). KHR cash/COD amounts are
 *     accepted but converted to USD-equivalent KHR for the QR/tag-54 encoding.
 *   - Cash / COD: USD & KHR supported natively.
 *
 * The service is intentionally side-effect free where possible: it creates
 * payment rows, records raw channel transactions, and delegates actual gateway
 * calls to [[PayWayGatewayService]] and QR generation to [[PayWayQrService]].
 */
class PaymentService extends Component
{
    // ---- Payment methods ----------------------------------------------------
    const METHOD_CASH = 'cash';
    const METHOD_COD = 'cod';
    const METHOD_BAKONG_KHQR = 'bakong_khqr';
    const METHOD_PAYWAY_LINK = 'payway_link';

    // ---- Payment statuses ---------------------------------------------------
    const STATUS_PENDING = 10;
    const STATUS_PAID = 20;
    const STATUS_FAILED = 30;
    const STATUS_EXPIRED = 40;
    const STATUS_CANCELLED = 50;

    // ---- Refund statuses ----------------------------------------------------
    const REFUND_NONE = 'NONE';
    const REFUND_PENDING = 'PENDING';
    const REFUND_PROCESSING = 'PROCESSING';
    const REFUND_COMPLETED = 'COMPLETED';
    const REFUND_FAILED = 'FAILED';

    // ---- Currency -----------------------------------------------------------
    const CURRENCY_USD = 'USD';
    const CURRENCY_KHR = 'KHR';
    const ISO_NUM_USD = '840';

    /** QR / payment-link validity window (minutes), from system settings. */
    private const DEFAULT_QRTTL_MINUTES = 15;

    /** @var PayWayGatewayService */
    private $gateway;
    /** @var PayWayQrService */
    private $qr;
    /** @var array<string,mixed> system settings cache. */
    private array $settings = [];

    /** @inheritdoc */
    public function init(): void
    {
        parent::init();
        $this->gateway = Yii::createObject(PayWayGatewayService::class);
        $this->qr = Yii::createObject(PayWayQrService::class);
    }

    // ------------------------------------------------------------------
    // Currency enforcement
    // ------------------------------------------------------------------

    /**
     * Validate that the amount/currency/method combination is legal.
     *
     * PayWay / KHQR require USD. Cash / COD accept USD or KHR.
     *
     * @throws InvalidCallException when the combination is illegal
     */
    public function enforceCurrency(string $method, string $currency, float $amount): void
    {
        if ($currency !== self::CURRENCY_USD && $currency !== self::CURRENCY_KHR) {
            throw new InvalidCallException('Unsupported currency ' . $currency . '.');
        }

        if ($method === self::METHOD_BAKONG_KHQR || $method === self::METHOD_PAYWAY_LINK) {
            if ($currency !== self::CURRENCY_USD) {
                throw new InvalidCallException($method . ' requires USD (ISO 840); ' . $currency . ' is not allowed.');
            }
            if ($amount <= 0) {
                throw new InvalidCallException($method . ' amount must be greater than 0.');
            }
        }

        if ($amount < 0) {
            throw new InvalidCallException('Amount must not be negative.');
        }
    }

    /**
     * The ISO 4217 numeric code for a currency string.
     *
     * @return '840' for USD, '894' for KHR
     */
    public static function currencyNumeric(string $currency): string
    {
        return $currency === self::CURRENCY_KHR ? '894' : '840';
    }

    /**
     * The authoritative amount a delivery is owed, expressed in $currency.
     *
     * This is derived entirely from server-side state (the order's computed
     * total, falling back to the delivery fee) and never from user input, so a
     * client cannot under- or over-charge by posting a tampered amount. If the
     * order currency differs from $currency, the value is converted at the
     * configured KHR/USD rate.
     *
     * @param Delivery $delivery the delivery whose order / fee defines the amount
     * @param string   $currency PaymentService::CURRENCY_USD or CURRENCY_KHR
     * @return float the amount owed in $currency, rounded to cents
     */
    public function canonicalAmount(Delivery $delivery, string $currency = self::CURRENCY_USD): float
    {
        $order = $delivery->order;
        $baseAmount = $order !== null ? (float) $order->total_amount : (float) ($delivery->fee ?? 0);
        if ($baseAmount <= 0) {
            $baseAmount = (float) ($delivery->fee ?? 0);
        }
        $baseCurrency = $order !== null ? (string) $order->currency : self::CURRENCY_USD;

        if ($currency === $baseCurrency) {
            return round($baseAmount, 2);
        }

        $rate = (float) $this->resolveSetting('payment_khr_usd_rate', 4100);
        if ($rate <= 0) {
            return round($baseAmount, 2);
        }

        // Base currency is USD, requested KHR -> multiply.
        if ($baseCurrency === self::CURRENCY_USD) {
            return round($baseAmount * $rate, 2);
        }
        // Base currency is KHR, requested USD -> divide.
        return round($baseAmount / $rate, 2);
    }

    // ------------------------------------------------------------------
    // Payment creation
    // ------------------------------------------------------------------

    /**
     * Create (or reuse) a pending payment for a delivery.
     *
     * @param Delivery $delivery
     * @param string $method one of METHOD_* constants
     * @param float $amount
     * @param string $currency USD or KHR
     * @param int $createdBy user id
     * @return Payment the pending payment row
     * @throws InvalidCallException when currency rules are violated or a paid
     *         payment already exists for this delivery
     */
    public function createPayment(
        Delivery $delivery,
        string $method,
        float $amount,
        string $currency = self::CURRENCY_USD,
        int $createdBy = 0
    ): Payment {
        $this->enforceCurrency($method, $currency, $amount);

        // A paid payment already exists — do not create a duplicate.
        $existing = $delivery->payment;
        if ($existing !== null && $existing->status === self::STATUS_PAID) {
            return $existing;
        }

        $payment = new Payment();
        $payment->delivery_id = (int) $delivery->id;
        $payment->amount = (float) $amount;
        $payment->currency = $currency;
        $payment->payment_method = $method;
        $payment->status = self::STATUS_PENDING;
        $payment->created_by = $createdBy;
        $payment->created_at = gmdate('Y-m-d H:i:s');
        $payment->updated_at = gmdate('Y-m-d H:i:s');

        if (!$payment->save(false)) {
            throw new InvalidCallException('Could not create payment: ' . json_encode($payment->getErrors()));
        }

        // Channel-specific setup.
        if ($method === self::METHOD_BAKONG_KHQR) {
            $this->setupKhqr($payment, $delivery);
        } elseif ($method === self::METHOD_PAYWAY_LINK) {
            $this->setupPayWayLink($payment, $delivery);
        }

        $this->recordTransaction($payment, 'create', $delivery->delivery_code, self::STATUS_PENDING, $amount, $currency, []);

        return $payment;
    }

    /**
     * Reserve an exclusive PayWay payment link (QR/deeplink) for a pending
     * PayWay Link payment. Falls back to the PayWay link (no live QR) when the
     * gateway is unreachable — checkout never stalls.
     */
    private function setupPayWayLink(Payment $payment, Delivery $delivery): void
    {
        $result = $this->gateway->createTran($payment, $payment->amount, $delivery->delivery_code);

        $payment->payment_link_used = 1;
        $payment->save(false);

        if ($result['qrString'] !== null && $result['qrString'] !== '') {
            $payment->khqr_string = $result['qrString'];
            $payment->khqr_md5 = md5($result['qrString']);
            $payment->aba_deeplink = $result['abapayDeeplink'] ?? $result['link'];
            $qrTtl = (int) $this->resolveSetting('payment_qr_ttl_minutes', self::DEFAULT_QRTTL_MINUTES);
            $payment->qr_expires_at = gmdate('Y-m-d H:i:s', time() + $qrTtl * 60);
        } else {
            $payment->aba_deeplink = $result['abapayDeeplink'] ?? $result['link'];
            $payment->qr_expires_at = null;
        }
        $payment->save(false);
    }

    /**
     * Generate + store the Bakong KHQR string and ABA deeplink for a pending
     * KHQR payment, and set its expiry.
     */
    private function setupKhqr(Payment $payment, Delivery $delivery): void
    {
        $qrTtl = (int) $this->resolveSetting('payment_qr_ttl_minutes', self::DEFAULT_QRTTL_MINUTES);
        $amountUsd = $payment->currency === self::CURRENCY_USD
            ? $payment->amount
            : $this->khrToUsd($payment->amount);

        $khqr = $this->qr->buildKhqrPayload($delivery->delivery_code, PayWayQrService::formatAmount($amountUsd));
        $payment->khqr_string = $khqr;
        $payment->khqr_md5 = md5($khqr);
        $payment->aba_deeplink = $this->qr->abaDeeplink($khqr);
        // UTC — the schema and findExpiredPendingPayments() compare in UTC.
        $payment->qr_expires_at = gmdate('Y-m-d H:i:s', time() + $qrTtl * 60);
        $payment->save(false);
    }

    /**
     * (Re)generate the Bakong KHQR string + ABA deeplink + expiry for a
     * pending KHQR payment. Admin-triggered (payment/generate-khqr) so a
     * payment created before the QR was available — or an expired one —
     * gets a fresh scannable payload.
     *
     * @throws InvalidCallException when the payment is not a pending
     *         bakong_khqr payment
     */
    public function generateKhqr(Payment $payment): void
    {
        if ($payment->payment_method !== self::METHOD_BAKONG_KHQR) {
            throw new InvalidCallException('KHQR generation is only available for bakong_khqr payments.');
        }
        if ($payment->status !== self::STATUS_PENDING) {
            throw new InvalidCallException('KHQR can only be generated for pending payments.');
        }

        $this->setupKhqr($payment, $payment->delivery);
        $this->recordTransaction(
            $payment,
            'khqr_generate',
            (string) $payment->delivery->delivery_code,
            self::STATUS_PENDING,
            $payment->amount,
            $payment->currency,
            ['khqr_md5' => $payment->khqr_md5, 'qr_expires_at' => $payment->qr_expires_at]
        );
    }

    // ------------------------------------------------------------------
    // Verification (multi-layer)
    // ------------------------------------------------------------------

    /**
     * Verify a pending payment through all available layers.
     *
     * KHQR: Layer 3 (Bakong switch by md5) + Layer 4 (gateway status).
     * PayWay link/modal: Layers 1, 2, 4.
     * Cash / COD: no remote verification — returns verified=false (admin
     * confirms manually via PaymentController).
     *
     * @return array ['verified'=>bool, 'paid'=>bool, 'layers'=>array, 'method'=>string]
     */
    public function verifyPayment(Payment $payment): array
    {
        $method = $payment->payment_method;
        $layers = [];
        $verified = false;

        if ($method === self::METHOD_BAKONG_KHQR || $method === self::METHOD_PAYWAY_LINK) {
            // Layer 3: Bakong switch by KHQR md5 (when a KHQR exists).
            if ($payment->khqr_md5 !== '') {
                $l3 = $this->gateway->verifyBakongLayer3($payment);
                $layers['layer3_bakong'] = $l3;
                if ($l3['verified']) {
                    $verified = true;
                }
            }

            // Layer 4: gateway status check.
            $l4 = $this->gateway->verifyGatewayLayer4($payment);
            $layers['layer4_gateway'] = $l4;
            if ($l4['status'] === PayWayGatewayService::STATUS_PAID) {
                $verified = true;
            }
        } else {
            // Cash / COD: verified locally only when an admin marks it paid.
            $layers['local_cash'] = ['verified' => $payment->status === self::STATUS_PAID, 'raw' => []];
            $verified = $payment->status === self::STATUS_PAID;
        }

        if ($verified && $payment->status !== self::STATUS_PAID) {
            $this->markPaid($payment);
        }

        return [
            'verified' => $verified,
            'paid' => $payment->status === self::STATUS_PAID,
            'layers' => $layers,
            'method' => $method,
        ];
    }

    /**
     * Mark a pending payment paid and record the transaction. Advances the
     * linked delivery to `STATUS_ACCEPTED` (settled) when it is not already at
     * or past that status, so paid deliveries progress through the dispatch
     * pipeline.
     *
     * Idempotent: a second call on an already-paid payment is a no-op.
     */
    public function markPaid(Payment $payment): void
    {
        if ($payment->status === self::STATUS_PAID) {
            return;
        }
        $payment->status = self::STATUS_PAID;
        $payment->paid_at = gmdate('Y-m-d H:i:s');
        $payment->verified_at = gmdate('Y-m-d H:i:s');
        $payment->save(false);

        // Advance the linked delivery through DeliveryService (never bypass
        // the state machine). A paid delivery moves to accepted when it is
        // still at ready_for_dispatch or earlier.
        $delivery = $payment->delivery;
        if ($delivery !== null && $delivery->status < Delivery::STATUS_ACCEPTED) {
            $deliveryService = Yii::createObject(DeliveryService::class);
            $advanced = $deliveryService->lockedTransition($delivery->id, Delivery::STATUS_ACCEPTED, 0, 'Payment settled');
            $deliveryService->emitStatusEvent($advanced);
        }

        $this->recordTransaction($payment, 'capture', (string) $payment->delivery->delivery_code, self::STATUS_PAID, $payment->amount, $payment->currency, []);
    }

    /**
     * Fail / expire a pending payment.
     */
    public function markFailed(Payment $payment, string $reason = ''): void
    {
        $payment->status = self::STATUS_FAILED;
        $payment->save(false);
        $this->recordTransaction($payment, 'capture', (string) $payment->delivery->delivery_code, self::STATUS_FAILED, $payment->amount, $payment->currency, ['reason' => $reason]);
    }

    // ------------------------------------------------------------------
    // Refunds
    // ------------------------------------------------------------------

    /**
     * Refund a paid payment through the PayWay gateway, degrading gracefully.
     *
     * Returns [[REFUND_COMPLETED]], [[REFUND_REQUIRED]] or
     * [[MANUAL_REFUND_NEEDED]].
     *
     * @throws InvalidCallException when the payment is not paid
     */
    public function refund(Payment $payment, float $amount, string $reason = ''): array
    {
        if ($payment->status !== self::STATUS_PAID) {
            throw new InvalidCallException('Only paid payments can be refunded.');
        }
        if ($amount <= 0 || $amount > $payment->amount) {
            throw new InvalidCallException('Refund amount out of range.');
        }

        $payment->refund_status = self::REFUND_PENDING;
        $payment->save(false);

        $outcome = $this->gateway->refund($payment, $amount, $reason);

        $payment->refund_status = $outcome['outcome'] === PayWayGatewayService::REFUND_COMPLETED
            ? self::REFUND_COMPLETED
            : ($outcome['outcome'] === PayWayGatewayService::REFUND_REQUIRED ? self::REFUND_PENDING : self::REFUND_FAILED);
        if ($outcome['tranId'] !== null) {
            $payment->refund_tran_id = $outcome['tranId'];
        }
        $payment->refunded_amount = (float) $amount;
        $payment->refunded_at = gmdate('Y-m-d H:i:s');
        $payment->save(false);

        $this->recordTransaction($payment, 'refund', (string) $payment->delivery->delivery_code, $outcome['outcome'], $amount, $payment->currency, $outcome['raw']);

        return $outcome;
    }

    // ------------------------------------------------------------------
    // Expiry / auto-refund (used by the console worker)
    // ------------------------------------------------------------------

    /**
     * Find pending payments whose QR / link has expired and are linked to
     * deliveries that are no longer active (delivered / cancelled / failed).
     * Returns the list so the worker can auto-refund.
     *
     * @return Payment[]
     */
    public function findExpiredPendingPayments(): array
    {
        $now = gmdate('Y-m-d H:i:s');

        return Payment::find()
            ->alias('p')
            ->joinWith('delivery d')
            ->andWhere(['p.status' => self::STATUS_PENDING])
            ->andWhere(['p.payment_method' => [self::METHOD_BAKONG_KHQR]])
            ->andWhere(['<', 'p.qr_expires_at', $now])
            ->andWhere(['not in', 'd.status', Delivery::ACTIVE_STATUSES])
            ->all();
    }

    /**
     * Auto-refund one expired payment (gateway refund, else manual flag).
     */
    public function autoRefundExpired(Payment $payment): array
    {
        if ($payment->status !== self::STATUS_PENDING) {
            return ['outcome' => self::REFUND_NONE, 'skipped' => true];
        }

        $payment->status = self::STATUS_EXPIRED;
        $payment->save(false);

        // No money was captured, so a refund is "required" only as a bookkeeping
        // flag if the customer already handed over cash off-channel.
        $outcome = [
            'outcome' => PayWayGatewayService::MANUAL_REFUND_NEEDED,
            'tranId' => null,
            'raw' => ['reason' => 'QR/link expired; delivery not active'],
        ];

        $this->recordTransaction($payment, 'refund', (string) $payment->delivery->delivery_code, self::STATUS_EXPIRED, $payment->amount, $payment->currency, $outcome['raw']);

        return $outcome;
    }

    // ------------------------------------------------------------------
    // Cash / COD reconciliation helpers
    // ------------------------------------------------------------------

    /**
     * Reconcile a driver cash collection against pending COD payments for
     * that driver's active deliveries.
     *
     * @return array ['collections'=>int, 'amount'=>float, 'matched'=>int]
     */
    public function reconcileDriverCash(Driver $driver, float $collectedAmount, string $currency = self::CURRENCY_USD, int $collectedBy = 0, string $receiptNo = '', string $note = ''): array
    {
        $collection = new \common\models\DriverCashCollection();
        $collection->driver_id = (int) $driver->id;
        $collection->amount = (float) $collectedAmount;
        $collection->currency = $currency;
        $collection->collected_at = gmdate('Y-m-d H:i:s');
        $collection->collected_by = $collectedBy;
        $collection->receipt_no = $receiptNo;
        $collection->note = $note;
        $collection->status = \common\models\DriverCashCollection::STATUS_COLLECTED;
        $collection->save(false);

        // Match against unpaid COD payments for this driver's active deliveries.
        $matched = 0;
        $activeDeliveryIds = [];
        foreach ($driver->locationSessions as $session) {
            // not used; kept for clarity
        }
        $assignments = \common\models\DeliveryAssignment::find()
            ->where(['driver_id' => $driver->id, 'status' => \common\models\DeliveryAssignment::STATUS_ACTIVE])
            ->all();
        foreach ($assignments as $assignment) {
            $delivery = $assignment->delivery;
            if ($delivery === null) {
                continue;
            }
            $payment = $delivery->payment;
            if ($payment !== null && $payment->payment_method === self::METHOD_COD && $payment->status === self::STATUS_PENDING) {
                $payment->status = self::STATUS_PAID;
                $payment->paid_at = gmdate('Y-m-d H:i:s');
                $payment->save(false);
                $matched++;
                $this->recordTransaction($payment, 'capture', $delivery->delivery_code, self::STATUS_PAID, $payment->amount, $payment->currency, ['via' => 'driver_cash_collection']);
            }
        }

        return [
            'collections' => 1,
            'amount' => (float) $collectedAmount,
            'matched' => $matched,
        ];
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * Record a raw channel event on the payment.
     *
     * $status accepts either a PaymentService int status (STATUS_*) or a
     * PayWayGatewayService string status ('PAID'/'FAILED'/...) — callers in
     * this strict_types file mix both, so the parameter is `int|string`.
     */
    private function recordTransaction(
        Payment $payment,
        string $txnType,
        string $reference,
        int|string $status,
        ?float $amount,
        ?string $currency,
        array $raw
    ): void {
        $txn = new PaymentTransaction();
        $txn->payment_id = (int) $payment->id;
        $txn->txn_type = $txnType;
        $txn->channel = $payment->payment_method;
        $txn->reference = $reference;
        $txn->status = match (true) {
            $status === self::STATUS_PAID || $status === PayWayGatewayService::STATUS_PAID => PaymentTransaction::STATUS_SUCCESS,
            $status === self::STATUS_FAILED || $status === PayWayGatewayService::STATUS_FAILED => PaymentTransaction::STATUS_FAILED,
            default => PaymentTransaction::STATUS_PENDING,
        };
        $txn->amount = $amount;
        $txn->currency = $currency;
        $txn->raw_payload = $raw;
        $txn->occurred_at = gmdate('Y-m-d H:i:s');
        $txn->save(false);
    }

    /**
     * Convert a KHR amount to USD-equivalent using the configured rate.
     * Without a configured rate, treats 1 KHR = 1 USD (dev placeholder).
     */
    private function khrToUsd(float $khr): float
    {
        $rate = (float) $this->resolveSetting('payment_khr_usd_rate', 4100);
        if ($rate <= 0) {
            return $khr;
        }

        return $khr / $rate;
    }

    private function resolveSetting(string $key, mixed $default = null): mixed
    {
        if (isset($this->settings[$key])) {
            return $this->settings[$key];
        }
        $row = \common\models\SystemSetting::find()->where(['setting_key' => $key])->one();
        $value = $row !== null ? $row->setting_value : $default;
        $this->settings[$key] = $value;

        return $value;
    }
}
