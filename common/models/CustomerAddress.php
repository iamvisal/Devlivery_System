<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%customer_addresses}}`.
 *
 * Saved address book entry for a customer.
 */
class CustomerAddress extends ActiveRecord
{
    const IS_NOT_PRIMARY = 0;
    const IS_PRIMARY = 1;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%customer_addresses}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['customer_id', 'integer'],
            ['customer_id', 'required'],
            ['customer_id', 'exist', 'targetClass' => Customer::class, 'targetAttribute' => ['id']],
            ['label', 'trim'],
            ['label', 'string', 'max' => 50],
            ['address_text', 'trim'],
            ['address_text', 'required'],
            ['address_text', 'string', 'max' => 255],
            ['province', 'trim'],
            ['province', 'string', 'max' => 100],
            ['commune', 'trim'],
            ['commune', 'string', 'max' => 100],
            ['district', 'trim'],
            ['district', 'string', 'max' => 100],
            ['latitude', 'number'],
            ['longitude', 'number'],
            ['is_primary', 'in', 'range' => [0,1]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'customer_id' => 'Customer Id',
            'label' => 'Label',
            'address_text' => 'Address Text',
            'province' => 'Province',
            'commune' => 'Commune',
            'district' => 'District',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'is_primary' => 'Is Primary',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At'
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }


    /**
     * Relation: customer
     */
    public function getCustomer()
    {
        return $this->hasOne(Customer::class, ['id' => 'customer_id']);
    }

}