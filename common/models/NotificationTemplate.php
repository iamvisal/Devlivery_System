<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%notification_templates}}`.
 *
 * Reusable notification template with English and Khmer copy.
 */
class NotificationTemplate extends ActiveRecord
{
    const CHANNEL_INAPP = "inapp";
    const CHANNEL_SMS = "sms";
    const CHANNEL_EMAIL = "email";
    const CHANNEL_WEBSOCKET = "websocket";
    const IS_INACTIVE = 0;
    const IS_ACTIVE = 10;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%notification_templates}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['code', 'trim'],
            ['code', 'required'],
            ['code', 'string', 'max' => 50],
            ['code', 'unique'],
            ['name', 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 100],
            ['channel', 'trim'],
            ['channel', 'required'],
            ['channel', 'string', 'max' => 20],
            ['channel', 'in', 'range' => ['inapp','sms','email','websocket']],
            ['title_en', 'trim'],
            ['title_en', 'required'],
            ['title_en', 'string', 'max' => 255],
            ['title_km', 'trim'],
            ['title_km', 'string', 'max' => 255],
            ['body_en', 'safe'],
            ['body_km', 'safe'],
            ['variables', 'safe'],
            ['is_active', 'in', 'range' => [0,10]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'code' => 'Code',
            'name' => 'Name',
            'channel' => 'Channel',
            'title_en' => 'Title En',
            'title_km' => 'Title Km',
            'body_en' => 'Body En',
            'body_km' => 'Body Km',
            'variables' => 'Variables',
            'is_active' => 'Is Active',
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


}