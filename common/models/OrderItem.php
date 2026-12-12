<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $order_id
 * @property string $item_name
 * @property int $quantity
 * @property string $unit_price
 * @property string $subtotal
 * @property string $created_at
 * @property Order $order
 */
class OrderItem extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%order_items}}';
    }

    public function rules(): array
    {
        return [
            [['order_id', 'item_name', 'quantity', 'unit_price'], 'required'],
            [['order_id', 'quantity'], 'integer'],
            [['quantity'], 'integer', 'min' => 1],
            [['unit_price'], 'number', 'min' => 0],
            [['item_name'], 'string', 'max' => 150],
            [['subtotal'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'item_name' => 'Item name',
            'quantity' => 'Quantity',
            'unit_price' => 'Unit price',
            'subtotal' => 'Subtotal',
        ];
    }

    public function beforeValidate(): bool
    {
        if (!parent::beforeValidate()) {
            return false;
        }
        $this->subtotal = number_format((float) $this->quantity * (float) $this->unit_price, 2, '.', '');
        return true;
    }

    public function getOrder(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}
