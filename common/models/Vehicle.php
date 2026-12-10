<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%vehicles}}`.
 *
 * A company or contracted delivery vehicle.
 */
class Vehicle extends ActiveRecord
{
    const TYPE_MOTORBIKE = "motorbike";
    const TYPE_CAR = "car";
    const TYPE_VAN = "van";
    const TYPE_TRUCK = "truck";
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Inactive", 10 => "Active"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%vehicles}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['vehicle_code', 'trim'],
            ['vehicle_code', 'required'],
            ['vehicle_code', 'string', 'max' => 20],
            ['vehicle_code', 'unique'],
            ['plate_number', 'trim'],
            ['plate_number', 'required'],
            ['plate_number', 'string', 'max' => 50],
            ['make', 'trim'],
            ['make', 'string', 'max' => 50],
            ['model', 'trim'],
            ['model', 'string', 'max' => 50],
            ['year', 'trim'],
            ['year', 'string', 'max' => 4],
            ['vehicle_type', 'trim'],
            ['vehicle_type', 'string', 'max' => 50],
            ['vehicle_type', 'in', 'range' => ['motorbike','car','van','truck']],
            ['max_weight_kg', 'number'],
            ['status', 'in', 'range' => [0,10]],
            ['created_by', 'integer'],
            ['created_by', 'required'],
            ['created_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'vehicle_code' => 'Vehicle Code',
            'plate_number' => 'Plate Number',
            'make' => 'Make',
            'model' => 'Model',
            'year' => 'Year',
            'vehicle_type' => 'Vehicle Type',
            'max_weight_kg' => 'Max Weight Kg',
            'status' => 'Status',
            'created_by' => 'Created By',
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
     * Relation: driverAssignments
     */
    public function getDriverAssignments()
    {
        return $this->hasMany(DriverVehicle::class, ['vehicle_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}