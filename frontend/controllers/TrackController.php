<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Customer;
use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\services\GuestAccessService;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Public customer tracking (Step 5).
 *
 * Two access modes share this controller:
 *
 * 1. Login Tracking (actionIndex): requires authentication, tracking number only.
 *    The logged-in account must own the order (via its Customer record) or hold
 *    a valid guest session grant for it.
 *
 * 2. Guest Tracking (actionGuestVerify): no authentication required.
 *    Requires tracking number + sender phone + recipient phone. Both phones are
 *    verified against the order's pickup/delivery order_addresses records.
 *    Phone verification failure returns a generic "not found" — it never
 *    confirms whether a tracking number exists.
 *
 * Privacy: phone numbers, addresses and internal notes are NEVER part of
 * the public view. Lookups are rate limited per client IP (FileCache).
 */
class TrackController extends Controller
{
    /** Lookups per window per IP (login tracking). */
    private const RATE_LIMIT_MAX = 20;
    /** Window length in seconds (login tracking). */
    private const RATE_LIMIT_WINDOW = 300;

    /** Guest phone-verification attempts per window per IP. */
    private const GUEST_RATE_LIMIT_MAX = 10;
    /** Guest phone-verification window seconds. */
    private const GUEST_RATE_LIMIT_WINDOW = 300;

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index'     => ['get', 'post'],
                    'guest-verify' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Login Tracking: view delivery details for an authorized viewer.
     *
     * Authenticated customers enter only a tracking number. The backend
     * verifies the account owns the order (via Customer.link) before
     * revealing any details.
     *
     * Unauthenticated users can still reach this page to enter a tracking
     * number, but will see a lock screen unless they hold a guest session
     * grant for the order.
     */
    public function actionIndex()
    {
        $rateLimited = !$this->hitRateLimit();

        $term = strtoupper(trim((string) (
            Yii::$app->request->get('t') ?? Yii::$app->request->post('tracking_number') ?? ''
        )));

        $order = null;
        $delivery = null;
        $notFound = false;

        if (!$rateLimited && $term !== '') {
            $order = Order::find()->with(['delivery'])->where(['tracking_number' => $term])->one();
            if ($order === null) {
                // Accept the delivery code as an alternate public identifier.
                $delivery = Delivery::find()->with(['order'])->where(['delivery_code' => $term])->one();
                if ($delivery !== null) {
                    $order = $delivery->order;
                }
            }
            if ($order !== null) {
                $delivery = $order->delivery;
            }
            if ($delivery === null) {
                $notFound = true;
            }
        }

        $live = $delivery !== null ? $this->buildLiveState($delivery) : null;

        // AJAX live-location polling endpoint: returns JSON for map fallback.
        if (Yii::$app->request->get('_live') === '1' && Yii::$app->request->isAjax) {
            Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
            return [
                'live' => $live,
                'delivery_code' => $delivery !== null ? $delivery->delivery_code : null,
                'status' => $delivery !== null ? (int) $delivery->status : null,
            ];
        }

        // Guest authorization: does the session hold a valid guest grant for this order?
        $guestAccess = Yii::createObject(GuestAccessService::class);
        $isGuestAuthorized = $order !== null && $guestAccess->sessionAuthorizes((int) $order->id);

        // Registered customer authorization: does the logged-in user own this order?
        $isCustomerAuthorized = false;
        if (!$isGuestAuthorized && $order !== null && !Yii::$app->user->isGuest) {
            $userId = (int) Yii::$app->user->id;
            $customer = Customer::find()->where(['user_id' => $userId])->one();
            $isCustomerAuthorized = $customer !== null && (int) $order->customer_id === (int) $customer->id;
        }

        $isAuthorized = $isGuestAuthorized || $isCustomerAuthorized;

        if ($rateLimited) {
            Yii::$app->response->statusCode = 429;
        }

        return $this->render('index', [
            'term' => $term,
            'rateLimited' => $rateLimited,
            'notFound' => $notFound,
            'order' => $order,
            'delivery' => $delivery,
            'timeline' => $delivery !== null ? $this->buildTimeline($delivery) : [],
            'items' => $order !== null ? OrderItem::find()->where(['order_id' => $order->id])->all() : [],
            'live' => $live,
            'wsUrl' => (string) (Yii::$app->params['tracking']['wsClientUrl'] ?? ''),
            'isGuestAuthorized' => $isGuestAuthorized,
            'isCustomerAuthorized' => $isCustomerAuthorized,
            'isAuthorized' => $isAuthorized,
            'guestError' => null,
        ]);
    }

    /**
     * Guest Tracking verification: no authentication required.
     *
     * POST body: tracking_number, sender_phone, recipient_phone.
     *
     * Looks up the delivery by tracking_number (or delivery_code), then verifies
     * both phone numbers against the order's pickup (sender) and delivery
     * (recipient) order_addresses records. On success, creates a session-scoped
     * guest grant for the order and redirects to the tracking page. On failure,
     * returns a generic error that never confirms whether the tracking number
     * exists.
     *
     * Rate limited per IP.
     */
    public function actionGuestVerify()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $request = Yii::$app->request;
        $trackingNumber = strtoupper(trim((string) ($request->post('tracking_number') ?? '')));
        $senderPhone    = trim((string) ($request->post('sender_phone') ?? ''));
        $recipientPhone = trim((string) ($request->post('recipient_phone') ?? ''));

        // Rate limit per IP (generic failure path to avoid enumeration).
        if (!$this->hitGuestRateLimit()) {
            Yii::$app->response->statusCode = 429;
            return ['success' => false, 'error' => Yii::t('app', 'Too many attempts. Please try again later.')];
        }

        // Normalize phones for comparison (strip non-digits).
        $normalize = static function (?string $phone): string {
            return preg_replace('/\D+/', '', (string) $phone);
        };
        $senderPhoneNorm    = $normalize($senderPhone);
        $recipientPhoneNorm = $normalize($recipientPhone);

        // Generic failure response — identical for every failure mode.
        $fail = function (?string $message = null): array {
            Yii::$app->response->statusCode = 400;
            return [
                'success' => false,
                'error'   => $message ?? Yii::t('app', 'Invalid tracking number or phone numbers. Please try again.'),
            ];
        };

        if ($trackingNumber === '' || $senderPhoneNorm === '' || $recipientPhoneNorm === '') {
            return $fail();
        }

        // Look up the order by tracking number (never reveal existence on failure).
        $order = Order::find()->with(['delivery'])->where(['tracking_number' => $trackingNumber])->one();
        if ($order === null) {
            $delivery = Delivery::find()->with(['order'])->where(['delivery_code' => $trackingNumber])->one();
            if ($delivery !== null) {
                $order = $delivery->order;
            }
        }
        if ($order === null) {
            return $fail();
        }

        // Verify sender phone against the PICKUP address phone.
        $pickupAddress = OrderAddress::find()
            ->where(['order_id' => $order->id, 'address_type' => OrderAddress::TYPE_PICKUP])
            ->one();
        if ($pickupAddress === null || $normalize($pickupAddress->phone) !== $senderPhoneNorm) {
            return $fail();
        }

        // Verify recipient phone against the DELIVERY address phone.
        $dropoffAddress = OrderAddress::find()
            ->where(['order_id' => $order->id, 'address_type' => OrderAddress::TYPE_DELIVERY])
            ->one();
        if ($dropoffAddress === null || $normalize($dropoffAddress->phone) !== $recipientPhoneNorm) {
            return $fail();
        }

        // Both phones match: create a session-scoped guest grant for this order.
        $guestAccess = Yii::createObject(GuestAccessService::class);
        $session = Yii::$app->session;
        $session->set('guest_order_id', (int) $order->id);
        $session->set('guest_authorized_at', gmdate('Y-m-d H:i:s'));

        return [
            'success' => true,
            'tracking_number' => $order->tracking_number,
            'delivery_code'   => $order->delivery !== null ? $order->delivery->delivery_code : null,
            'redirect'        => Yii::$app->urlManager->createUrl(['/track', 't' => $trackingNumber]),
        ];
    }

    // ------------------------------------------------------------------

    /**
     * Per-IP lookup limiter on top of the app FileCache (login tracking).
     * Returns false when the client should be held back.
     */
    private function hitRateLimit(): bool
    {
        $ip = (string) Yii::$app->request->getUserIP();
        $key = 'track.rl.' . md5($ip);
        $cache = Yii::$app->cache;

        $entry = $cache->get($key);
        if (!is_array($entry)) {
            $entry = ['n' => 0, 't' => time()];
        }
        if (time() - (int) $entry['t'] > self::RATE_LIMIT_WINDOW) {
            $entry = ['n' => 0, 't' => time()];
        }

        if ((int) $entry['n'] >= self::RATE_LIMIT_MAX) {
            $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);
            return false;
        }

        $entry['n'] = (int) $entry['n'] + 1;
        $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);

        return true;
    }

    /**
     * Per-IP limiter for guest phone verification.
     * Returns false when the client should be held back.
     */
    private function hitGuestRateLimit(): bool
    {
        $ip = (string) Yii::$app->request->getUserIP();
        $key = 'track.guest.rl.' . md5($ip);
        $cache = Yii::$app->cache;

        $entry = $cache->get($key);
        if (!is_array($entry)) {
            $entry = ['n' => 0, 't' => time()];
        }
        if (time() - (int) $entry['t'] > self::GUEST_RATE_LIMIT_WINDOW) {
            $entry = ['n' => 0, 't' => time()];
        }

        if ((int) $entry['n'] >= self::GUEST_RATE_LIMIT_MAX) {
            $cache->set($key, $entry, self::GUEST_RATE_LIMIT_WINDOW);
            return false;
        }

        $entry['n'] = (int) $entry['n'] + 1;
        $cache->set($key, $entry, self::GUEST_RATE_LIMIT_WINDOW);

        return true;
    }

    /**
     * The public-safe timeline: status labels + timestamps only
     * (internal notes from the history rows are dropped on purpose).
     *
     * @return array<int, array{label:string, at:string}>
     */
    private function buildTimeline(Delivery $delivery): array
    {
        $rows = DeliveryStatusHistory::find()
            ->where(['delivery_id' => $delivery->id])
            ->orderBy(['changed_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'label' => Delivery::STATUS_MAP[(int) $row->new_status] ?? '?',
                'at' => $row->changed_at !== null ? $this->utcToLocal((string) $row->changed_at) : '',
            ];
        }

        return $out;
    }

    /**
     * Live pin state — only while a driver is actively on the delivery
     * (assigned..arrived). Returns null otherwise (no map shown).
     */
    private function buildLiveState(Delivery $delivery): ?array
    {
        $status = (int) $delivery->status;
        if (!in_array($status, [
            Delivery::STATUS_ASSIGNED,
            Delivery::STATUS_ACCEPTED,
            Delivery::STATUS_GOING_TO_PICKUP,
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ], true)) {
            return null;
        }

        $assignment = DeliveryAssignment::find()
            ->where(['delivery_id' => $delivery->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
            ->one();
        $driver = $assignment !== null ? Driver::findOne($assignment->driver_id) : null;
        if ($driver === null) {
            return null;
        }

        $location = Yii::createObject(\common\services\TrackingService::class)->latestLocation((int) $driver->id);

        return [
            'delivery_code' => $delivery->delivery_code,
            'driver_code' => $driver->driver_code,
            'latitude' => $location !== null ? (float) $location->latitude : null,
            'longitude' => $location !== null ? (float) $location->longitude : null,
            'last_seen_at' => $location !== null ? $this->utcToLocal((string) $location->received_at) : null,
        ];
    }

    /** UTC 'Y-m-d H:i:s' -> app display timezone, human readable. */
    private function utcToLocal(string $utc): string
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));
        return $dt === null ? $utc : $dt->setTimezone(new \DateTimeZone(Yii::$app->timeZone))->format('M j, Y H:i');
    }
}
