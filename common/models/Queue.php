<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;

/**
 * This is the model class for table `{{%queue}}`.
 *
 * Queue message storage. Schema is owned by yii2-queue 2.3 - do not edit by hand.
 */
class Queue extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%queue}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['channel', 'trim'],
            ['channel', 'required'],
            ['channel', 'string', 'max' => 64],
            ['job', 'safe'],
            ['pushed_at', 'integer'],
            ['pushed_at', 'required'],
            ['ttr', 'integer'],
            ['ttr', 'required']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'channel' => 'Channel',
            'job' => 'Job',
            'pushed_at' => 'Pushed At',
            'ttr' => 'Ttr',
            'delay' => 'Delay',
            'priority' => 'Priority',
            'reserved_at' => 'Reserved At',
            'attempt' => 'Attempt',
            'done_at' => 'Done At'
        ];
    }



}