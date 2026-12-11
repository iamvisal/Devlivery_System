<?php

declare(strict_types=1);

namespace api\controllers\v1;

use api\components\BearerTokenAuth;
use common\models\Driver;
use common\models\User;
use common\models\UserSession;
use Yii;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\Response;
use yii\web\TooManyRequestsHttpException;

/**
 * API v1 Bearer-token auth: `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`,
 * `GET /api/v1/auth/me`.
 *
 * Tokens are random 64-hex strings; only the sha256 hash lives in
 * `user_sessions` with a 7-day expiry and a revocation flag.
 *
 * Login is rate limited per client IP (FileCache) to deter credential
 * stuffing / brute force.
 */
class AuthController extends Controller
{
    use BearerTokenAuth;

    private const TOKEN_TTL_SECONDS = 7 * 24 * 3600;
    /** Login attempts per window per IP. */
    private const LOGIN_RATE_MAX = 20;
    /** Window length in seconds. */
    private const LOGIN_RATE_WINDOW = 300;

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'cors' => $this->corsBehavior(),
        ];
    }

    /**
     * Issue a token for username/email + password.
     *
     * Rate limited per client IP; returns HTTP 429 on exhaustion.
     */
    public function actionLogin(): Response
    {
        if (!$this->hitLoginRateLimit()) {
            throw new TooManyRequestsHttpException('Too many login attempts. Try again later.');
        }

        $post = Yii::$app->request->post() ?: [];
        $username = (string) ($post['username'] ?? '');
        $password = (string) ($post['password'] ?? '');
        if ($username === '' || $password === '') {
            throw new BadRequestHttpException('Both "username" and "password" are required.');
        }

        $user = User::findByUsername($username);
        if ($user === null || (int) $user->status !== User::STATUS_ACTIVE || !$user->validatePassword($password)) {
            throw new \yii\web\UnauthorizedHttpException('Invalid credentials.');
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + self::TOKEN_TTL_SECONDS);

        $session = new UserSession();
        $session->user_id = $user->id;
        $session->token_hash = hash('sha256', $token);
        $session->expires_at = $expiresAt;
        if (!$session->save(false)) {
            throw new \yii\web\InternalServerException('Could not create the API session.');
        }

        $user->last_login_at = gmdate('Y-m-d H:i:s');
        $user->save(false);

        $driver = Driver::find()->where(['user_id' => $user->id, 'status' => Driver::STATUS_ACTIVE])->one();

        return $this->asArray([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt,
            'user' => $this->describeUser($user),
            'driver' => $driver !== null ? [
                'id' => (int) $driver->id,
                'driver_code' => $driver->driver_code,
                'license_number' => $driver->license_number,
                'availability' => Driver::AVAILABILITY_MAP[(int) $driver->availability] ?? '?',
            ] : null,
        ]);
    }

    /**
     * Revoke the current token.
     */
    public function actionLogout(): Response
    {
        $session = $this->bearerSession();
        if ($session !== null) {
            $session->revoked_at = gmdate('Y-m-d H:i:s');
            $session->save(false);
        }

        Yii::$app->user->logout();

        return $this->asArray(['ok' => true]);
    }

    /**
     * The bearer user (and driver profile when present).
     */
    public function actionMe(): Response
    {
        $user = $this->requireAuth();
        $driver = Driver::find()->where(['user_id' => $user->id, 'status' => Driver::STATUS_ACTIVE])->one();

        return $this->asArray([
            'user' => $this->describeUser($user),
            'driver' => $driver !== null ? [
                'id' => (int) $driver->id,
                'driver_code' => $driver->driver_code,
                'license_number' => $driver->license_number,
                'availability' => Driver::AVAILABILITY_MAP[(int) $driver->availability] ?? '?',
            ] : null,
        ]);
    }

    private function describeUser(User $user): array
    {
        $profile = $user->profile;

        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'full_name' => $profile?->full_name ?? null,
            'phone' => $profile?->phone ?? null,
        ];
    }

    private function corsBehavior(): array
    {
        return [
            'class' => \yii\filters\Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Max-Age' => 86400,
            ],
        ];
    }

    /**
     * Per-IP login attempt limiter on top of the app FileCache.
     * Returns false when the client should be held back (HTTP 429).
     */
    private function hitLoginRateLimit(): bool
    {
        $ip = (string) Yii::$app->request->getUserIP();
        $key = 'auth.login.rl.' . md5($ip);
        $cache = Yii::$app->cache;

        $entry = $cache->get($key);
        if (!is_array($entry)) {
            $entry = ['n' => 0, 't' => time()];
        }
        if (time() - (int) $entry['t'] > self::LOGIN_RATE_WINDOW) {
            $entry = ['n' => 0, 't' => time()];
        }

        if ((int) $entry['n'] >= self::LOGIN_RATE_MAX) {
            $cache->set($key, $entry, self::LOGIN_RATE_WINDOW);
            return false;
        }

        $entry['n'] = (int) $entry['n'] + 1;
        $cache->set($key, $entry, self::LOGIN_RATE_WINDOW);

        return true;
    }
}
