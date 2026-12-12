<?php

declare(strict_types=1);

namespace common\models;

use common\enums\ProofType;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $delivery_id
 * @property string $proof_type
 * @property string $file_path
 * @property string|null $recipient_name
 * @property string|null $recipient_phone
 * @property int $uploaded_by
 * @property string $created_at
 * @property Delivery $delivery
 * @property User $uploader
 */
class DeliveryProof extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%delivery_proofs}}';
    }

    public function rules(): array
    {
        return [
            [['delivery_id', 'proof_type', 'file_path', 'uploaded_by'], 'required'],
            [['delivery_id', 'uploaded_by'], 'integer'],
            [['proof_type'], 'in', 'range' => ProofType::values()],
            [['file_path'], 'string', 'max' => 512],
            [['recipient_name'], 'string', 'max' => 150],
            [['recipient_phone'], 'string', 'max' => 30],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'proof_type' => 'Proof type',
            'file_path' => 'File',
            'recipient_name' => 'Recipient name',
            'recipient_phone' => 'Recipient phone',
            'uploaded_by' => 'Uploaded by',
            'created_at' => 'Uploaded',
        ];
    }

    public function getDelivery(): ActiveQuery
    {
        return $this->hasOne(Delivery::class, ['id' => 'delivery_id']);
    }

    public function getUploader(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'uploaded_by']);
    }

    public function getTypeLabel(): string
    {
        return ProofType::labels()[$this->proof_type] ?? $this->proof_type;
    }
}
