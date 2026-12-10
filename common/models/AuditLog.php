<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%audit_logs}}`.
 *
 * Immutable audit trail entry for a user action.
 */
class AuditLog extends ActiveRecord
{
    // no constants

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%audit_logs}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['id']],
            ['action', 'trim'],
            ['action', 'required'],
            ['action', 'string', 'max' => 100],
            ['entity_type', 'trim'],
            ['entity_type', 'string', 'max' => 50],
            ['ip_address', 'trim'],
            ['ip_address', 'string', 'max' => 45],
            ['user_agent', 'trim'],
            ['user_agent', 'string', 'max' => 255],
            ['changes', 'safe'],
            ['created_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'user_id' => 'User Id',
            'action' => 'Action',
            'entity_type' => 'Entity Type',
            'entity_id' => 'Entity Id',
            'ip_address' => 'Ip Address',
            'user_agent' => 'User Agent',
            'changes' => 'Changes',
            'created_at' => 'Created At'
        ];
    }

    /**
     * Relation: user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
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
