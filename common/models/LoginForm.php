<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Login form.
 *
 * Shared by the frontend (driver / customer) and backend (staff) tiers;
 * both authenticate against the same `{{%user}}` table.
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
     */
    public function login(): bool
    {
        if ($this->validate()) {
            return Yii::$app->user->login($this->user, $this->rememberMe ? 3600 * 24 * 30 : 0);
        }
        return false;
    }

    /**
     * @return User|null The logged in user or null.
     */
    public function getUser(): ?User
    {
        return $this->user;
    }
}
