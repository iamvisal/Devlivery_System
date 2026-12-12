<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\data\ActiveDataProvider;

/**
 * @property int $id
 * @property string $customer_code
 * @property string $customer_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $notes
 * @property string|null $deleted_at
 * @property string $created_at
 * @property string $updated_at
 * @property CustomerAddress[] $addresses
 * @property CustomerContact[] $contacts
 * @property Order[] $orders
 */
class Customer extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%customers}}';
    }

    public function rules(): array
    {
        return [
            [['customer_name'], 'required'],
            [['customer_code'], 'string', 'max' => 30],
            [['customer_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['notes'], 'string'],
            [['customer_code'], 'unique'],
            [['deleted_at'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'customer_code' => 'Customer code',
            'customer_name' => 'Customer name',
            'phone' => 'Phone',
            'email' => 'Email',
            'notes' => 'Notes',
            'deleted_at' => 'Deleted at',
        ];
    }

    public function getAddresses(): ActiveQuery
    {
        return $this->hasMany(CustomerAddress::class, ['customer_id' => 'id'])->orderBy(['is_default' => SORT_DESC, 'id' => SORT_ASC]);
    }

    public function getContacts(): ActiveQuery
    {
        return $this->hasMany(CustomerContact::class, ['customer_id' => 'id']);
    }

    public function getOrders(): ActiveQuery
    {
        return $this->hasMany(Order::class, ['customer_id' => 'id']);
    }

    public function getDefaultAddress(): ?CustomerAddress
    {
        foreach ($this->addresses as $address) {
            if ((int) $address->is_default === 1) {
                return $address;
            }
        }
        return $this->addresses[0] ?? null;
    }

    public static function findActive(): ActiveQuery
    {
        return static::find()->andWhere(['deleted_at' => null]);
    }

    public function softDelete(): bool
    {
        $this->deleted_at = gmdate('Y-m-d H:i:s');
        return $this->save(false, ['deleted_at', 'updated_at']);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::find()->andWhere(['deleted_at' => null]);

        $query->andFilterWhere([
            'or',
            ['like', 'customer_code', $params['q'] ?? ''],
            ['like', 'customer_name', $params['q'] ?? ''],
            ['like', 'phone', $params['q'] ?? ''],
            ['like', 'email', $params['q'] ?? ''],
        ]);

        return new ActiveDataProvider([
            'query' => $query->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
