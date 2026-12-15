<?php

declare(strict_types=1);

namespace common\services;

use common\models\Customer;
use common\models\CustomerAddress;
use common\models\GuestBookingAccess;
use common\models\Order;
use common\models\User;
use Yii;
use yii\base\Component;
use yii\base\InvalidCallException;
use yii\caching\FileCache;

/**
 * Guest booking access layer.
 *
 * Issues short-lived, SHA-256-hashed tokens that let an unauthenticated guest
 * exchange a single-use token (via /track/unlock) for a session-scoped
 * authorization to view one order's full details (recipient, addresses,
 * barcode/POD, payment). A guest token carries NO user identity — it is
 * strictly scoped to one order_id and cannot be transferred to another order.
 *
 * Rate limiting (per IP) and expiration/revocation are enforced here.
 */
class GuestAccessService extends Component
{
    /** Token byte length. */
    private const TOKEN_BYTES = 32;
    /** Default token TTL in seconds (15 minutes). */
    private const DEFAULT_TTL_SECONDS = 900;
    /** Max successful lookups per IP per window. */
    private const RATE_LIMIT_MAX = 20;
    /** Rate-limit window seconds. */
    private const RATE_LIMIT_WINDOW = 300;

    /**
     * Issue (or reuse) a guest access token for an order.
     *
     * @param int $orderId
     * @param string|null $ip client IP (resolved from request when null)
     * @return array ['token'=>string, 'expires_at'=>string, 'ttl_seconds'=>int]
     * @throws InvalidCallException when rate limited or order missing
     */
    public function issueToken(int $orderId, ?string $ip = null): array
    {
        $order = Order::findOne($orderId);
        if ($order === null) {
            throw new InvalidCallException('Order not found.');
        }

        $ip = $ip ?? (string) Yii::$app->request->getUserIP();
        $this->enforceRateLimit($ip);

        // Reuse a live, unrevoked token for this order.
        $existing = GuestBookingAccess::find()
            ->where(['order_id' => $orderId])
            ->andWhere(['is', 'revoked_at', new \yii\db\Expression('NULL')])
            ->andWhere(['>', 'expires_at', new \yii\db\Expression('UTC_TIMESTAMP()')])
            ->one();
        if ($existing !== null) {
            return [
                'token' => $existing->token_hash,
                'expires_at' => $existing->expires_at,
                'ttl_seconds' => (int) $existing->expires_at !== null ? 0 : self::DEFAULT_TTL_SECONDS,
            ];
        }

        $raw = bin2hex(random_bytes(self::TOKEN_BYTES));
        $hash = hash('sha256', $raw);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + self::DEFAULT_TTL_SECONDS);

        $row = new GuestBookingAccess();
        $row->order_id = $orderId;
        $row->token_hash = $hash;
        $row->expires_at = $expiresAt;
        $row->created_at = gmdate('Y-m-d H:i:s');
        if (!$row->save(false)) {
            throw new InvalidCallException('Could not issue guest token: ' . json_encode($row->getErrors()));
        }

        return ['token' => $raw, 'expires_at' => $expiresAt, 'ttl_seconds' => self::DEFAULT_TTL_SECONDS];
    }

    /**
     * Exchange a raw token for an order-scoped session authorization.
     *
     * Stores `guest_order_id` in the session so the /track/{tracking} view can
     * authorize full detail access for exactly that order.
     *
     * @param string $rawToken the plaintext token issued by [[issueToken()]]
     * @param string|null $ip client IP
     * @return array ['order_id'=>int, 'tracking_number'=>string, 'authorized'=>bool]
     * @throws InvalidCallException when token is invalid / expired / revoked
     */
    public function redeemToken(string $rawToken, ?string $ip = null): array
    {
        $ip = $ip ?? (string) Yii::$app->request->getUserIP();
        $this->enforceRateLimit($ip);

        $hash = hash('sha256', $rawToken);
        $row = GuestBookingAccess::find()
            ->where(['token_hash' => $hash])
            ->one();

        if ($row === null) {
            throw new InvalidCallException('Invalid or unknown guest token.');
        }
        if ($row->revoked_at !== null) {
            throw new InvalidCallException('Guest token has been revoked.');
        }
        // expires_at is stored in UTC (see UTC_TIMESTAMP() at issuance). The
        // app's display timezone is Asia/Phnom_Penh, so a naive strtotime()
        // would read this UTC value 7h early and expire live tokens.
        $expiresEpoch = (new \DateTime($row->expires_at, new \DateTimeZone('UTC')))->getTimestamp();
        if ($expiresEpoch <= time()) {
            // Expire it in the DB too.
            $row->revoked_at = gmdate('Y-m-d H:i:s');
            $row->save(false);
            throw new InvalidCallException('Guest token has expired.');
        }

        $order = Order::findOne((int) $row->order_id);
        if ($order === null) {
            throw new InvalidCallException('Guest token order not found.');
        }

        // Session-scoped authorization: strict to this order_id only.
        $session = Yii::$app->session;
        $session->set('guest_order_id', (int) $order->id);
        $session->set('guest_authorized_at', gmdate('Y-m-d H:i:s'));

        return [
            'order_id' => (int) $order->id,
            'tracking_number' => $order->tracking_number,
            'authorized' => true,
        ];
    }

    /**
     * Revoke all tokens for an order (guest logout / claim completion).
     *
     * @param int $orderId
     * @return int number of rows revoked
     */
    public function revokeOrder(int $orderId): int
    {
        $rows = GuestBookingAccess::find()
            ->where(['order_id' => $orderId])
            ->andWhere(['is', 'revoked_at', new \yii\db\Expression('NULL')])
            ->all();
        $count = 0;
        foreach ($rows as $row) {
            $row->revoked_at = gmdate('Y-m-d H:i:s');
            if ($row->save(false)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Whether the current session holds a valid, unexpired guest authorization
     * for the given order_id.
     *
     * @param int $orderId
     * @return bool
     */
    public function sessionAuthorizes(int $orderId): bool
    {
        $session = Yii::$app->session;
        $guestOrderId = $session->get('guest_order_id');
        if ($guestOrderId === null || (int) $guestOrderId !== (int) $orderId) {
            return false;
        }
        $authorizedAt = $session->get('guest_authorized_at');
        if ($authorizedAt === null) {
            return false;
        }
        // Session guest grant is short-lived: 30 minutes.
        // authorizedAt is stored as a UTC datetime string (gmdate). Parse it as
        // UTC so the comparison is consistent regardless of server timezone.
        $authorizedTs = null;
        try {
            $dt = new \DateTimeImmutable((string) $authorizedAt, new \DateTimeZone('UTC'));
            $authorizedTs = $dt === null ? null : $dt->getTimestamp();
        } catch (\Throwable $e) {
            $authorizedTs = null;
        }
        if ($authorizedTs === null || $authorizedTs + 1800 <= time()) {
            return false;
        }
        // The session grant only stays valid while a live guest token for this
        // order exists in the DB. Once the token is revoked (e.g. on claim/POD)
        // or expired, the session authorization must end too — otherwise a
        // guest would keep full detail access after their access is withdrawn.
        $live = GuestBookingAccess::find()
            ->where(['order_id' => $orderId])
            ->andWhere(['is', 'revoked_at', new \yii\db\Expression('NULL')])
            ->andWhere(['>', 'expires_at', new \yii\db\Expression('UTC_TIMESTAMP()')])
            ->exists();
        if (!$live) {
            return false;
        }
        return true;
    }

    /**
     * Clear the session-scoped guest authorization.
     */
    public function clearSession(): void
    {
        $session = Yii::$app->session;
        $session->remove('guest_order_id');
        $session->remove('guest_authorized_at');
    }

    /**
     * The order_id the current guest session is authorized for, or null.
     */
    public function authorizedOrderId(): ?int
    {
        $v = Yii::$app->session->get('guest_order_id');
        return $v !== null ? (int) $v : null;
    }

    // ------------------------------------------------------------------
    // internals
    // ------------------------------------------------------------------

    private function enforceRateLimit(string $ip): void
    {
        /** @var FileCache $cache */
        $cache = Yii::$app->cache;
        $key = 'guest.rl.' . md5($ip);
        $entry = $cache->get($key);
        if (!is_array($entry)) {
            $entry = ['n' => 0, 't' => time()];
        }
        if (time() - (int) $entry['t'] > self::RATE_LIMIT_WINDOW) {
            $entry = ['n' => 0, 't' => time()];
        }
        if ((int) $entry['n'] >= self::RATE_LIMIT_MAX) {
            $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);
            throw new InvalidCallException('Rate limit exceeded. Try again later.');
        }
        $entry['n'] = (int) $entry['n'] + 1;
        $cache->set($key, $entry, self::RATE_LIMIT_WINDOW);
    }
}
