<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%customer_contacts}}`.
 *
 * Secondary contact person for a customer.
 */
class CustomerContact extends ActiveRecord
{
    const IS_NOT_DEFAULT = 0;
    const IS_DEFAULT = 1;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%customer_contacts}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['customer_id', 'integer'],
            ['customer_id', 'required'],
            ['customer_id', 'exist', 'targetClass' => Customer::class, 'targetAttribute' => ['id']],
            ['name', 'trim'],
            ['name', 'string', 'max' => 150],
            ['relationship', 'trim'],
            ['relationship', 'string', 'max' => 50],
            ['phone', 'trim'],
            ['phone', 'required'],
            ['phone', 'string', 'max' => 30],
            ['is_default', 'in', 'range' => [0,1]],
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
            'name' => 'Name',
            'relationship' => 'Relationship',
            'phone' => 'Phone',
            'is_default' => 'Is Default',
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