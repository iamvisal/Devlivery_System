<?php

declare(strict_types=1);

namespace backend\models;

use common\models\Order;
use common\services\DeliveryService;
use yii\base\Model;

class DeliveryForm extends Model
{
    public string $scheduled_at = '';
    public string $remarks = '';

    public function rules(): array
    {
        return [
            [['scheduled_at'], 'safe'],
            [['remarks'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'scheduled_at' => 'Scheduled pickup (local time)',
            'remarks' => 'Remarks',
        ];
    }

    public function create(Order $order, int $actorId): \common\models\Delivery
    {
        return (new DeliveryService())->createForOrder(
            $order,
            $this->scheduled_at !== '' ? $this->scheduled_at : null,
            $this->remarks !== '' ? $this->remarks : null,
            $actorId,
        );
    }
}
