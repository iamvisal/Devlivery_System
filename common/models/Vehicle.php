<?php

declare(strict_types=1);

namespace common\models;

use common\enums\VehicleStatus;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $plate_number
 * @property string $vehicle_type
 * @property string|null $model
 * @property string $status
 * @property string|null $deleted_at
 * @property string $created_at
 * @property string $updated_at
 * @property DriverVehicle[] $driverVehicles
 * @property DriverVehicle|null $activeDriverVehicle
 */
class Vehicle extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%vehicles}}';
    }

    public function rules(): array
    {
        return [
            [['plate_number', 'vehicle_type'], 'required'],
            [['plate_number'], 'string', 'max' => 30],
            [['vehicle_type'], 'string', 'max' => 50],
            [['model'], 'string', 'max' => 100],
            [['status'], 'in', 'range' => VehicleStatus::values()],
            [['deleted_at'], 'safe'],
            [['plate_number'], 'unique'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'plate_number' => 'Plate number',
            'vehicle_type' => 'Vehicle type',
            'model' => 'Model',
            'status' => 'Status',
            'deleted_at' => 'Deleted at',
        ];
    }

    public function getDriverVehicles(): ActiveQuery
    {
        return $this->hasMany(DriverVehicle::class, ['vehicle_id' => 'id']);
    }

    public function getActiveDriverVehicle(): ActiveQuery
    {
        return $this->hasOne(DriverVehicle::class, ['vehicle_id' => 'id'])
            ->andWhere(['unassigned_at' => null]);
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->andWhere(['deleted_at' => null]);
    }

    public function softDelete(): bool
    {
        $this->deleted_at = gmdate('Y-m-d H:i:s');
        return $this->save(false, ['deleted_at', 'updated_at']);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::findActive();

        $query->andFilterWhere(['like', 'plate_number', $params['q'] ?? ''])
            ->andFilterWhere(['like', 'vehicle_type', $params['q'] ?? ''])
            ->andFilterWhere(['status' => $params['status'] ?? null]);

        return new ActiveDataProvider([
            'query' => $query->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
