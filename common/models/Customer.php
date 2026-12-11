<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%customers}}`.
 *
 * A delivery customer (may or may not be linked to a registered user account).
 */
class Customer extends ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Inactive", 10 => "Active"];

    // Customer type: 'guest' = placed an order without registering; 'registered' = has a linked user account.
    const CUSTOMER_TYPE_GUEST = 'guest';
    const CUSTOMER_TYPE_REGISTERED = 'registered';
    const CUSTOMER_TYPE_MAP = [
        self::CUSTOMER_TYPE_GUEST => 'Guest',
        self::CUSTOMER_TYPE_REGISTERED => 'Registered',
    ];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%customers}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            // user_id is nullable for guest customers.
            ['user_id', 'integer'],
            ['customer_code', 'trim'],
            ['customer_code', 'required'],
            ['customer_code', 'string', 'max' => 20],
            ['customer_code', 'unique'],
            ['customer_type', 'trim'],
            ['customer_type', 'required'],
            ['customer_type', 'string', 'max' => 20],
            ['customer_type', 'in', 'range' => [self::CUSTOMER_TYPE_GUEST, self::CUSTOMER_TYPE_REGISTERED]],
            ['name', 'trim'],
            ['name', 'required'],
            ['name', 'string', 'max' => 150],
            ['phone', 'trim'],
            ['phone', 'required'],
            ['phone', 'string', 'max' => 30],
            ['email', 'trim'],
            ['email', 'string', 'max' => 255],
            ['notes', 'safe'],
            ['status', 'in', 'range' => [0,10]],
            // created_by is nullable for guest-created customers.
            ['created_by', 'integer'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'user_id' => 'User Id',
            'customer_code' => 'Customer Code',
            'customer_type' => 'Customer Type',
            'name' => 'Name',
            'phone' => 'Phone',
            'email' => 'Email',
            'notes' => 'Notes',
            'status' => 'Status',
            'created_by' => 'Created By',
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
     * Relation: user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Relation: addresses
     */
    public function getAddresses()
    {
        return $this->hasMany(CustomerAddress::class, ['customer_id' => 'id']);
    }

    /**
     * Relation: contacts
     */
    public function getContacts()
    {
        return $this->hasMany(CustomerContact::class, ['customer_id' => 'id']);
    }

    /**
     * Relation: orders
     */
    public function getOrders()
    {
        return $this->hasMany(Order::class, ['customer_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}