<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $delivery_id
 * @property int $attempt_number
 * @property string $failure_reason
 * @property string|null $remarks
 * @property string $attempted_at
 * @property Delivery $delivery
 */
class DeliveryAttempt extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%delivery_attempts}}';
    }

    public function rules(): array
    {
        return [
            [['delivery_id', 'attempt_number', 'failure_reason'], 'required'],
            [['delivery_id', 'attempt_number'], 'integer'],
            [['failure_reason'], 'string', 'max' => 100],
            [['remarks'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'attempt_number' => 'Attempt #',
            'failure_reason' => 'Failure reason',
            'remarks' => 'Remarks',
            'attempted_at' => 'Attempted at',
        ];
    }

    public function getDelivery(): ActiveQuery
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }
}
