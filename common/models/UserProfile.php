<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%user_profiles}}`.
 *
 * Human details of a user (display name, phone, avatar).
 */
class UserProfile extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%user_profiles}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'integer'],
            ['user_id', 'required'],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['full_name', 'trim'],
            ['full_name', 'required'],
            ['full_name', 'string', 'max' => 150],
            ['phone', 'trim'],
            ['phone', 'string', 'max' => 30],
            ['avatar_path', 'trim'],
            ['avatar_path', 'string', 'max' => 255],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'user_id' => 'User Id',
            'full_name' => 'Full Name',
            'phone' => 'Phone',
            'avatar_path' => 'Avatar Path',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At'
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }


    /**
     * Relation: user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Relation: driver (the driver profile linked to this user, if any).
     */
    public function getDriver()
    {
        return $this->hasOne(Driver::class, ['user_id' => 'id']);
    }

}