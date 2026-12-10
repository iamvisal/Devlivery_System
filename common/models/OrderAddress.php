<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%order_addresses}}`.
 *
 * Pickup / delivery address snapshot taken at order time.
 */
class OrderAddress extends ActiveRecord
{
    const TYPE_PICKUP = "pickup";
    const TYPE_DELIVERY = "delivery";

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%order_addresses}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_id', 'integer'],
            ['order_id', 'required'],
            ['order_id', 'exist', 'targetClass' => Order::class, 'targetAttribute' => ['id']],
            ['address_type', 'trim'],
            ['address_type', 'required'],
            ['address_type', 'string', 'max' => 20],
            ['address_type', 'in', 'range' => ['pickup','delivery']],
            ['recipient_name', 'trim'],
            ['recipient_name', 'required'],
            ['recipient_name', 'string', 'max' => 150],
            ['phone', 'trim'],
            ['phone', 'required'],
            ['phone', 'string', 'max' => 30],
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
            ['notes', 'safe'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'order_id' => 'Order Id',
            'address_type' => 'Address Type',
            'recipient_name' => 'Recipient Name',
            'phone' => 'Phone',
            'address_text' => 'Address Text',
            'province' => 'Province',
            'commune' => 'Commune',
            'district' => 'District',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'notes' => 'Notes',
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
     * Relation: order
     */
    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

}