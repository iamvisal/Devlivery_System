<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $contact_name
 * @property string|null $phone
 * @property string|null $relationship
 * @property string $created_at
 * @property string $updated_at
 * @property Customer $customer
 */
class CustomerContact extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%customer_contacts}}';
    }

    public function rules(): array
    {
        return [
            [['customer_id', 'contact_name'], 'required'],
            [['customer_id'], 'integer'],
            [['contact_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['relationship'], 'string', 'max' => 100],
            [['customer_id'], 'exist', 'targetClass' => Customer::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'customer_id' => 'Customer',
            'contact_name' => 'Contact name',
            'phone' => 'Phone',
            'relationship' => 'Relationship',
        ];
    }

    public function getCustomer(): ActiveQuery
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }
}
