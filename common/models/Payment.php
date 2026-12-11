<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%payments}}`.
 *
 * Payment record for a delivery, covering cash, COD, Bakong KHQR and ABA PayWay (modal / link).
 */
class Payment extends ActiveRecord
{
    const METHOD_CASH = "cash";
    const METHOD_COD = "cod";
    const METHOD_BAKONG_KHQR = "bakong_khqr";
    const STATUS_PENDING = 10;
    const STATUS_PAID = 20;
    const STATUS_FAILED = 30;
    const STATUS_EXPIRED = 40;
    const STATUS_CANCELLED = 50;
    const STATUS_MAP = [10 => "Pending", 20 => "Paid", 30 => "Failed", 40 => "Expired", 50 => "Cancelled"];
    const REFUND_NONE = "NONE";
    const REFUND_PENDING = "PENDING";
    const REFUND_PROCESSING = "PROCESSING";
    const REFUND_COMPLETED = "COMPLETED";
    const REFUND_FAILED = "FAILED";

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%payments}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['delivery_id', 'integer'],
            ['delivery_id', 'required'],
            ['delivery_id', 'exist', 'targetClass' => Delivery::class, 'targetAttribute' => ['id']],
            ['amount', 'required'],
            ['amount', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['payment_method', 'trim'],
            ['payment_method', 'required'],
            ['payment_method', 'string', 'max' => 30],
            ['payment_method', 'in', 'range' => ['cod','bakong_khqr','payway_link']],
            ['status', 'in', 'range' => [10,20,30,40,50]],
            ['payway_tran_id', 'trim'],
            ['payway_tran_id', 'string', 'max' => 100],
            ['payway_tran_id', 'unique'],
            ['khqr_string', 'safe'],
            ['khqr_md5', 'trim'],
            ['khqr_md5', 'string', 'max' => 32],
            ['khqr_md5', 'unique'],
            ['aba_deeplink', 'safe'],
            ['payway_client_id', 'trim'],
            ['payway_client_id', 'string', 'max' => 100],
            ['payway_device_id', 'trim'],
            ['payway_device_id', 'string', 'max' => 100],
            ['payway_session_token', 'trim'],
            ['payway_session_token', 'string', 'max' => 255],
            ['payment_link_used', 'in', 'range' => [0,1]],
            ['qr_expires_at', 'safe'],
            ['paid_at', 'safe'],
            ['verified_at', 'safe'],
            ['receipt_image_path', 'trim'],
            ['receipt_image_path', 'string', 'max' => 255],
            ['refund_status', 'trim'],
            ['refund_status', 'string', 'max' => 20],
            ['refund_status', 'in', 'range' => ['NONE','PENDING','PROCESSING','COMPLETED','FAILED']],
            ['refunded_amount', 'number'],
            ['refund_reason', 'safe'],
            ['refund_tran_id', 'trim'],
            ['refund_tran_id', 'string', 'max' => 100],
            ['refunded_at', 'safe'],
            ['created_by', 'integer'],
            ['created_by', 'required'],
            ['created_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'amount' => 'Amount',
            'currency' => 'Currency',
            'payment_method' => 'Payment Method',
            'status' => 'Status',
            'payway_tran_id' => 'Payway Tran Id',
            'khqr_string' => 'Khqr String',
            'khqr_md5' => 'Khqr Md5',
            'aba_deeplink' => 'Aba Deeplink',
            'payway_client_id' => 'Payway Client Id',
            'payway_device_id' => 'Payway Device Id',
            'payway_session_token' => 'Payway Session Token',
            'payment_link_used' => 'Payment Link Used',
            'qr_expires_at' => 'Qr Expires At',
            'paid_at' => 'Paid At',
            'verified_at' => 'Verified At',
            'receipt_image_path' => 'Receipt Image Path',
            'refund_status' => 'Refund Status',
            'refunded_amount' => 'Refunded Amount',
            'refund_reason' => 'Refund Reason',
            'refund_tran_id' => 'Refund Tran Id',
            'refunded_at' => 'Refunded At',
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

    /** @inheritdoc */
    public function afterFind()
    {
        // MySQL returns numeric columns as strings; normalize so strict
        // comparisons against the int STATUS_* constants work everywhere
        // (admin views gate their action buttons on `$payment->status ===
        // Payment::STATUS_PAID`, the service guards duplicate creation, …).
        $this->status = (int) $this->status;
        $this->delivery_id = (int) $this->delivery_id;
        $this->amount = (float) $this->amount;
        $this->payment_link_used = (int) $this->payment_link_used;
        $this->created_by = (int) $this->created_by;
        $this->refunded_amount = (float) $this->refunded_amount;
        parent::afterFind();
    }


    /**
     * Relation: delivery
     */
    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    /**
     * Relation: transactions
     */
    public function getTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, ['payment_id' => 'id']);
    }

    /**
     * Relation: createdBy
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

}