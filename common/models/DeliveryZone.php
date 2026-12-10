<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_zones}}`.
 *
 * Geographic delivery zone with base pricing.
 */
class DeliveryZone extends ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Inactive", 10 => "Active"];
    const CURRENCIES = ["USD", "KHR"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_zones}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['zone_code', 'trim'],
            ['zone_code', 'required'],
            ['zone_code', 'string', 'max' => 20],
            ['zone_code', 'unique'],
            ['name', 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 100],
            ['description', 'safe'],
            ['base_fee', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['min_per_km', 'number'],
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
            'zone_code' => 'Zone Code',
            'name' => 'Name',
            'description' => 'Description',
            'base_fee' => 'Base Fee',
            'currency' => 'Currency',
            'min_per_km' => 'Min Per Km',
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
     * Relation: pricingRules
     */
    public function getPricingRules()
    {
        return $this->hasMany(PricingRule::class, ['zone_id' => 'id']);
    }

    /**
     * Relation: geofenceEvents
     */
    public function getGeofenceEvents()
    {
        return $this->hasMany(GeofenceEvent::class, ['zone_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}