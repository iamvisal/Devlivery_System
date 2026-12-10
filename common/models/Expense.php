<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%expenses}}`.
 *
 * Company operating expense record.
 */
class Expense extends ActiveRecord
{
    const CATEGORY_FUEL = "fuel";
    const CATEGORY_MAINTENANCE = "maintenance";
    const CATEGORY_VEHICLE_RENTAL = "vehicle_rental";
    const CATEGORY_DRIVER_BONUS = "driver_bonus";
    const CATEGORY_OTHER = "other";
    const STATUS_PENDING = 10;
    const STATUS_APPROVED = 20;
    const STATUS_REJECTED = 30;
    const STATUS_PAID = 40;
    const STATUS_MAP = [10 => "Pending", 20 => "Approved", 30 => "Rejected", 40 => "Paid"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%expenses}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['category', 'trim'],
            ['category', 'required'],
            ['category', 'string', 'max' => 50],
            ['category', 'in', 'range' => ['fuel','maintenance','vehicle_rental','driver_bonus','other']],
            ['amount', 'required'],
            ['amount', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['expense_date', 'safe'],
            ['reference_no', 'trim'],
            ['reference_no', 'string', 'max' => 50],
            ['paid_by', 'integer'],
            ['paid_by', 'required'],
            ['paid_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['receipt_path', 'trim'],
            ['receipt_path', 'string', 'max' => 255],
            ['note', 'safe'],
            ['status', 'in', 'range' => [10,20,30,40]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'category' => 'Category',
            'amount' => 'Amount',
            'currency' => 'Currency',
            'expense_date' => 'Expense Date',
            'reference_no' => 'Reference No',
            'paid_by' => 'Paid By',
            'receipt_path' => 'Receipt Path',
            'note' => 'Note',
            'status' => 'Status',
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
     * Relation: paidBy
     */
    public function getPaidBy()
    {
        return $this->hasOne(User::class, ['id' => 'paid_by']);
    }

}