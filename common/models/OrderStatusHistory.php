<?php

declare(strict_types=1);

namespace common\models;

use common\enums\OrderStatus;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $order_id
 * @property string|null $old_status
 * @property string $new_status
 * @property int $changed_by
 * @property string|null $remarks
 * @property string $created_at
 * @property Order $order
 * @property User $changedBy
 */
class OrderStatusHistory extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%order_status_history}}';
    }

    public function rules(): array
    {
        return [
            [['order_id', 'new_status', 'changed_by'], 'required'],
            [['order_id', 'changed_by'], 'integer'],
            [['old_status', 'new_status'], 'in', 'range' => OrderStatus::values()],
            [['remarks'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'old_status' => 'From',
            'new_status' => 'To',
            'changed_by' => 'Changed by',
            'remarks' => 'Remarks',
            'created_at' => 'When',
        ];
    }

    public function getOrder(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getChangedBy(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'changed_by']);
    }
}
