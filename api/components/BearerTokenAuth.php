<?php

declare(strict_types=1);

namespace api\components;

use common\models\Driver;
use common\models\User;
use common\models\UserSession;
use Yii;
use yii\base\InvalidCallException;
use yii\web\UnauthorizedHttpException;
use yii\web\UploadedFile;

/**
 * Bearer-token auth for the API tier (Step 4).
 *
 * Tokens are random 64-hex-char strings issued by AuthController; only a
 * sha256 hash is stored in `user_sessions`. Each request sends
 * `Authorization: Bearer <token>`.
 */
trait BearerTokenAuth
{
    /**
     * The unrevoked, unexpired session behind the Authorization header,
     * or null.
     */
    protected function bearerSession(): ?UserSession
    {
        $auth = (string) Yii::$app->request->getHeaders()->get('Authorization', '');
        if (!str_starts_with($auth, 'Bearer ')) {
            return null;
        }

        $token = substr($auth, 7);
        if ($token === '' || strlen($token) > 128) {
            return null;
        }

        return UserSession::find()
            ->where(['token_hash' => hash('sha256', $token), 'revoked_at' => null])
            ->andWhere(['>', 'expires_at', gmdate('Y-m-d H:i:s')])
            ->one();
    }

    /**
     * Require a valid bearer token; logs the user into the app user.
     */
    protected function requireAuth(): User
    {
        $session = $this->bearerSession();
        if ($session === null) {
            throw new UnauthorizedHttpException('Missing, revoked or expired bearer token.');
        }

        $user = User::findIdentity((int) $session->user_id);
        if ($user === null) {
            throw new UnauthorizedHttpException('The user for this token is no longer active.');
        }

        Yii::$app->user->login($user);

        return $user;
    }

    /**
     * Require the bearer user to hold an active driver profile.
     */
    protected function requireDriver(): Driver
    {
        $user = $this->requireAuth();
        $driver = Driver::find()->where(['user_id' => $user->id, 'status' => Driver::STATUS_ACTIVE])->one();
        if ($driver === null) {
            throw new UnauthorizedHttpException('This account has no active driver profile.');
        }

        return $driver;
    }

    /**
     * Run a DeliveryService call, translating state-machine rejections
     * into HTTP 409 Conflict.
     */
    protected function callService(callable $fn): void
    {
        try {
            $fn();
        } catch (InvalidCallException | \yii\base\NotSupportedException $e) {
            throw new \yii\web\ConflictHttpException($e->getMessage(), 409, $e);
        }
    }

    /**
     * A multipart-uploaded file by name, or null.
     */
    protected function uploadedFile(string $name): ?UploadedFile
    {
        return UploadedFile::getInstanceByName($name);
    }

    /**
     * Wrap a data array in a JSON response.
     *
     * The vendored `yii\rest\Controller` is trimmed and does not ship the
     * `asArray()` helper, so it is provided here for all API controllers.
     */
    protected function asArray(array $data): \yii\web\Response
    {
        $response = Yii::$app->response;
        $response->data = $data;

        return $response;
    }
}
