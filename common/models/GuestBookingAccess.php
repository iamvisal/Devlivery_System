<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%guest_booking_access}}`.
 *
 * A short-lived, SHA-256-hashed token that lets an unauthenticated guest
 * exchange a single-use token for a session-scoped authorization to view one
 * order's full details (recipient, addresses, barcode/POD, payment).
 *
 * The token is strictly scoped to one order_id and cannot be transferred to
 * another order. It is revoked after expiration or on claim completion.
 */
class GuestBookingAccess extends ActiveRecord
{
    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%guest_booking_access}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['order_id', 'integer'],
            ['order_id', 'required'],
            ['order_id', 'exist', 'targetClass' => Order::class, 'targetAttribute' => ['id']],
            ['order_id', 'unique'],
            ['token_hash', 'trim'],
            ['token_hash', 'required'],
            ['token_hash', 'string', 'max' => 64],
            ['token_hash', 'unique'],
            ['expires_at', 'trim'],
            ['expires_at', 'required'],
            ['expires_at', 'datetime'],
            ['revoked_at', 'datetime'],
            ['created_at', 'safe'],
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'order_id' => 'Order Id',
            'token_hash' => 'Token Hash',
            'expires_at' => 'Expires At',
            'revoked_at' => 'Revoked At',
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
                // The guest_booking_access table has no updated_at column, so the
                // default behavior (which stamps updated_at on save) would throw
                // "unknown property". Stamp only created_at on insert.
                'attributes' => [
                    \yii\db\ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                ],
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
