<?php

declare(strict_types=1);

namespace common\models;

use common\enums\DeliveryStatus;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $delivery_id
 * @property string|null $old_status
 * @property string $new_status
 * @property int $changed_by
 * @property string|null $remarks
 * @property string $created_at
 * @property Delivery $delivery
 * @property User $changedBy
 */
class DeliveryStatusHistory extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%delivery_status_history}}';
    }

    public function rules(): array
    {
        return [
            [['delivery_id', 'new_status', 'changed_by'], 'required'],
            [['delivery_id', 'changed_by'], 'integer'],
            [['old_status', 'new_status'], 'in', 'range' => DeliveryStatus::values()],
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

    public function getDelivery(): ActiveQuery
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    public function getChangedBy(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'changed_by']);
    }
}
