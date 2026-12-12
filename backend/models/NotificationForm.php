<?php

declare(strict_types=1);

namespace backend\models;

use common\enums\NotificationType;
use yii\base\Model;

/**
 * Form for composing a system notification that is fanned out to recipients.
 */
class NotificationForm extends Model
{
    /** @var string all | role */
    public string $audience = 'all';
    /** @var string[]|string role names when audience = role */
    public array|string $roles = [];
    public string $title = '';
    public string $message = '';
    public string $type = NotificationType::SYSTEM;

    public function beforeValidate(): bool
    {
        if (!is_array($this->roles)) {
            $this->roles = [];
        }
        return parent::beforeValidate();
    }

    public function rules(): array
    {
        return [
            [['title', 'message', 'type'], 'required'],
            [['title'], 'string', 'max' => 150],
            [['message'], 'string', 'max' => 5000],
            [['audience'], 'in', 'range' => ['all', 'role']],
            [['roles'], 'safe'],
            [['type'], 'in', 'range' => NotificationType::values()],
            [['roles'], 'validateRoles'],
        ];
    }

    public function validateRoles(string $attribute): void
    {
        if ($this->audience === 'role' && $this->roles === []) {
            $this->addError($attribute, 'Select at least one recipient role.');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'audience' => 'Send to',
            'roles' => 'Recipient roles',
            'title' => 'Title',
            'message' => 'Message',
            'type' => 'Type',
        ];
    }
}
