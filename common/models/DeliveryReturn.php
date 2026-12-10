<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_returns}}`.
 *
 * Return-to-sender record for a failed delivery.
 */
class DeliveryReturn extends ActiveRecord
{
    const REASON_CUSTOMER_REFUSED = 10;
    const REASON_UNREACHABLE = 20;
    const REASON_CUSTOMER_ABSENT = 30;
    const REASON_OTHER = 40;
    const REASON_MAP = [10 => "Customer refused", 20 => "Unreachable", 30 => "Customer absent", 40 => "Other"];
    const STATUS_PENDING = 10;
    const STATUS_RECEIVED = 20;
    const STATUS_REJECTED = 30;
    const STATUS_MAP = [10 => "Pending", 20 => "Received", 30 => "Rejected"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_returns}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['delivery_id', 'integer'],
            ['delivery_id', 'required'],
            ['delivery_id', 'exist', 'targetClass' => Delivery::class, 'targetAttribute' => ['id']],
            ['reason', 'in', 'range' => [10,20,30,40]],
            ['reason_note', 'safe'],
            ['returned_at', 'safe'],
            ['returned_to', 'trim'],
            ['returned_to', 'string', 'max' => 150],
            ['processed_by', 'integer'],
            ['processed_by', 'required'],
            ['processed_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['status', 'in', 'range' => [10,20,30]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'reason' => 'Reason',
            'reason_note' => 'Reason Note',
            'returned_at' => 'Returned At',
            'returned_to' => 'Returned To',
            'processed_by' => 'Processed By',
            'status' => 'Status',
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
     * Relation: delivery
     */
    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    /**
     * Relation: processedBy
     */
    public function getProcessedBy()
    {
        return $this->hasOne(User::class, ['id' => 'processed_by']);
    }

}