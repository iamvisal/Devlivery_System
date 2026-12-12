<?php

declare(strict_types=1);

namespace common\models;

use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string $entity_type
 * @property int|null $entity_id
 * @property array|string|null $old_values
 * @property array|string|null $new_values
 * @property string|null $ip_address
 * @property string $created_at
 * @property User|null $user
 */
class AuditLog extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%audit_logs}}';
    }

    public function rules(): array
    {
        return [
            [['action', 'entity_type'], 'required'],
            [['user_id', 'entity_id'], 'integer'],
            [['action'], 'string', 'max' => 100],
            [['entity_type'], 'string', 'max' => 50],
            [['ip_address'], 'string', 'max' => 45],
            [['old_values', 'new_values'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User',
            'action' => 'Action',
            'entity_type' => 'Entity',
            'entity_id' => 'Entity ID',
            'old_values' => 'Old values',
            'new_values' => 'New values',
            'ip_address' => 'IP address',
            'created_at' => 'When',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function afterFind(): void
    {
        parent::afterFind();
        $this->old_values = $this->decode($this->old_values);
        $this->new_values = $this->decode($this->new_values);
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $this->old_values = $this->encode($this->old_values);
        $this->new_values = $this->encode($this->new_values);
        return true;
    }

    private function decode(mixed $value): mixed
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : $value;
        }
        return $value;
    }

    private function encode(mixed $value): mixed
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = static::find()->alias('a')->with('user.profile');

        $query->andFilterWhere(['like', 'a.action', $params['action'] ?? ''])
            ->andFilterWhere(['a.entity_type' => $params['entity_type'] ?? null])
            ->andFilterWhere(['a.user_id' => $params['user_id'] ?? null]);

        if (!empty($params['date_from'])) {
            $query->andWhere(['>=', 'a.created_at', $params['date_from'] . ' 00:00:00']);
        }
        if (!empty($params['date_to'])) {
            $query->andWhere(['<=', 'a.created_at', $params['date_to'] . ' 23:59:59']);
        }

        return new ActiveDataProvider([
            'query' => $query->orderBy(['a.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 30],
        ]);
    }
}
