<?php

declare(strict_types=1);

namespace common\models;

use common\enums\DeliveryStatus;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $order_id
 * @property string $delivery_number
 * @property string $status
 * @property string|null $scheduled_at
 * @property string|null $picked_up_at
 * @property string|null $delivered_at
 * @property string|null $remarks
 * @property string $created_at
 * @property string $updated_at
 * @property Order $order
 * @property DeliveryAssignment[] $assignments
 * @property DeliveryAssignment|null $activeAssignment
 * @property DeliveryStatusHistory[] $statusHistory
 * @property DeliveryProof[] $proofs
 * @property DeliveryAttempt[] $attempts
 */
class Delivery extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%deliveries}}';
    }

    public function rules(): array
    {
        return [
            [['order_id', 'status'], 'required'],
            [['order_id'], 'integer'],
            [['status'], 'in', 'range' => DeliveryStatus::values()],
            [['scheduled_at', 'picked_up_at', 'delivered_at'], 'safe'],
            [['remarks'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'delivery_number' => 'Delivery number',
            'order_id' => 'Order',
            'status' => 'Status',
            'scheduled_at' => 'Scheduled at',
            'picked_up_at' => 'Picked up at',
            'delivered_at' => 'Delivered at',
            'remarks' => 'Remarks',
            'created_at' => 'Created',
        ];
    }

    public function getOrder(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getAssignments(): ActiveQuery
    {
        return $this->hasMany(DeliveryAssignment::class, ['delivery_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    public function getActiveAssignment(): ActiveQuery
    {
        return $this->hasOne(DeliveryAssignment::class, ['delivery_id' => 'id'])
            ->andWhere(['unassigned_at' => null]);
    }

    public function getStatusHistory(): ActiveQuery
    {
        return $this->hasMany(DeliveryStatusHistory::class, ['delivery_id' => 'id'])
            ->orderBy(['id' => SORT_ASC]);
    }

    public function getProofs(): ActiveQuery
    {
        return $this->hasMany(DeliveryProof::class, ['delivery_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    public function getAttempts(): ActiveQuery
    {
        return $this->hasMany(DeliveryAttempt::class, ['delivery_id' => 'id'])
            ->orderBy(['attempt_number' => SORT_ASC]);
    }

    public function getStatusLabel(): string
    {
        return DeliveryStatus::labels()[$this->status] ?? $this->status;
    }

    public function getStatusBadge(): string
    {
        return DeliveryStatus::badgeClass($this->status);
    }

    public function canTransitionTo(string $status): bool
    {
        return DeliveryStatus::canTransition($this->status, $status);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::find()->alias('d')->with(['order.customer', 'activeAssignment.driver.user.profile', 'activeAssignment.vehicle']);

        $q = $params['q'] ?? '';
        $query->andFilterWhere([
            'or',
            ['like', 'd.delivery_number', $q],
            ['like', 'o.order_number', $q],
            ['like', 'o.tracking_number', $q],
        ]);

        if (!empty($q) || !empty($params['customer_id'])) {
            $query->innerJoin('{{%orders}} o', 'o.id = d.order_id');
        }
        if (!empty($params['customer_id'])) {
            $query->andWhere(['o.customer_id' => $params['customer_id']]);
        }

        $query->andFilterWhere(['d.status' => $params['status'] ?? null]);

        return new ActiveDataProvider([
            'query' => $query->orderBy(['d.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
