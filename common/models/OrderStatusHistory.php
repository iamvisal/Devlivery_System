<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%order_status_history}}`.
 *
 * Append-only status audit trail for an order.
 */
class OrderStatusHistory extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%order_status_history}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_id', 'integer'],
            ['order_id', 'required'],
            ['order_id', 'exist', 'targetClass' => Order::class, 'targetAttribute' => ['id']],
            ['new_status', 'integer'],
            ['new_status', 'required'],
            ['changed_by', 'integer'],
            ['changed_by', 'required'],
            ['changed_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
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
            'order_id' => 'Order Id',
            'old_status' => 'Old Status',
            'new_status' => 'New Status',
            'changed_by' => 'Changed By',
            'note' => 'Note',
            'changed_at' => 'Changed At',
            'created_at' => 'Created At'
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // order_status_history has created_at only (no updated_at column).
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

    /**
     * Relation: order
     */
    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    /**
     * Relation: changedBy
     */
    public function getChangedBy()
    {
        return $this->hasOne(User::class, ['id' => 'changed_by']);
    }

}