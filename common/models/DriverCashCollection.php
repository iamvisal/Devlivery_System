<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%driver_cash_collections}}`.
 *
 * Cash handed over by a driver to the company.
 */
class DriverCashCollection extends ActiveRecord
{
    const STATUS_COLLECTED = 10;
    const STATUS_DEPOSITED = 20;
    const STATUS_DISCREPANCY = 30;
    const STATUS_MAP = [10 => "Collected", 20 => "Deposited", 30 => "Discrepancy"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%driver_cash_collections}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['driver_id', 'integer'],
            ['driver_id', 'required'],
            ['driver_id', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['amount', 'required'],
            ['amount', 'number'],
            ['currency', 'trim'],
            ['currency', 'string', 'max' => 3],
            ['currency', 'in', 'range' => ['USD','KHR']],
            ['collected_at', 'safe'],
            ['collected_by', 'integer'],
            ['collected_by', 'required'],
            ['collected_by', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['receipt_no', 'trim'],
            ['receipt_no', 'string', 'max' => 50],
            ['note', 'safe'],
            ['status', 'in', 'range' => [10,20,30]],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'driver_id' => 'Driver Id',
            'amount' => 'Amount',
            'currency' => 'Currency',
            'collected_at' => 'Collected At',
            'collected_by' => 'Collected By',
            'receipt_no' => 'Receipt No',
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
     * Relation: driver
     */
    public function getDriver()
    {
        return $this->hasOne(Driver::class, ['id' => 'driver_id']);
    }

    /**
     * Relation: collectedBy
     */
    public function getCollectedBy()
    {
        return $this->hasOne(User::class, ['id' => 'collected_by']);
    }

}