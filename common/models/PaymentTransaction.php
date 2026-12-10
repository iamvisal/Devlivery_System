<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%payment_transactions}}`.
 *
 * Raw channel event (capture, refund, webhook) for a payment.
 */
class PaymentTransaction extends ActiveRecord
{
    const TYPE_CHARGE = "charge";
    const TYPE_CAPTURE = "capture";
    const TYPE_REFUND = "refund";
    const TYPE_WEBHOOK = "webhook";
    const TYPE_VERIFICATION = "verification";
    const STATUS_PENDING = 10;
    const STATUS_SUCCESS = 20;
    const STATUS_FAILED = 30;
    const STATUS_MAP = [10 => "Pending", 20 => "Success", 30 => "Failed"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%payment_transactions}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['payment_id', 'integer'],
            ['payment_id', 'required'],
            ['payment_id', 'exist', 'targetClass' => Payment::class, 'targetAttribute' => ['id']],
            ['txn_type', 'trim'],
            ['txn_type', 'required'],
            ['txn_type', 'string', 'max' => 30],
            ['txn_type', 'in', 'range' => ['charge','capture','refund','webhook','verification']],
            ['channel', 'trim'],
            ['channel', 'string', 'max' => 30],
            ['reference', 'trim'],
            ['reference', 'string', 'max' => 255],
            ['status', 'in', 'range' => [10,20,30]],
            ['amount', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['raw_payload', 'safe'],
            ['occurred_at', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'payment_id' => 'Payment Id',
            'txn_type' => 'Txn Type',
            'channel' => 'Channel',
            'reference' => 'Reference',
            'status' => 'Status',
            'amount' => 'Amount',
            'currency' => 'Currency',
            'raw_payload' => 'Raw Payload',
            'occurred_at' => 'Occurred At',
            'created_at' => 'Created At'
        ];
    }

    /**
     * Relation: payment
     */
    public function getPayment()
    {
        return $this->hasOne(Payment::class, ['id' => 'payment_id']);
    }


    /** @inheritdoc */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                // This table has created_at only (no updated_at column).
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                ],
                // The schema stores UTC DATETIME; write formatted UTC, not unix ints.
                'value' => static function () {
                    return gmdate('Y-m-d H:i:s');
                },
            ],
        ];
    }
}
