<?php

declare(strict_types=1);

namespace common\services;

use common\models\Payment;
use Yii;
use yii\base\Component;
use yii\base\InvalidCallException;

/**
 * Bakong KHQR generator (EMVCo-compatible TLV).
 *
 * Builds a KHM (Cambodia national) QR payload for the Bakong / ABA PayWay
 * ecosystem. Encoding follows EMVCo QR Code Specification v2.6 with the KHM
 * merchant account identifier:
 *
 *   Tag 00  = Payload Format Indicator ("01")
 *   Tag 01  = Point of Initiation Method ("11" = static, "12" = dynamic)
 *   Tag 30  = Merchant Account Information (sub-TLVs)
 *     Tag 00 = Globally Unique Identifier ("A000000727" = Bakong)
 *     Tag 01 = Merchant Account Information sub-payload
 *   Tag 52  = Merchant Category Code ("5411")
 *   Tag 53  = Transaction Currency ("840" = USD)
 *   Tag 54  = Transaction Amount
 *   Tag 58  = Country Code ("KH")
 *   Tag 59  = Merchant Name
 *   Tag 60  = Merchant City
 *   Tag 62  = Additional Data (sub-TLVs)
 *     Tag 01 = Bill Number / Delivery Code
 *   Tag 99  = CRC16 placeholder ("1304" = CRC-16/CCITT-FALSE)
 *   Tag 63  = CRC16 (4 hex chars)
 *
 * All amounts are denominated in USD. USD & KHR cash/COD amounts are accepted
 * elsewhere; the QR itself always carries USD (tag 53 = 840).
 *
 * @link https://nationalbank.gov.kh/docs/QR/Bakong_KHQR_Specification.pdf
 */
class PayWayQrService extends Component
{
    const PAYMENT_METHOD_KHQR = 'bakong_khqr';

    const CURRENCY_USD = 'USD';
    const CURRENCY_KHR = 'KHR';
    const ISO_NUM_USD = '840';
    const ISO_NUM_KHR = '894';

    // Bakong GUID per EMVCo Tag 30 sub-TLV 00.
    private const BAKONG_GUID = 'A000000727';

    // Dev fallback used only when `bakong_khqr_merchant_code` is not
    // configured yet, so checkout never stalls on an unset setting.
    // Configure the real merchant code on /admin/payway-setting.
    public const FALLBACK_MERCHANT_CODE = 'A000000727';

    // Merchant category code: transportation / delivery.
    private const MCC = '5411';

    private const CURRENCY_NUMERIC = [
        self::CURRENCY_USD => self::ISO_NUM_USD,
        self::CURRENCY_KHR => self::ISO_NUM_KHR,
    ];

    /** @var string Bakong merchant code override; empty = read system_settings. */
    public $merchantCode = '';
    /** @var string Merchant name printed on the receipt. */
    public $merchantName = 'visal Delivery';
    /** @var string Merchant city (Phnom Penh). */
    public $merchantCity = 'PHNOM PENH';
    /** @var string Country code. */
    public $countryCode = 'KH';

    /** @var array<string,array<string,mixed>> cached system settings (key => value). */
    private array $settings = [];

    /**
     * Compose a Bakong KHQR string for one pending payment.
     *
     * @param Payment $payment pending bakong_khqr payment
     * @param string $transactionCurrencyAmount amount (USD) formatted with up to
     *        2 decimals; tag 53 is hard-coded to 840 (USD)
     * @return string the complete KHQR payload ending with tag 63 CRC16
     * @throws InvalidCallException when required fields are missing
     */
    public function generateKHQR(Payment $payment, string $transactionCurrencyAmount): string
    {
        $delivery = $payment->delivery;
        if ($delivery === null) {
            throw new InvalidCallException('Payment is not linked to a delivery.');
        }

        return $this->buildKhqrPayload((string) $delivery->delivery_code, $transactionCurrencyAmount);
    }

    /**
     * Build a Bakong KHQR payload from a delivery code and amount (no DB).
     *
     * Useful for tests and for callers that already have the delivery code.
     * Tag 53 is hard-coded to 840 (USD); the amount is always USD-denominated.
     *
     * @param string $deliveryCode bill number / delivery code (Tag 62 sub-TLV 01)
     * @param string $transactionCurrencyAmount amount (USD) for tag 54
     * @return string the complete KHQR payload ending with tag 63 CRC16
     */
    public function buildKhqrPayload(string $deliveryCode, string $transactionCurrencyAmount): string
    {
        $merchantCode = $this->merchantCode !== ''
            ? $this->merchantCode
            : $this->resolveSetting('bakong_khqr_merchant_code');
        if ($merchantCode === '') {
            // Graceful degradation (same policy as the gateway service): never
            // stall checkout on an unset setting. The QR is built with the
            // fallback Bakong identifier; the real merchant code should be set
            // on /admin/payway-setting (bakong_khqr_merchant_code).
            Yii::warning('bakong_khqr_merchant_code is not configured; KHQR generated with fallback ' . self::FALLBACK_MERCHANT_CODE, 'payway');
            $merchantCode = self::FALLBACK_MERCHANT_CODE;
        }

        $merchantName = $this->merchantName;
        $merchantCity = $this->merchantCity;

        // Tag 30 Merchant Account Information: the *value* of tag 30 is the
        // concatenation of its sub-TLVs — Bakong GUID (00) + merchant account
        // id (01). The loop below adds the outer tag + length, so pass the
        // raw sub-TLV content here (NOT a `30xx...`-prefixed string).
        $sub30 = $this->tlv('00', self::BAKONG_GUID) . $this->tlv('01', $merchantCode);

        // Tag 62 Additional Data: sub-TLV 01 = bill number / delivery code.
        $sub62 = $this->tlv('01', $this->clampAscii($deliveryCode, 25));

        $tlvs = [
            '00' => '01', // Payload Format Indicator
            '01' => '12', // Point of Initiation Method: dynamic (static QR)
            '30' => $sub30,
            '52' => self::MCC,
            '53' => self::ISO_NUM_USD,
            '54' => $transactionCurrencyAmount,
            '58' => $this->countryCode,
            '59' => $this->clampAscii($merchantName, 25),
            '60' => $this->clampAscii($merchantCity, 15),
            '62' => $sub62,
            '99' => '1304', // CRC16 placeholder
        ];

        $payload = '';
        foreach ($tlvs as $tag => $value) {
            $payload .= $tag . $this->length($value) . $value;
        }

        $crc = $this->crc16($payload);
        $payload .= '63' . $this->length($crc) . $crc;

        return $payload;
    }

    /**
     * ABA Mobile deeplink for the KHQR payload.
     *
     * `abamobilebank://pay/khqr?khqr=<urlencoded payload>`
     *
     * @param string $khqr full KHQR payload (including CRC tag 63)
     * @return string the deeplink URL
     */
    public function abaDeeplink(string $khqr): string
    {
        return 'abamobilebank://pay/khqr?khqr=' . rawurlencode($khqr);
    }

    /**
     * The transaction currency to encode: USD (840) always for QR.
     *
     * @param Payment $payment
     * @return string 'USD'
     */
    public function transactionCurrency(Payment $payment): string
    {
        return self::CURRENCY_USD;
    }

    /**
     * Format an amount for tag 54 (up to 2 decimals, no currency symbol).
     *
     * @param float|int|string $amount
     * @return string
     */
    public static function formatAmount($amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    // ------------------------------------------------------------------
    // Internal EMVCo TLV helpers
    // ------------------------------------------------------------------

    /**
     * Build `tag + length + value` for a fixed tag, with length as 2 hex digits.
     */
    private function tlv(string $tag, string $value): string
    {
        return $tag . $this->length($value) . $value;
    }

    /**
     * Clamp a UTF-8 string to `ASCII` content within `$maxLength` bytes.
     *
     * EMVCo tag values are byte-based; non-ASCII characters are transliterated
     * to their nearest ASCII representation and the result is truncated to
     * the tag's maximum length.
     */
    private function clampAscii(string $value, int $maxLength): string
    {
        $encoded = mb_convert_encoding($value, 'ASCII', 'UTF-8');
        $bytes = strlen($encoded);
        if ($bytes > $maxLength) {
            $encoded = mb_substr($encoded, 0, $maxLength, 'UTF-8');
            $encoded = mb_convert_encoding($encoded, 'ASCII', 'UTF-8');
        }
        return $encoded;
    }

    /**
     * Tag + length + string value with explicit length bytes (ASCII).
     */
    private function tlvLenStr(string $tag, string $value, int $maxLength): string
    {
        return $this->tlv($tag, $this->clampAscii($value, $maxLength));
    }

    /**
     * Hex length of an ASCII string (2 hex digits; EMVCo max length for
     * these tags is < 256 bytes).
     */
    private function length(string $value): string
    {
        $len = strlen($value);
        if ($len > 255) {
            throw new InvalidCallException('EMVCo TLV value exceeds 255 bytes.');
        }

        return str_pad(dechex($len), 2, '0', STR_PAD_LEFT);
    }

    /**
     * CRC-16 / CCITT-FALSE over ASCII bytes, initial 0xFFFF, no reflection.
     * Returns uppercase 4-hex-digit string.
     */
    private function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        $poly = 0x1021;
        $bytes = str_split($payload);
        foreach ($bytes as $char) {
            $crc ^= (ord($char) << 8);
            for ($i = 0; $i < 8; $i++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ $poly) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return str_pad(dechex($crc), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve a system setting by key (group-agnostic lookup).
     */
    private function resolveSetting(string $key): string
    {
        if (isset($this->settings[$key])) {
            return $this->settings[$key];
        }

        $row = \common\models\SystemSetting::find()
            ->where(['setting_key' => $key])
            ->one();
        $value = $row !== null ? (string) $row->setting_value : '';
        $this->settings[$key] = $value;

        return $value;
    }
}
