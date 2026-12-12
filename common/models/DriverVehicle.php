<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $driver_id
 * @property int $vehicle_id
 * @property string $assigned_at
 * @property string|null $unassigned_at
 * @property Driver $driver
 * @property Vehicle $vehicle
 */
class DriverVehicle extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%driver_vehicles}}';
    }

    public function rules(): array
    {
        return [
            [['driver_id', 'vehicle_id'], 'required'],
            [['driver_id', 'vehicle_id'], 'integer'],
            [['driver_id'], 'exist', 'targetClass' => Driver::class, 'targetAttribute' => 'id'],
            [['vehicle_id'], 'exist', 'targetClass' => Vehicle::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'driver_id' => 'Driver',
            'vehicle_id' => 'Vehicle',
            'assigned_at' => 'Assigned at',
            'unassigned_at' => 'Unassigned at',
        ];
    }

    public function getDriver(): ActiveQuery
    {
        return $this->hasOne(Driver::class, ['id' => 'driver_id']);
    }

    public function getVehicle(): ActiveQuery
    {
        return $this->hasOne(Vehicle::class, ['id' => 'vehicle_id']);
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->andWhere(['unassigned_at' => null]);
    }
}
