<?php

declare(strict_types=1);

namespace common\models;

use common\enums\OrderStatus;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $order_number
 * @property string $tracking_number
 * @property int $customer_id
 * @property int $created_by
 * @property string $delivery_fee
 * @property string $total_amount
 * @property string $status
 * @property string|null $notes
 * @property string $created_at
 * @property string $updated_at
 * @property Customer $customer
 * @property User $creator
 * @property OrderItem[] $items
 * @property OrderAddress[] $addresses
 * @property OrderStatusHistory[] $statusHistory
 * @property Delivery|null $delivery
 * @property Payment|null $payment
 */
class Order extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%orders}}';
    }

    public function rules(): array
    {
        return [
            [['customer_id', 'created_by', 'status'], 'required'],
            [['customer_id', 'created_by'], 'integer'],
            [['delivery_fee', 'total_amount'], 'number', 'min' => 0],
            [['status'], 'in', 'range' => OrderStatus::values()],
            [['notes'], 'string'],
            [['customer_id'], 'exist', 'targetClass' => Customer::class, 'targetAttribute' => 'id'],
            [['created_by'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            [['order_number', 'tracking_number'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'order_number' => 'Order number',
            'tracking_number' => 'Tracking number',
            'customer_id' => 'Customer',
            'created_by' => 'Created by',
            'delivery_fee' => 'Delivery fee',
            'total_amount' => 'Total amount',
            'status' => 'Status',
            'notes' => 'Notes',
            'created_at' => 'Created',
            'updated_at' => 'Updated',
        ];
    }

    public function getCustomer(): ActiveQuery
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

    public function getCreator(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getItems(): ActiveQuery
    {
        return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
    }

    public function getAddresses(): ActiveQuery
    {
        return $this->hasMany(OrderAddress::class, ['order_id' => 'id']);
    }

    public function getDeliveryAddress(): ActiveQuery
    {
        return $this->hasOne(OrderAddress::class, ['order_id' => 'id'])
            ->andWhere(['address_type' => 'delivery']);
    }

    public function getPickupAddress(): ActiveQuery
    {
        return $this->hasOne(OrderAddress::class, ['order_id' => 'id'])
            ->andWhere(['address_type' => 'pickup']);
    }

    public function getStatusHistory(): ActiveQuery
    {
        return $this->hasMany(OrderStatusHistory::class, ['order_id' => 'id'])
            ->orderBy(['id' => SORT_ASC]);
    }

    public function getDelivery(): ActiveQuery
    {
        return $this->hasOne(Delivery::class, ['order_id' => 'id']);
    }

    public function getPayment(): ActiveQuery
    {
        return $this->hasOne(Payment::class, ['order_id' => 'id']);
    }

    public function getStatusLabel(): string
    {
        return OrderStatus::labels()[$this->status] ?? $this->status;
    }

    public function getStatusBadge(): string
    {
        return OrderStatus::badgeClass($this->status);
    }

    public function canTransitionTo(string $status): bool
    {
        return OrderStatus::canTransition($this->status, $status);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::find()->alias('o')->with(['customer', 'payment', 'delivery']);

        $q = $params['q'] ?? '';
        $query->andFilterWhere([
            'or',
            ['like', 'o.order_number', $q],
            ['like', 'o.tracking_number', $q],
        ]);

        if (!empty($params['customer_id'])) {
            $query->andWhere(['o.customer_id' => $params['customer_id']]);
        }

        $query->andFilterWhere(['o.status' => $params['status'] ?? null]);

        if (!empty($params['date_from'])) {
            $query->andWhere(['>=', 'o.created_at', $params['date_from'] . ' 00:00:00']);
        }
        if (!empty($params['date_to'])) {
            $query->andWhere(['<=', 'o.created_at', $params['date_to'] . ' 23:59:59']);
        }

        return new ActiveDataProvider([
            'query' => $query->orderBy(['o.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
