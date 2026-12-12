<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use yii\base\Model;

class ProfileForm extends Model
{
    public string $email = '';
    public string $full_name = '';
    public string $phone = '';

    private User $user;

    public function __construct(User $user, array $config = [])
    {
        $this->user = $user;
        $this->email = $user->email;
        $this->full_name = $user->profile?->full_name ?? $user->username;
        $this->phone = $user->profile?->phone ?? '';
        parent::__construct($config);
    }

    public function rules(): array
    {
        return [
            [['email', 'full_name'], 'required'],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['full_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['email'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'email', 'filter' => ['<>', 'id', (int) $this->user->id]],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'email' => 'Email',
            'full_name' => 'Full name',
            'phone' => 'Phone',
        ];
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $transaction = \Yii::$app->db->beginTransaction();
        try {
            $this->user->email = $this->email;
            if (!$this->user->save(false)) {
                $transaction->rollBack();
                return false;
            }

            $profile = $this->user->profile ?: new \common\models\UserProfile();
            $profile->user_id = (int) $this->user->id;
            $profile->full_name = $this->full_name;
            $profile->phone = $this->phone;
            if (!$profile->validate()) {
                $this->addErrors($profile->getErrors());
                $transaction->rollBack();
                return false;
            }
            $profile->save(false);

            (new \common\services\AuditLogService())->log('profile.update', 'user', (int) $this->user->id);
            $transaction->commit();
            return true;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }
}
