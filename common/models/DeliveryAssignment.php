<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $delivery_id
 * @property int $driver_id
 * @property int $vehicle_id
 * @property int $assigned_by
 * @property string $assigned_at
 * @property string|null $unassigned_at
 * @property Delivery $delivery
 * @property Driver $driver
 * @property Vehicle $vehicle
 * @property User $assignedBy
 */
class DeliveryAssignment extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%delivery_assignments}}';
    }

    public function rules(): array
    {
        return [
            [['delivery_id', 'driver_id', 'vehicle_id', 'assigned_by'], 'required'],
            [['delivery_id', 'driver_id', 'vehicle_id', 'assigned_by'], 'integer'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'delivery_id' => 'Delivery',
            'driver_id' => 'Driver',
            'vehicle_id' => 'Vehicle',
            'assigned_by' => 'Assigned by',
            'assigned_at' => 'Assigned at',
            'unassigned_at' => 'Unassigned at',
        ];
    }

    public function getDelivery(): ActiveQuery
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    public function getDriver(): ActiveQuery
    {
        return $this->hasOne(Driver::class, ['id' => 'driver_id']);
    }

    public function getVehicle(): ActiveQuery
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

    public function getAssignedBy(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'assigned_by']);
    }

    public function isActive(): bool
    {
        return $this->unassigned_at === null;
    }
}
