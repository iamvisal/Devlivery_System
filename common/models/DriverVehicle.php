<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%driver_vehicles}}`.
 *
 * Vehicle-to-driver assignment window.
 */
class DriverVehicle extends ActiveRecord
{
    const STATUS_RETURNED = 0;
    const STATUS_ASSIGNED = 10;
    const STATUS_MAP = [0 => "Returned", 10 => "Assigned"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%driver_vehicles}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['vehicle_id', 'integer'],
            ['vehicle_id', 'required'],
            ['vehicle_id', 'exist', 'targetClass' => Vehicle::class, 'targetAttribute' => ['id']],
            ['assigned_at', 'safe'],
            ['returned_at', 'safe'],
            ['status', 'in', 'range' => [0,10]],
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
            'vehicle_id' => 'Vehicle Id',
            'assigned_at' => 'Assigned At',
            'returned_at' => 'Returned At',
            'status' => 'Status',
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
     * Relation: vehicle
     */
    public function getVehicle()
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

}