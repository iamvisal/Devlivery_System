<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%driver_locations}}`.
 *
 * One GPS position fix reported by a driver device.
 */
class DriverLocation extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%driver_locations}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['session_id', 'exist', 'targetClass' => DriverLocationSession::class, 'targetAttribute' => ['id']],
            ['latitude', 'required'],
            ['latitude', 'number'],
            ['longitude', 'required'],
            ['longitude', 'number'],
            ['accuracy', 'number'],
            ['speed_kmh', 'number'],
            ['heading', 'integer'],
            ['battery_level', 'integer'],
            ['recorded_at', 'safe'],
            ['received_at', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'driver_id' => 'Driver Id',
            'session_id' => 'Session Id',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'accuracy' => 'Accuracy',
            'speed_kmh' => 'Speed Kmh',
            'heading' => 'Heading',
            'battery_level' => 'Battery Level',
            'recorded_at' => 'Recorded At',
            'received_at' => 'Received At',
            'created_at' => 'Created At'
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
     * Relation: session
     */
    public function getSession()
    {
        return $this->hasOne(DriverLocationSession::class, ['id' => 'session_id']);
    }


    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // This table has created_at only (no updated_at column).
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                ],
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }
}
