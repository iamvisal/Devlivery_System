<?php

declare(strict_types=1);

namespace common\models;

use common\enums\NotificationType;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $message
 * @property string $type
 * @property string|null $read_at
 * @property string $created_at
 * @property User $user
 */
class Notification extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%notifications}}';
    }

    public function rules(): array
    {
        return [
            [['user_id', 'title', 'message'], 'required'],
            [['user_id'], 'integer'],
            [['title'], 'string', 'max' => 150],
            [['message'], 'string'],
            [['type'], 'in', 'range' => NotificationType::values()],
            [['read_at'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'user_id' => 'Recipient',
            'title' => 'Title',
            'message' => 'Message',
            'type' => 'Type',
            'read_at' => 'Read at',
            'created_at' => 'Created',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public static function findUnread(int $userId): ActiveQuery
    {
        return static::find()
            ->andWhere(['user_id' => $userId, 'read_at' => null])
            ->orderBy(['id' => SORT_DESC]);
    }
}
