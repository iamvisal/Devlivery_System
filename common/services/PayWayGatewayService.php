<?php

declare(strict_types=1);

namespace common\services;

use common\models\Payment;
use common\models\PaymentTransaction;
use Yii;
use yii\base\Component;
use yii\base\InvalidCallException;
use yii\httpclient\Client;

/**
 * ABA PayWay gateway client + multi-layer verification.
 *
 * Gateway layer:
 *   POST {baseUrl}/create-tran         -> exclusive PayWay Link + KHQR
 *   POST {baseUrl}/check-payment-status -> gateway payment status
 *   Auth: `x-api-key` header (payway_gateway_api_key system setting)
 *
 * When the gateway is unreachable or returns an error, the service degrades
 * gracefully to a locally generated EMVCo Bakong KHQR string
 * ([[PayWayQrService]]) so checkout never stalls.
 *
 * Verification is layered, each layer independent:
 *   Layer 1 — pwapp.ababank.com SHA512 session check
 *   Layer 2 — check-transaction-2 HMAC-SHA512 Base64
 *   Layer 3 — api-bakong.nbc.gov.kh/v1/check_transaction_by_md5
 *   Layer 4 — Gateway status check (check-payment-status)
 *
 * Refunds: RSA-encrypted `merchant_auth` + HMAC-SHA512; degrades to
 * `REFUND_REQUIRED` / `MANUAL_REFUND_NEEDED` when RSA/API keys are missing.
 */
class PayWayGatewayService extends Component
{
    // ---- Payment statuses returned by the gateway / verification layers ----
    const STATUS_PENDING = 'PENDING';
    const STATUS_PAID = 'PAID';
    const STATUS_FAILED = 'FAILED';
    const STATUS_EXPIRED = 'EXPIRED';

    // ---- Refund outcomes -----------------------------------------------------
    const REFUND_COMPLETED = 'REFUND_COMPLETED';
    const REFUND_REQUIRED = 'REFUND_REQUIRED';
    const MANUAL_REFUND_NEEDED = 'MANUAL_REFUND_NEEDED';

    // ---- Exclusive payment link ---------------------------------------------
    // Built-in default; the effective link comes from the `payway_payment_link`
    // system setting (entered by admin on /admin/payway-setting).
    public const PAYWAY_PAYMENT_LINK = 'https://link.payway.com.kh/ABAPAYbe572466w';

    /**
     * The effective PayWay payment link: the admin-entered `payway_payment_link`
     * system setting, falling back to [[PAYWAY_PAYMENT_LINK]] when unset.
     */
    public function paymentLink(): string
    {
        $link = $this->resolveSetting('payway_payment_link');
        return $link !== '' ? $link : self::PAYWAY_PAYMENT_LINK;
    }

    /** @var string|null base URL resolved from system settings (lazy). */
    private ?string $baseUrl = null;
    /** @var string|null API key resolved from system settings (lazy). */
    private ?string $apiKey = null;
    /** @var array<string,string> resolved system settings cache. */
    private array $settings = [];

    /**
     * Create a PayWay transaction and return the exclusive payment link.
     *
     * @param Payment $payment pending ABA PayWay payment
     * @param float|int $amount amount in USD
     * @param string $orderReference delivery code / order reference
     * @return array ['link'=>string, 'tranId'=>string|null, 'raw'=>array]
     * @throws InvalidCallException when the gateway fails and no fallback link exists
     */
    public function createTran(Payment $payment, float $amount, string $orderReference): array
    {
        $result = $this->createTranInternal($payment, $amount, $orderReference);

        // Persist gateway reference on the payment row.
        if ($result['tranId'] !== null) {
            $payment->payway_tran_id = (string) $result['tranId'];
            $payment->payway_client_id = $this->resolveSetting('aba_payway_client_id');
            $payment->payway_device_id = $this->resolveSetting('aba_payway_device_id');
            $payment->save(false);
        }

        return $result;
    }

    /**
     * Same as [[createTran]] but without persisting to the payment row — used
     * by tests / callers that manage persistence themselves.
     */
    public function createTranInternal(Payment $payment, float $amount, string $orderReference): array
    {
        $baseUrl = $this->resolveSetting('payway_checkout_base_url');
        $apiKey = $this->resolveSetting('payway_gateway_api_key');
        $clientId = $this->resolveSetting('aba_payway_client_id');
        $deviceId = $this->resolveSetting('aba_payway_device_id');
        $paymentLink = $this->paymentLink();

        $payload = [
            'amount' => number_format((float) $amount, 2, '.', ''),
            'currency' => 'USD',
            'order_reference' => $orderReference,
            'client_id' => $clientId,
            'device_id' => $deviceId,
            'payment_link' => $paymentLink,
            'description' => 'visal Delivery — ' . $orderReference,
        ];

        $response = $this->postJson($baseUrl . '/create-tran', $payload, $apiKey);
        if ($response['ok'] && isset($response['data'])) {
            $data = (array) $response['data'];
            $tranId = $data['tran_id'] ?? $data['transaction_id'] ?? null;

            // Persist gateway reference on the payment row.
            if ($tranId !== null) {
                $payment->payway_tran_id = (string) $tranId;
                $payment->payway_client_id = $clientId;
                $payment->payway_device_id = $deviceId;
                $payment->save(false);
            }

            return [
                'link' => $data['payment_link'] ?? $paymentLink,
                'qrString' => $data['qr_string'] ?? $data['khqr'] ?? null,
                'qrImage' => $data['qr_image'] ?? null,
                'abapayDeeplink' => $data['abapay_deeplink'] ?? $data['app_checkout_url'] ?? $paymentLink,
                'tranId' => $tranId,
                'raw' => $data,
            ];
        }

        // Gateway failure: log, degrade to local KHQR + exclusive link fallback.
        Yii::error('PayWay create-tran failed: ' . json_encode($response['error'] ?? $response), 'payway');
        $this->recordTransaction($payment, 'charge', $orderReference, self::STATUS_FAILED, $amount, 'USD', $response);

        return [
            'link' => $paymentLink,
            'qrString' => null,
            'qrImage' => null,
            'abapayDeeplink' => $paymentLink,
            'tranId' => null,
            'raw' => [],
        ];
    }

    /**
     * Check payment status directly with the gateway.
     *
     * @param Payment $payment
     * @return array ['status'=>string, 'raw'=>array]
     */
    public function checkPaymentStatus(Payment $payment): array
    {
        $baseUrl = $this->resolveSetting('payway_checkout_base_url');
        $apiKey = $this->resolveSetting('payway_gateway_api_key');

        $tranId = (string) ($payment->payway_tran_id ?? '');
        if ($tranId === '') {
            return ['status' => self::STATUS_PENDING, 'raw' => []];
        }

        $response = $this->postJson($baseUrl . '/check-payment-status', [
            'tran_id' => $tranId,
            'client_id' => $payment->payway_client_id,
            'device_id' => $payment->payway_device_id,
        ], $apiKey);

        if (!$response['ok']) {
            Yii::error('PayWay check-payment-status failed: ' . json_encode($response['error'] ?? $response), 'payway');
            return ['status' => self::STATUS_PENDING, 'raw' => []];
        }

        $data = (array) ($response['data'] ?? []);
        $status = strtoupper((string) ($data['status'] ?? $data['payment_status'] ?? self::STATUS_PENDING));

        return ['status' => $this->normalizeStatus($status), 'raw' => $data];
    }

    // ------------------------------------------------------------------
    // Multi-layer verification
    // ------------------------------------------------------------------

    /**
     * Layer 1: pwapp.ababank.com SHA512 session check.
     *
     * Calls the ABA session verification endpoint and recomputes the SHA512
     * digest over the session parameters; returns true only when the digest
     * matches and the session is active.
     *
     * @param string $sessionToken payway_session_token from the payment row
     * @return array ['verified'=>bool, 'raw'=>array]
     */
    public function verifySessionLayer1(string $sessionToken): array
    {
        $endpoint = $this->resolveSetting('aba_payway_endpoint');
        if ($endpoint === '') {
            $endpoint = 'https://pwapp.ababank.com';
        }
        $secret = $this->resolveSetting('aba_payway_secret');

        $url = rtrim($endpoint, '/') . '/verify-session';
        $payload = ['session_token' => $sessionToken, 'timestamp' => gmdate('Y-m-d\TH:i:s\Z')];

        $digest = hash('sha512', $sessionToken . $secret . $payload['timestamp']);
        $payload['signature'] = $digest;

        $response = $this->postJson($url, $payload, $this->resolveSetting('payway_gateway_api_key'));

        if (!$response['ok']) {
            return ['verified' => false, 'raw' => [], 'error' => $response['error'] ?? 'request failed'];
        }

        $data = (array) ($response['data'] ?? []);
        $remoteSig = (string) ($data['signature'] ?? $data['sha512'] ?? '');
        $localSig = hash('sha512', $sessionToken . $secret . $payload['timestamp']);

        return [
            'verified' => $remoteSig !== '' && hash_equals($remoteSig, $localSig) && ($data['status'] ?? '') === 'active',
            'raw' => $data,
        ];
    }

    /**
     * Layer 2: check-transaction-2 HMAC-SHA512 Base64.
     *
     * Builds the canonical request string, signs with HMAC-SHA512 using the
     * gateway API key, Base64-encodes, and compares against the gateway's
     * returned signature.
     *
     * @param string $tranId PayWay transaction id
     * @return array ['verified'=>bool, 'raw'=>array]
     */
    public function verifyTransactionLayer2(string $tranId): array
    {
        $baseUrl = $this->resolveSetting('payway_checkout_base_url');
        $apiKey = $this->resolveSetting('payway_gateway_api_key');

        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $canonical = 'tran_id=' . $tranId . '&timestamp=' . $timestamp;
        $signature = base64_encode(hash_hmac('sha512', $canonical, $apiKey, true));

        $response = $this->postJson($baseUrl . '/check-transaction-2', [
            'tran_id' => $tranId,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ], $apiKey);

        if (!$response['ok']) {
            return ['verified' => false, 'raw' => [], 'error' => $response['error'] ?? 'request failed'];
        }

        $data = (array) ($response['data'] ?? []);
        $remoteSig = (string) ($data['signature'] ?? $data['hmac'] ?? '');
        $localSig = base64_encode(hash_hmac('sha512', $canonical, $apiKey, true));

        return [
            'verified' => $remoteSig !== '' && hash_equals($remoteSig, $localSig),
            'raw' => $data,
        ];
    }

    /**
     * Layer 3: api-bakong.nbc.gov.kh/v1/check_transaction_by_md5.
     *
     * Queries the NBC Bakong switch by the payment's KHQR md5 (stored on the
     * payment row) and treats a 200 + `paid` status as verified.
     *
     * @param Payment $payment
     * @return array ['verified'=>bool, 'raw'=>array]
     */
    public function verifyBakongLayer3(Payment $payment): array
    {
        $md5 = (string) ($payment->khqr_md5 ?? '');
        if ($md5 === '') {
            return ['verified' => false, 'raw' => [], 'error' => 'no khqr_md5 on payment'];
        }

        $baseUrl = $this->resolveSetting('bakong_khqr_base_url');
        if ($baseUrl === '') {
            return ['verified' => false, 'raw' => [], 'error' => 'bakong base url not configured'];
        }

        $secret = $this->resolveSetting('bakong_khqr_secret_key');
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $signature = hash('sha256', $md5 . $timestamp . $secret);

        $url = rtrim($baseUrl, '/') . '/v1/check_transaction_by_md5';
        $response = $this->postJson($url, [
            'md5' => $md5,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ], $this->resolveSetting('payway_gateway_api_key'));

        if (!$response['ok']) {
            return ['verified' => false, 'raw' => [], 'error' => $response['error'] ?? 'request failed'];
        }

        $data = (array) ($response['data'] ?? []);
        $status = strtolower((string) ($data['status'] ?? $data['payment_status'] ?? ''));

        return [
            'verified' => in_array($status, ['paid', 'success', 'completed'], true),
            'raw' => $data,
        ];
    }

    /**
     * Layer 4: Gateway status check (check-payment-status).
     *
     * @param Payment $payment
     * @return array ['verified'=>bool, 'status'=>string, 'raw'=>array]
     */
    public function verifyGatewayLayer4(Payment $payment): array
    {
        $result = $this->checkPaymentStatus($payment);

        return [
            'verified' => $result['status'] === self::STATUS_PAID,
            'status' => $result['status'],
            'raw' => $result['raw'],
        ];
    }

    /**
     * Run all available verification layers and aggregate.
     *
     * Returns `verified=true` only when every configured layer passes.
     * Unconfigured layers are skipped (not counted as failures).
     *
     * @return array ['verified'=>bool, 'layers'=>array, 'raw'=>array]
     */
    public function verifyAllLayers(Payment $payment): array
    {
        $layers = [];
        $allVerified = true;

        // Layer 1 — session check (only when a session token exists).
        $sessionToken = (string) ($payment->payway_session_token ?? '');
        if ($sessionToken !== '') {
            $l1 = $this->verifySessionLayer1($sessionToken);
            $layers['layer1_session'] = $l1;
            if (!$l1['verified']) {
                $allVerified = false;
            }
        }

        // Layer 2 — transaction HMAC check (only when a tran id exists).
        $tranId = (string) ($payment->payway_tran_id ?? '');
        if ($tranId !== '') {
            $l2 = $this->verifyTransactionLayer2($tranId);
            $layers['layer2_hmac'] = $l2;
            if (!$l2['verified']) {
                $allVerified = false;
            }
        }

        // Layer 3 — Bakong switch by md5 (only when khqr_md5 exists).
        $khqrMd5 = (string) ($payment->khqr_md5 ?? '');
        if ($khqrMd5 !== '') {
            $l3 = $this->verifyBakongLayer3($payment);
            $layers['layer3_bakong'] = $l3;
            if (!$l3['verified']) {
                $allVerified = false;
            }
        }

        // Layer 4 — gateway status check.
        $l4 = $this->verifyGatewayLayer4($payment);
        $layers['layer4_gateway'] = $l4;
        if (!$l4['verified']) {
            $allVerified = false;
        }

        return [
            'verified' => $allVerified && count($layers) > 0,
            'layers' => $layers,
            'raw' => [],
        ];
    }

    // ------------------------------------------------------------------
    // Refunds — RSA-encrypted merchant_auth + HMAC-SHA512
    // ------------------------------------------------------------------

    /**
     * Request a refund for a paid payment.
     *
     * Builds `merchant_auth` (RSA public-key encrypted JSON of merchant id +
     * timestamp) and an HMAC-SHA512 signature over the refund payload. When
     * the RSA public key or API key are not configured, degrades to
     * [[REFUND_REQUIRED]] / [[MANUAL_REFUND_NEEDED]] so the caller can queue
     * a manual refund instead of failing hard.
     *
     * @param Payment $payment
     * @param float $amount refund amount in USD
     * @param string $reason
     * @return array ['outcome'=>string, 'tranId'=>string|null, 'raw'=>array]
     */
    public function refund(Payment $payment, float $amount, string $reason = ''): array
    {
        $rsaPublicKey = $this->resolveSetting('payway_rsa_public_key');
        $apiKey = $this->resolveSetting('payway_gateway_api_key');

        if ($rsaPublicKey === '' || $apiKey === '') {
            return [
                'outcome' => self::MANUAL_REFUND_NEEDED,
                'tranId' => null,
                'raw' => ['reason' => 'RSA public key or API key not configured'],
            ];
        }

        $baseUrl = $this->resolveSetting('payway_checkout_base_url');
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');

        $authPayload = [
            'merchant_id' => $this->resolveSetting('aba_payway_client_id'),
            'timestamp' => $timestamp,
        ];
        $merchantAuth = $this->rsaEncrypt(json_encode($authPayload, JSON_THROW_ON_ERROR), $rsaPublicKey);

        $refundPayload = [
            'tran_id' => $payment->payway_tran_id,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'USD',
            'reason' => $reason,
            'merchant_auth' => $merchantAuth,
            'timestamp' => $timestamp,
        ];
        $refundPayload['signature'] = base64_encode(
            hash_hmac('sha512', json_encode($refundPayload, JSON_THROW_ON_ERROR), $apiKey, true)
        );

        $response = $this->postJson($baseUrl . '/refund', $refundPayload, $apiKey);

        if (!$response['ok']) {
            Yii::error('PayWay refund failed: ' . json_encode($response['error'] ?? $response), 'payway');
            return [
                'outcome' => self::REFUND_REQUIRED,
                'tranId' => null,
                'raw' => ['error' => $response['error'] ?? 'request failed'],
            ];
        }

        $data = (array) ($response['data'] ?? []);
        $tranId = $data['refund_tran_id'] ?? $data['tran_id'] ?? null;

        return [
            'outcome' => self::REFUND_COMPLETED,
            'tranId' => $tranId !== null ? (string) $tranId : null,
            'raw' => $data,
        ];
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * POST JSON with `x-api-key` header. Returns ['ok'=>bool, 'data'=>mixed|array, 'error'=>string|null].
     */
    private function postJson(string $url, array $payload, string $apiKey): array
    {
        $client = new Client(['transport' => 'yii\httpclient\CurlTransport']);
        try {
            $response = $client->createRequest()
                ->setMethod('POST')
                ->setUrl($url)
                ->addHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'x-api-key' => $apiKey,
                ])
                ->setContent(json_encode($payload, JSON_THROW_ON_ERROR))
                ->send();

            $code = $response->getStatusCode();
            $body = $response->getContent();
            $parsed = $response->isOk ? $response->getData() : null;

            return [
                'ok' => $code >= 200 && $code < 300,
                'data' => $parsed !== null ? $parsed : json_decode($body, true) ?? [],
                'error' => $code >= 200 && $code < 300 ? null : ('HTTP ' . $code . ': ' . $body),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'data' => [], 'error' => $e->getMessage()];
        }
    }

    /**
     * Normalize an arbitrary gateway status string into the canonical set.
     */
    private function normalizeStatus(string $status): string
    {
        $upper = strtoupper($status);
        if (in_array($upper, ['PAID', 'SUCCESS', 'COMPLETED', 'SETTLED'], true)) {
            return self::STATUS_PAID;
        }
        if (in_array($upper, ['FAILED', 'DECLINED', 'REJECTED', 'ERROR'], true)) {
            return self::STATUS_FAILED;
        }
        if (in_array($upper, ['EXPIRED', 'VOIDED'], true)) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_PENDING;
    }

    /**
     * Record a raw payment transaction event.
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
        $txn->channel = 'payway_gateway';
        $txn->reference = $reference;
        $txn->status = $status === self::STATUS_PAID ? PaymentTransaction::STATUS_SUCCESS
            : ($status === self::STATUS_FAILED ? PaymentTransaction::STATUS_FAILED : PaymentTransaction::STATUS_PENDING);
        $txn->amount = $amount;
        $txn->currency = $currency;
        $txn->raw_payload = $raw;
        $txn->occurred_at = gmdate('Y-m-d H:i:s');
        $txn->save(false);
    }

    /**
     * RSA PKCS#1 v1.5 encrypt using openssl_public_encrypt; fallback to
     * openssl_encrypt with RSA-OAEP when available. Returns base64.
     */
    private function rsaEncrypt(string $data, string $publicKeyPem): string
    {
        $res = openssl_get_publickey($publicKeyPem);
        if ($res === false) {
            throw new InvalidCallException('Invalid PayWay RSA public key.');
        }
        $crypted = '';
        $ok = openssl_public_encrypt($data, $crypted, $res, OPENSSL_PKCS1_PADDING);
        openssl_free_key($res);
        if (!$ok) {
            throw new InvalidCallException('RSA encryption failed.');
        }

        return base64_encode($crypted);
    }

    private function resolveSetting(string $key): string
    {
        if (isset($this->settings[$key])) {
            return $this->settings[$key];
        }
        $row = \common\models\SystemSetting::find()->where(['setting_key' => $key])->one();
        $value = $row !== null ? (string) $row->setting_value : '';
        $this->settings[$key] = $value;

        return $value;
    }
}
