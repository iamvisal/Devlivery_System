<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%driver_location_sessions}}`.
 *
 * A GPS tracking session (app start to stop) for a driver.
 */
class DriverLocationSession extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%driver_location_sessions}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['device_id', 'trim'],
            ['device_id', 'string', 'max' => 100],
            ['started_at', 'safe'],
            ['ended_at', 'safe'],
            ['note', 'safe'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'driver_id' => 'Driver Id',
            'device_id' => 'Device Id',
            'started_at' => 'Started At',
            'ended_at' => 'Ended At',
            'note' => 'Note',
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
     * Relation: driver
     */
    public function getDriver()
    {
        return $this->hasOne(Driver::class, ['id' => 'driver_id']);
    }

    /**
     * Relation: locations
     */
    public function getLocations()
    {
        return $this->hasMany(DriverLocation::class, ['session_id' => 'id']);
    }

}