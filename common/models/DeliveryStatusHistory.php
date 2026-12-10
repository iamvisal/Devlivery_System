<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_status_history}}`.
 *
 * Append-only status audit trail for a delivery.
 */
class DeliveryStatusHistory extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_status_history}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['delivery_id', 'integer'],
            ['delivery_id', 'required'],
            ['delivery_id', 'exist', 'targetClass' => Delivery::class, 'targetAttribute' => ['id']],
            ['new_status', 'integer'],
            ['new_status', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['note', 'trim'],
            ['note', 'string', 'max' => 255],
            ['changed_at', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'old_status' => 'Old Status',
            'new_status' => 'New Status',
            'driver_id' => 'Driver Id',
            'note' => 'Note',
            'changed_at' => 'Changed At',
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
