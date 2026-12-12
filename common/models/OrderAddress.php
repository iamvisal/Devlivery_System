<?php

declare(strict_types=1);

namespace common\models;

use common\enums\AddressType;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $order_id
 * @property string $address_type
 * @property string|null $recipient_name
 * @property string|null $recipient_phone
 * @property string $full_address
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $created_at
 * @property Order $order
 */
class OrderAddress extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%order_addresses}}';
    }

    public function rules(): array
    {
        return [
            [['order_id', 'address_type', 'full_address'], 'required'],
            [['order_id'], 'integer'],
            [['address_type'], 'in', 'range' => AddressType::values()],
            [['recipient_name'], 'string', 'max' => 150],
            [['recipient_phone'], 'string', 'max' => 30],
            [['full_address'], 'string'],
            [['latitude'], 'number', 'min' => -90, 'max' => 90],
            [['longitude'], 'number', 'min' => -180, 'max' => 180],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'address_type' => 'Address type',
            'recipient_name' => 'Recipient name',
            'recipient_phone' => 'Recipient phone',
            'full_address' => 'Full address',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
        ];
    }

    public function getOrder(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getTypeLabel(): string
    {
        return AddressType::labels()[$this->address_type] ?? $this->address_type;
    }
}
