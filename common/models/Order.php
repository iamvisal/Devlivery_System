<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%orders}}`.
 *
 * A customer order awaiting delivery.
 */
class Order extends ActiveRecord
{
    const STATUS_PENDING = 10;
    const STATUS_CONFIRMED = 20;
    const STATUS_PREPARING = 30;
    const STATUS_READY = 40;
    const STATUS_OUT_FOR_DELIVERY = 50;
    const STATUS_DELIVERED = 60;
    const STATUS_CANCELLED = 70;
    const STATUS_RETURNED = 80;
    const STATUS_FAILED = 90;
    const STATUS_MAP = [10 => "Pending", 20 => "Confirmed", 30 => "Preparing", 40 => "Ready", 50 => "Out for delivery", 60 => "Delivered", 70 => "Cancelled", 80 => "Returned", 90 => "Failed"];

    // Payment responsibility: who pays the delivery fee.
    //   'sender'    = sender pays upfront (default)
    //   'recipient' = recipient pays on delivery (COD)
    const PAYMENT_RESPONSIBILITY_SENDER = 'sender';
    const PAYMENT_RESPONSIBILITY_RECIPIENT = 'recipient';
    const PAYMENT_RESPONSIBILITY_MAP = [
        self::PAYMENT_RESPONSIBILITY_SENDER => 'Sender',
        self::PAYMENT_RESPONSIBILITY_RECIPIENT => 'Recipient',
    ];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%orders}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_number', 'trim'],
            ['order_number', 'required'],
            ['order_number', 'string', 'max' => 30],
            ['order_number', 'unique'],
            ['tracking_number', 'trim'],
            ['tracking_number', 'required'],
            ['tracking_number', 'string', 'max' => 30],
            ['tracking_number', 'unique'],
            // idempotency_key is nullable and unique — used by guest bookings to
            // prevent duplicate order creation on retry (page refresh, etc.).
            ['idempotency_key', 'string', 'max' => 64],
            ['idempotency_key', 'unique', 'filter' => function ($query) {
                $query->andWhere(['not', ['idempotency_key' => null]]);
            }],
            ['customer_id', 'integer'],
            ['customer_id', 'required'],
            ['customer_id', 'exist', 'targetClass' => Customer::class, 'targetAttribute' => ['id']],
            ['status', 'in', 'range' => [10,20,30,40,50,60,70,80,90]],
            ['notes', 'safe'],
            ['subtotal', 'number'],
            ['delivery_fee', 'number'],
            ['discount_amount', 'number'],
            ['total_amount', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            // Who pays the delivery fee: 'sender' (default) or 'recipient' (COD).
            ['payment_responsibility', 'trim'],
            ['payment_responsibility', 'string', 'max' => 20],
            ['payment_responsibility', 'in', 'range' => [self::PAYMENT_RESPONSIBILITY_SENDER, self::PAYMENT_RESPONSIBILITY_RECIPIENT]],
            // created_by is nullable for guest bookings (no linked user).
            ['created_by', 'integer'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'order_number' => 'Order Number',
            'tracking_number' => 'Tracking Number',
            'idempotency_key' => 'Idempotency Key',
            'customer_id' => 'Customer Id',
            'status' => 'Status',
            'notes' => 'Notes',
            'subtotal' => 'Subtotal',
            'delivery_fee' => 'Delivery Fee',
            'discount_amount' => 'Discount Amount',
            'total_amount' => 'Total Amount',
            'currency' => 'Currency',
            'payment_responsibility' => 'Payment Responsibility',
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
     * Relation: customer
     */
    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

    /**
     * Relation: items
     */
    public function getItems()
    {
        return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
    }

    /**
     * Relation: addresses
     */
    public function getAddresses()
    {
        return $this->hasMany(OrderAddress::class, ['order_id' => 'id']);
    }

    /**
     * Relation: statusHistory
     */
    public function getStatusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, ['order_id' => 'id']);
    }

    /**
     * Relation: delivery
     */
    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['order_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}