<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%notifications}}`.
 *
 * A notification pushed to a user account.
 */
class Notification extends ActiveRecord
{
    const CHANNEL_INAPP = "inapp";
    const CHANNEL_SMS = "sms";
    const CHANNEL_EMAIL = "email";
    const CHANNEL_WEBSOCKET = "websocket";
    const STATUS_PENDING = 10;
    const STATUS_SENT = 20;
    const STATUS_DELIVERED = 30;
    const STATUS_READ = 40;
    const STATUS_FAILED = 50;
    const STATUS_MAP = [10 => "Pending", 20 => "Sent", 30 => "Delivered", 40 => "Read", 50 => "Failed"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%notifications}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'integer'],
            ['user_id', 'required'],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['channel', 'trim'],
            ['channel', 'string', 'max' => 20],
            ['channel', 'in', 'range' => ['inapp','sms','email','websocket']],
            ['title', 'trim'],
            ['title', 'required'],
            ['title', 'string', 'max' => 255],
            ['body', 'safe'],
            ['data', 'safe'],
            ['status', 'in', 'range' => [10,20,30,40,50]],
            ['sent_at', 'safe'],
            ['read_at', 'safe'],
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
            'channel' => 'Channel',
            'title' => 'Title',
            'body' => 'Body',
            'data' => 'Data',
            'status' => 'Status',
            'sent_at' => 'Sent At',
            'read_at' => 'Read At',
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

}