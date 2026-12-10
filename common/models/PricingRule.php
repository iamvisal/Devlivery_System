<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%pricing_rules}}`.
 *
 * Per-zone pricing rule (base fee, per-km, time or volume rate).
 */
class PricingRule extends ActiveRecord
{
    const TYPE_BASE_FEE = "base_fee";
    const TYPE_PER_KM = "per_km";
    const TYPE_TIME = "time";
    const TYPE_VOLUME = "volume";
    const IS_INACTIVE = 0;
    const IS_ACTIVE = 10;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%pricing_rules}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['zone_id', 'integer'],
            ['zone_id', 'required'],
            ['zone_id', 'exist', 'targetClass' => DeliveryZone::class, 'targetAttribute' => ['id']],
            ['rule_type', 'trim'],
            ['rule_type', 'required'],
            ['rule_type', 'string', 'max' => 30],
            ['rule_type', 'in', 'range' => ['base_fee','per_km','time','volume']],
            ['min_value', 'number'],
            ['max_value', 'number'],
            ['rate', 'required'],
            ['rate', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['is_active', 'in', 'range' => [0,10]],
            ['valid_from', 'safe'],
            ['valid_until', 'safe'],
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
            'zone_id' => 'Zone Id',
            'rule_type' => 'Rule Type',
            'min_value' => 'Min Value',
            'max_value' => 'Max Value',
            'rate' => 'Rate',
            'currency' => 'Currency',
            'is_active' => 'Is Active',
            'valid_from' => 'Valid From',
            'valid_until' => 'Valid Until',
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
     * Relation: zone
     */
    public function getZone()
    {
        return $this->hasOne(DeliveryZone::class, ['id' => 'zone_id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}