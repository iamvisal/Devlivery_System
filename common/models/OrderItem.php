<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%order_items}}`.
 *
 * A single line item on an order.
 */
class OrderItem extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%order_items}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_id', 'integer'],
            ['order_id', 'required'],
            ['order_id', 'exist', 'targetClass' => Order::class, 'targetAttribute' => ['id']],
            ['product_name', 'trim'],
            ['product_name', 'required'],
            ['product_name', 'string', 'max' => 255],
            ['quantity', 'number'],
            ['unit_price', 'required'],
            ['unit_price', 'number'],
            ['line_total', 'required'],
            ['line_total', 'number'],
            ['notes', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'order_id' => 'Order Id',
            'position' => 'Position',
            'product_name' => 'Product Name',
            'quantity' => 'Quantity',
            'unit_price' => 'Unit Price',
            'line_total' => 'Line Total',
            'notes' => 'Notes',
            'created_at' => 'Created At'
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // order_items has created_at only (no updated_at column).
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

}