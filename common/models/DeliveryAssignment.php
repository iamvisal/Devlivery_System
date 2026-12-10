<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_assignments}}`.
 *
 * Driver (and optional vehicle) assigned to a delivery.
 */
class DeliveryAssignment extends ActiveRecord
{
    const STATUS_REVOKED = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_COMPLETED = 20;
    const STATUS_REASSIGNED = 30;
    const STATUS_MAP = [0 => "Revoked", 10 => "Active", 20 => "Completed", 30 => "Reassigned"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_assignments}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['delivery_id', 'integer'],
            ['delivery_id', 'required'],
            ['delivery_id', 'exist', 'targetClass' => Delivery::class, 'targetAttribute' => ['id']],
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['vehicle_id', 'exist', 'targetClass' => Vehicle::class, 'targetAttribute' => ['id']],
            ['assigned_by', 'integer'],
            ['assigned_by', 'required'],
            ['assigned_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['assigned_at', 'safe'],
            ['unassigned_at', 'safe'],
            ['status', 'in', 'range' => [0,10,20]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'driver_id' => 'Driver Id',
            'vehicle_id' => 'Vehicle Id',
            'assigned_by' => 'Assigned By',
            'assigned_at' => 'Assigned At',
            'unassigned_at' => 'Unassigned At',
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
     * Relation: delivery
     */
    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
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

    /**
     * Relation: assignedBy
     */
    public function getAssignedBy()
    {
        return $this->hasOne(User::class, ['id' => 'assigned_by']);
    }

}