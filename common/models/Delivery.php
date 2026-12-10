<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%deliveries}}`.
 *
 * The physical delivery leg of an order.
 */
class Delivery extends ActiveRecord
{
    const STATUS_PENDING = 10;
    const STATUS_ASSIGNED = 20;
    const STATUS_PICKED_UP = 30;
    const STATUS_OUT_FOR_DELIVERY = 40;
    const STATUS_DELIVERED = 50;
    const STATUS_FAILED = 60;
    const STATUS_CANCELLED = 70;
    const STATUS_RETURNED = 80;
    const STATUS_MAP = [10 => "Pending", 20 => "Assigned", 30 => "Picked up", 40 => "Out for delivery", 50 => "Delivered", 60 => "Failed", 70 => "Cancelled", 80 => "Returned"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%deliveries}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_id', 'integer'],
            ['order_id', 'required'],
            ['order_id', 'exist', 'targetClass' => Order::class, 'targetAttribute' => ['id']],
            ['delivery_code', 'trim'],
            ['delivery_code', 'required'],
            ['delivery_code', 'string', 'max' => 30],
            ['delivery_code', 'unique'],
            ['status', 'in', 'range' => [10,20,30,40,50,60,70,80]],
            ['fee', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['scheduled_at', 'safe'],
            ['delivered_at', 'safe'],
            ['cancelled_at', 'safe'],
            ['notes', 'safe'],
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
            'order_id' => 'Order Id',
            'delivery_code' => 'Delivery Code',
            'status' => 'Status',
            'fee' => 'Fee',
            'currency' => 'Currency',
            'scheduled_at' => 'Scheduled At',
            'delivered_at' => 'Delivered At',
            'cancelled_at' => 'Cancelled At',
            'notes' => 'Notes',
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
     * Relation: order
     */
    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    /**
     * Relation: activeAssignment
     */
    public function getActiveAssignment()
    {
        return $this->hasOne(DeliveryAssignment::class, ['delivery_id' => 'id'])->andWhere(['status' => DeliveryAssignment::STATUS_ACTIVE]);
    }

    /**
     * Relation: payment
     */
    public function getPayment()
    {
        return $this->hasOne(Payment::class, ['delivery_id' => 'id']);
    }

    /**
     * Relation: statusHistory
     */
    public function getStatusHistory()
    {
        return $this->hasMany(DeliveryStatusHistory::class, ['delivery_id' => 'id']);
    }

    /**
     * Relation: proofs
     */
    public function getProofs()
    {
        return $this->hasMany(DeliveryProof::class, ['delivery_id' => 'id']);
    }

    /**
     * Relation: attempts
     */
    public function getAttempts()
    {
        return $this->hasMany(DeliveryAttempt::class, ['delivery_id' => 'id']);
    }

    /**
     * Relation: returns
     */
    public function getReturns()
    {
        return $this->hasOne(DeliveryReturn::class, ['delivery_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}