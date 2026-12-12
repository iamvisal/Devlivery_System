<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $label
 * @property string $address
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int $is_default
 * @property string $created_at
 * @property string $updated_at
 * @property Customer $customer
 */
class CustomerAddress extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%customer_addresses}}';
    }

    public function rules(): array
    {
        return [
            [['customer_id', 'label', 'address'], 'required'],
            [['customer_id'], 'integer'],
            [['is_default'], 'boolean'],
            [['label'], 'string', 'max' => 50],
            [['address'], 'string'],
            [['latitude'], 'number', 'min' => -90, 'max' => 90],
            [['longitude'], 'number', 'min' => -180, 'max' => 180],
            [['customer_id'], 'exist', 'targetClass' => Customer::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'customer_id' => 'Customer',
            'label' => 'Label',
            'address' => 'Address',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'is_default' => 'Default address',
        ];
    }

    public function getCustomer(): ActiveQuery
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }
}
