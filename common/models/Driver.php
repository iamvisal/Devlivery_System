<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%drivers}}`.
 *
 * A delivery driver linked to a staff user account.
 */
class Driver extends ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Inactive", 10 => "Active"];
    const AVAILABILITY_UNAVAILABLE = 0;
    const AVAILABILITY_AVAILABLE = 10;
    const AVAILABILITY_ON_DELIVERY = 20;
    const AVAILABILITY_MAP = [0 => "Unavailable", 10 => "Available", 20 => "On delivery"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%drivers}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'integer'],
            ['user_id', 'required'],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['driver_code', 'trim'],
            ['driver_code', 'required'],
            ['driver_code', 'string', 'max' => 20],
            ['driver_code', 'unique'],
            ['license_number', 'trim'],
            ['license_number', 'string', 'max' => 50],
            ['status', 'in', 'range' => [0,10]],
            ['availability', 'in', 'range' => [0,10,20]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'user_id' => 'User Id',
            'driver_code' => 'Driver Code',
            'license_number' => 'License Number',
            'status' => 'Status',
            'availability' => 'Availability',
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
     * Relation: user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Relation: vehicleAssignments
     */
    public function getVehicleAssignments()
    {
        return $this->hasMany(DriverVehicle::class, ['driver_id' => 'id']);
    }

    /**
     * Relation: locationSessions
     */
    public function getLocationSessions()
    {
        return $this->hasMany(DriverLocationSession::class, ['driver_id' => 'id']);
    }

    /**
     * Relation: cashCollections
     */
    public function getCashCollections()
    {
        return $this->hasMany(DriverCashCollection::class, ['driver_id' => 'id']);
    }

}