<?php

declare(strict_types=1);

namespace common\models;

use common\enums\DriverAvailability;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $license_number
 * @property string $availability_status
 * @property string|null $license_expiry
 * @property string|null $deleted_at
 * @property string $created_at
 * @property string $updated_at
 * @property User $user
 * @property DriverVehicle[] $driverVehicles
 * @property DriverVehicle|null $activeDriverVehicle
 * @property DeliveryAssignment[] $deliveryAssignments
 * @property DriverLocation[] $locations
 */
class Driver extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%drivers}}';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'license_number'], 'required'],
            [['user_id'], 'integer'],
            [['license_number'], 'string', 'max' => 50],
            [['availability_status'], 'in', 'range' => DriverAvailability::values()],
            [['license_expiry'], 'date', 'format' => 'php:Y-m-d'],
            [['deleted_at'], 'safe'],
            [['license_number'], 'unique'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User account',
            'license_number' => 'License number',
            'availability_status' => 'Availability',
            'license_expiry' => 'License expiry',
            'deleted_at' => 'Deleted at',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getDriverVehicles(): ActiveQuery
    {
        return $this->hasMany(DriverVehicle::class, ['driver_id' => 'id']);
    }

    public function getActiveDriverVehicle(): ActiveQuery
    {
        return $this->hasOne(DriverVehicle::class, ['driver_id' => 'id'])
            ->andWhere(['unassigned_at' => null]);
    }

    public function getDeliveryAssignments(): ActiveQuery
    {
        return $this->hasMany(DeliveryAssignment::class, ['driver_id' => 'id']);
    }

    public function getLocations(): ActiveQuery
    {
        return $this->hasMany(DriverLocation::class, ['driver_id' => 'id']);
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->alias('d')
            ->andWhere(['d.deleted_at' => null])
            ->with('user.profile');
    }

    public function softDelete(): bool
    {
        $this->deleted_at = gmdate('Y-m-d H:i:s');
        return $this->save(false, ['deleted_at', 'updated_at']);
    }

    public function getDisplayName(): string
    {
        return $this->user?->getDisplayName() ?? ('Driver #' . $this->id);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::findActive();

        if (!empty($params['q'])) {
            $q = $params['q'];
            $query->innerJoin('{{%users}} u', 'u.id = d.user_id')
                ->leftJoin('{{%user_profiles}} p', 'p.user_id = u.id')
                ->andWhere([
                    'or',
                    ['like', 'd.license_number', $q],
                    ['like', 'u.username', $q],
                    ['like', 'p.full_name', $q],
                ]);
        }

        $query->andFilterWhere(['d.availability_status' => $params['availability_status'] ?? null]);

        return new ActiveDataProvider([
            'query' => $query->orderBy(['d.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
