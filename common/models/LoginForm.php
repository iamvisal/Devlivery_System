<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\base\Model;
use common\models\AuditLog;

/**
 * Login form.
 *
 * Shared by the frontend (driver / customer) and backend (staff) tiers;
 * both authenticate against the same `{{%users}}` table.
 */
class LoginForm extends Model
{
    public ?string $username = null;
    public ?string $password = null;
    public bool $rememberMe = true;

    private ?User $user = null;

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            ['username', 'trim'],
            ['username', 'required'],
            ['password', 'required'],
            ['password', 'validateUser'],
            ['rememberMe', 'boolean'],
            ['rememberMe', 'default', 'value' => true],
        ];
    }

    /**
     * Validates the username and password.
     */
    public function validateUser(): bool
    {
        if ($this->hasErrors()) { // model validation failed previously
            return true;
        }

        $user = User::findByUsername((string) $this->username);

        if ($user === null || !$user->validatePassword((string) $this->password)) {
            $this->addError('password', Yii::t('app', 'Incorrect username or password.'));
            return false;
        }

        if ((int) $user->status !== User::STATUS_ACTIVE) {
            $this->addError('password', Yii::t('app', 'Account is not active. Contact support.'));
            return false;
        }

        $this->user = $user;
        return true;
    }

    /**
     * Logs in the user and returns whether it is successful.
     * Records last_login_at (UTC) and writes a login audit event.
     */
    public function login(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $user = $this->user;
        if ($user === null) {
            return false;
        }

        $loggedIn = Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0);
        if (!$loggedIn) {
            return false;
        }

        // Update last_login_at in UTC.
        $user->last_login_at = gmdate('Y-m-d H:i:s');
        $user->save(false);

        // Audit log entry.
        try {
            $log = new AuditLog();
            $log->user_id = $user->id;
            $log->action = 'login';
            $log->entity_type = 'user';
            $log->entity_id = (string) $user->id;
            $log->ip_address = Yii::$app->request->getUserIP();
            $log->user_agent = Yii::$app->request->getUserAgent();
            $log->changes = null;
            $log->save(false);
        } catch (\Throwable $e) {
            // Never block a successful login because of audit logging.
        }

        return true;
    }

    /**
     * @return User|null The logged in user or null.
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'username' => Yii::t('app', 'Username or email'),
            'password' => Yii::t('app', 'Password'),
            'rememberMe' => Yii::t('app', 'Remember me'),
        ];
    }
}
