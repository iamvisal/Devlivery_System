<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $avatar
 * @property string $created_at
 * @property string $updated_at
 * @property User $user
 */
class UserProfile extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%user_profiles}}';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'full_name'], 'required'],
            [['user_id'], 'integer'],
            [['full_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['avatar'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User',
            'full_name' => 'Full name',
            'phone' => 'Phone',
            'avatar' => 'Avatar path',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
