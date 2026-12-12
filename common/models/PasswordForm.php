<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Self-service password change for the authenticated user.
 */
class PasswordForm extends Model
{
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_repeat = '';

    public function rules(): array
    {
        return [
            [['current_password', 'new_password', 'new_password_repeat'], 'required'],
            [['new_password'], 'string', 'min' => 8, 'max' => 72],
            [['new_password_repeat'], 'compare', 'compareAttribute' => 'new_password'],
            [['current_password'], 'validateCurrentPassword'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'current_password' => 'Current password',
            'new_password' => 'New password',
            'new_password_repeat' => 'Confirm new password',
        ];
    }

    public function validateCurrentPassword(string $attribute): void
    {
        /** @var User|null $user */
        $user = Yii::$app->user->identity;
        if ($user === null || !$user->validatePassword($this->current_password)) {
            $this->addError($attribute, 'The current password is incorrect.');
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $user->setPassword($this->new_password);
        return $user->save(false, ['password_hash', 'updated_at']);
    }
}
