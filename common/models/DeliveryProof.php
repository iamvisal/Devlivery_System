<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%delivery_proofs}}`.
 *
 * Photo / signature proof captured at delivery.
 */
class DeliveryProof extends ActiveRecord
{
    const TYPE_PICKUP = "pickup";
    const TYPE_DELIVERY = "delivery";
    const TYPE_RETURN = "return";

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%delivery_proofs}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['delivery_id', 'integer'],
            ['delivery_id', 'required'],
            ['delivery_id', 'exist', 'targetClass' => Delivery::class, 'targetAttribute' => ['id']],
            ['photo_path', 'trim'],
            ['photo_path', 'required'],
            ['photo_path', 'string', 'max' => 255],
            ['signature_path', 'trim'],
            ['signature_path', 'string', 'max' => 255],
            ['proof_type', 'trim'],
            ['proof_type', 'string', 'max' => 30],
            ['proof_type', 'in', 'range' => ['pickup','delivery','return']],
            ['latitude', 'number'],
            ['longitude', 'number'],
            ['recorded_at', 'safe'],
            ['captured_by', 'integer'],
            ['captured_by', 'required'],
            ['captured_by', 'exist', 'targetClass' => Driver::class, 'targetAttribute' => ['id']],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'delivery_id' => 'Delivery Id',
            'photo_path' => 'Photo Path',
            'signature_path' => 'Signature Path',
            'proof_type' => 'Proof Type',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
            'recorded_at' => 'Recorded At',
            'captured_by' => 'Captured By',
            'created_at' => 'Created At'
        ];
    }

    /**
     * Relation: delivery
     */
    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    /**
     * Relation: capturedBy
     */
    public function getCapturedBy()
    {
        return $this->hasOne(Driver::class, ['id' => 'captured_by']);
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
