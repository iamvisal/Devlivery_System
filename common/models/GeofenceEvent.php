<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%geofence_events}}`.
 *
 * Driver entering or leaving a delivery zone boundary.
 */
class GeofenceEvent extends ActiveRecord
{
    const TYPE_ENTRANCE = "entrance";
    const TYPE_EXIT = "exit";

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%geofence_events}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['zone_id', 'integer'],
            ['zone_id', 'required'],
            ['zone_id', 'exist', 'targetClass' => DeliveryZone::class, 'targetAttribute' => ['id']],
            ['event_type', 'trim'],
            ['event_type', 'required'],
            ['event_type', 'string', 'max' => 30],
            ['event_type', 'in', 'range' => ['entrance','exit']],
            ['latitude', 'required'],
            ['latitude', 'number'],
            ['longitude', 'required'],
            ['longitude', 'number'],
            ['occurred_at', 'safe'],
            ['payload', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'driver_id' => 'Driver Id',
            'zone_id' => 'Zone Id',
            'event_type' => 'Event Type',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'occurred_at' => 'Occurred At',
            'payload' => 'Payload',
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
     * Relation: zone
     */
    public function getZone()
    {
        return $this->hasOne(DeliveryZone::class, ['id' => 'zone_id']);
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
