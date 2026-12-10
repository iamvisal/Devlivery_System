<?php

declare(strict_types=1);

/**
 * Step 6 probe: PayWay / Bakong KHQR payment engine.
 *
 * Runs through the console application so Yii components (db, aliases)
 * are available, then exercises:
 *   - QrService EMVCo TLV + CRC16 generation (verified against independent CRC16)
 *   - PaymentService currency enforcement (PayWay/KHQR = USD only)
 *   - Gateway createTran degradation when credentials missing
 *   - Refund degrades without RSA key
 */
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/console/config/main.php';
\Yii::setAlias('@console', __DIR__ . '/console');
$app = new \yii\console\Application($config);

$pdo = new PDO('mysql:host=127.0.0.1;dbname=delivery_system;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$delivery = \common\models\Delivery::findOne(1);
if ($delivery === null) {
    echo "No delivery seed row exists; nothing to probe.\n";
    exit(0);
}

$failures = 0;

function check(string $label, bool $cond, string $detail = ''): void
{
    global $failures;
    if ($cond) {
        echo "PASS $label\n";
    } else {
        echo "FAIL $label" . ($detail !== '' ? ' — ' . $detail : '') . "\n";
        $failures++;
    }
}

// Independent CRC16/CCITT-FALSE reference.
function crc16Ref(string $payload): string
{
    $crc = 0xFFFF;
    $poly = 0x1021;
    foreach (str_split($payload) as $char) {
        $crc ^= (ord($char) << 8);
        for ($i = 0; $i < 8; $i++) {
            $crc = (($crc & 0x8000) !== 0) ? (($crc << 1) ^ $poly) & 0xFFFF : ($crc << 1) & 0xFFFF;
        }
    }
    return str_pad(dechex($crc), 4, '0', STR_PAD_LEFT);
}

// --- QrService CRC + TLV ---
$qr = new \common\services\PayWayQrService();
$qr->merchantCode = 'KH12345678';
$qr->merchantName = 'visal Delivery';
$qr->merchantCity = 'PHNOM PENH';

$payment = new \common\models\Payment();
$payment->delivery_id = (int) $delivery->id;
$payment->amount = 5.50;
$payment->currency = 'USD';
$payment->payment_method = \common\models\Payment::METHOD_BAKONG_KHQR;
$payment->status = \common\models\Payment::STATUS_PENDING;
$payment->created_at = gmdate('Y-m-d H:i:s');
$payment->updated_at = gmdate('Y-m-d H:i:s');
$payment->created_by = 1;
$payment->save(false);

$khqr = $qr->generateKHQR($payment, '5.50');

// KHQR ends with tag 63 + length (04) + 4-hex CRC = 8 chars.
$suffix = substr($khqr, -8);
$crcTag = substr($suffix, 0, 2);
$crcLen = substr($suffix, 2, 2);
$crcField = substr($suffix, 4, 4);
$body = substr($khqr, 0, -8);

check('KHQR starts with payload format 00', str_starts_with($khqr, '00'));
check('KHQR contains currency 840 (USD)', str_contains($khqr, '5303840'), 'found 53 field at ' . strpos($khqr, '53'));
check('KHQR contains country KH', str_contains($khqr, '5802KH'));
check('KHQR ends with tag 63 + len04', $crcTag === '63' && $crcLen === '04');
check('KHQR CRC16 matches independent computation', $crcField === crc16Ref($body), 'got ' . $crcField . ' expected ' . crc16Ref($body));

$md5 = md5($khqr);
check('KHQR md5 is a 32-char hex string', preg_match('/^[0-9a-f]{32}$/', $md5) === 1);

$deeplink = $qr->abaDeeplink($khqr);
check('ABA deeplink scheme', str_starts_with($deeplink, 'abamobilebank://pay/khqr?khqr='));
check('aba_deeplink url-encodes payload', strpos($deeplink, $khqr) === false);

// --- PaymentService currency enforcement ---
$svc = new \common\services\PaymentService();

try {
    $svc->enforceCurrency(\common\models\Payment::METHOD_BAKONG_KHQR, 'KHR', 100);
    check('KHQR rejects KHR', false, 'should have thrown');
} catch (\yii\base\InvalidCallException $e) {
    check('KHQR rejects KHR', true);
}

try {
    $svc->enforceCurrency(\common\models\Payment::METHOD_BAKONG_KHQR, 'USD', 5);
    check('KHQR accepts USD', true);
} catch (\Throwable $e) {
    check('KHQR accepts USD', false, $e->getMessage());
}

try {
    $svc->enforceCurrency(\common\models\Payment::METHOD_CASH, 'KHR', 100);
    check('Cash accepts KHR', true);
} catch (\Throwable $e) {
    check('Cash accepts KHR', false, $e->getMessage());
}

// --- Gateway degrades gracefully (no credentials configured / host unreachable) ---
$gw = new \common\services\PayWayGatewayService();
$result = $gw->createTranInternal($payment, 5.50, $delivery->delivery_code);
check('createTran falls back to payment link', $result['link'] === \common\services\PayWayGatewayService::PAYWAY_PAYMENT_LINK);
check('createTran gracefully returns tranId null', $result['tranId'] === null);

// --- Refund degrades without RSA key ---
$payment->status = \common\models\Payment::STATUS_PAID;
$payment->payway_tran_id = '';
$payment->save(false);
$refund = $gw->refund($payment, 5.00, 'test');
check('refund degrades to manual', $refund['outcome'] === \common\services\PayWayGatewayService::MANUAL_REFUND_NEEDED);

// --- Static helpers ---
check('currencyNumeric USD = 840', \common\services\PaymentService::currencyNumeric('USD') === '840');
check('currencyNumeric KHR = 894', \common\services\PaymentService::currencyNumeric('KHR') === '894');
check('formatAmount', \common\services\PayWayQrService::formatAmount(5.5) === '5.50');

// --- Worker controller class loads (no app boot) ---
$ref = new \ReflectionClass(\console\controllers\PaywayWorkerController::class);
check('PaywayWorkerController has pollPending action', $ref->hasMethod('actionPollPending'));
check('PaywayWorkerController has autoRefundExpired action', $ref->hasMethod('actionAutoRefundExpired'));

// --- Backend controllers load ---
$refPS = new \ReflectionClass(\backend\controllers\PaymentController::class);
check('PaymentController has verify action', $refPS->hasMethod('actionVerify'));
$refCC = new \ReflectionClass(\backend\controllers\DriverCashCollectionController::class);
check('DriverCashCollectionController has create action', $refCC->hasMethod('actionCreate'));
$refDB = new \ReflectionClass(\backend\controllers\DashboardController::class);
check('DashboardController has index action', $refDB->hasMethod('actionIndex'));
$refRP = new \ReflectionClass(\backend\controllers\ReportController::class);
check('ReportController has payments action', $refRP->hasMethod('actionPayments'));

echo "\n" . ($failures === 0 ? "ALL STEP 6 PROBE CHECKS PASSED\n" : "$failures FAILURE(S)\n");
exit($failures === 0 ? 0 : 1);
