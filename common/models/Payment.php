<?php

declare(strict_types=1);

namespace common\models;

use common\enums\PaymentMethod;
use common\enums\PaymentStatus;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $received_by
 * @property string $amount
 * @property string $payment_method
 * @property string $payment_status
 * @property string|null $paid_at
 * @property string|null $remarks
 * @property string $created_at
 * @property string $updated_at
 * @property Order $order
 * @property User|null $receiver
 */
class Payment extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%payments}}';
    }

    public function rules(): array
    {
        return [
            [['order_id', 'amount', 'payment_method', 'payment_status'], 'required'],
            [['order_id', 'received_by'], 'integer'],
            [['amount'], 'number', 'min' => 0],
            [['payment_method'], 'in', 'range' => PaymentMethod::values()],
            [['payment_status'], 'in', 'range' => PaymentStatus::values()],
            [['paid_at'], 'safe'],
            [['remarks'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'order_id' => 'Order',
            'received_by' => 'Received by',
            'amount' => 'Amount',
            'payment_method' => 'Method',
            'payment_status' => 'Status',
            'paid_at' => 'Paid at',
            'remarks' => 'Remarks',
        ];
    }

    public function getOrder(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getReceiver(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'received_by']);
    }

    public function getStatusLabel(): string
    {
        return PaymentStatus::labels()[$this->payment_status] ?? $this->payment_status;
    }

    public function getMethodLabel(): string
    {
        return PaymentMethod::labels()[$this->payment_method] ?? $this->payment_method;
    }

    public function getStatusBadge(): string
    {
        return PaymentStatus::badgeClass($this->payment_status);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::find()->alias('p')->with(['order.customer', 'receiver']);

        $q = $params['q'] ?? '';
        if (!empty($q) || !empty($params['customer_id'])) {
            $query->innerJoin('{{%orders}} o', 'o.id = p.order_id');
        }
        $query->andFilterWhere(['like', 'o.order_number', $q]);
        if (!empty($params['customer_id'])) {
            $query->andWhere(['o.customer_id' => $params['customer_id']]);
        }
        $query->andFilterWhere(['p.payment_status' => $params['payment_status'] ?? null])
            ->andFilterWhere(['p.payment_method' => $params['payment_method'] ?? null]);

        return new ActiveDataProvider([
            'query' => $query->orderBy(['p.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
