<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_attempts}}`.
 *
 * One delivery attempt recorded by a driver.
 */
class DeliveryAttempt extends ActiveRecord
{
    const OUTCOME_SUCCESS = 10;
    const OUTCOME_CUSTOMER_ABSENT = 20;
    const OUTCOME_ADDRESS_PROBLEM = 30;
    const OUTCOME_CUSTOMER_REFUSED = 40;
    const OUTCOME_OTHER = 50;
    const OUTCOME_MAP = [10 => "Success", 20 => "Customer absent", 30 => "Address problem", 40 => "Customer refused", 50 => "Other"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_attempts}}';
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
            ['attempted_at', 'safe'],
            ['outcome', 'in', 'range' => [10,20,30,40,50]],
            ['note', 'trim'],
            ['note', 'string', 'max' => 255],
            ['latitude', 'number'],
            ['longitude', 'number'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'driver_id' => 'Driver Id',
            'attempted_at' => 'Attempted At',
            'outcome' => 'Outcome',
            'note' => 'Note',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'created_at' => 'Created At'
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


    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // This table has created_at only (no updated_at column).
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                ],
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }
}
