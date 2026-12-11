<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%customer_otp_verifications}}`.
 *
 * Phone OTP codes used in the guest->registered claim flow: a guest who has
 * placed an order can verify their phone to claim the customer record and
 * link it to a new user account.
 */
class CustomerOtpVerification extends ActiveRecord
{
    /** OTP code length (6 digits). */
    public const CODE_LENGTH = 6;
    /** OTP TTL in seconds (10 minutes). */
    public const TTL_SECONDS = 600;
    /** Max verification attempts per code. */
    public const MAX_ATTEMPTS = 5;

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%customer_otp_verifications}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['customer_id', 'integer'],
            ['customer_id', 'exist', 'targetClass' => Customer::class, 'targetAttribute' => ['id']],
            ['phone', 'trim'],
            ['phone', 'required'],
            ['phone', 'string', 'max' => 30],
            ['code_hash', 'trim'],
            ['code_hash', 'required'],
            ['code_hash', 'string', 'max' => 64],
            ['expires_at', 'trim'],
            ['expires_at', 'required'],
            ['expires_at', 'datetime'],
            ['verified_at', 'datetime'],
            ['attempts', 'integer'],
            ['attempts', 'default', 'value' => 0],
            ['created_at', 'safe'],
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'customer_id' => 'Customer Id',
            'phone' => 'Phone',
            'code_hash' => 'Code Hash',
            'expires_at' => 'Expires At',
            'verified_at' => 'Verified At',
            'attempts' => 'Attempts',
            'created_at' => 'Created At',
        ];
    }

    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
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

    /**
     * Whether this OTP row is still valid (unverified and unexpired).
     */
    public function isValid(): bool
    {
        return $this->verified_at === null && strtotime($this->expires_at) > time();
    }
}
