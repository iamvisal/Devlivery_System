<?php

declare(strict_types=1);

namespace common\models;

use common\enums\UserStatus;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Database-backed user identity.
 *
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password_hash
 * @property string $auth_key
 * @property int $status
 * @property string|null $deleted_at
 * @property string $created_at
 * @property string $updated_at
 * @property UserProfile $profile
 * @property Driver|null $driver
 */
class User extends ActiveRecord implements IdentityInterface
{
    public ?string $password = null;
    public ?string $password_repeat = null;

    public static function tableName(): string
    {
        return '{{%users}}';
    }

    public static function findIdentity($id): static|null
    {
        return static::find()
            ->where(['id' => $id, 'status' => UserStatus::ACTIVE])
            ->andWhere(['deleted_at' => null])
            ->one();
    }

    public static function findIdentityByAccessToken($token, $type = null): static|null
    {
        return null;
    }

    public static function findByUsername(string $username): static|null
    {
        return static::find()
            ->where(['username' => $username])
            ->andWhere(['deleted_at' => null])
            ->one();
    }

    public function rules(): array
    {
        return [
            [['username', 'email', 'status'], 'required'],
            [['username'], 'string', 'min' => 3, 'max' => 64],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['status'], 'in', 'range' => UserStatus::values()],
            [['username'], 'unique'],
            [['email'], 'unique'],
            [['password'], 'string', 'min' => 8, 'max' => 72],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password'],
            [['deleted_at'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'username' => 'Username',
            'email' => 'Email',
            'status' => 'Status',
            'password' => 'Password',
            'password_repeat' => 'Confirm password',
            'created_at' => 'Created',
            'updated_at' => 'Updated',
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($this->isNewRecord && empty($this->auth_key)) {
            $this->auth_key = Yii::$app->security->generateRandomString(64);
        }

        if ($this->password !== null && $this->password !== '') {
            $this->password_hash = Yii::$app->security->generatePasswordHash($this->password);
        }

        return true;
    }

    public function afterSave($insert, $changedAttributes): void
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert && $this->profile === null) {
            $profile = new UserProfile();
            $profile->user_id = (int) $this->id;
            $profile->full_name = $this->username;
            $profile->save(false);
        }
    }

    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword(string $password): void
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function generateAuthKey(): void
    {
        $this->auth_key = Yii::$app->security->generateRandomString(64);
    }

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getAuthKey(): string|null
    {
        return $this->auth_key;
    }

    public function validateAuthKey($authKey): bool
    {
        return $this->auth_key === $authKey;
    }

    public function isActive(): bool
    {
        return (int) $this->status === UserStatus::ACTIVE && $this->deleted_at === null;
    }

    public function getDisplayName(): string
    {
        return $this->profile?->full_name ?: $this->username;
    }

    public function getProfile(): ActiveQuery
    {
        return $this->hasOne(UserProfile::class, ['user_id' => 'id']);
    }

    public function getDriver(): ActiveQuery
    {
        return $this->hasOne(Driver::class, ['user_id' => 'id']);
    }

    public function getCreatedOrders(): ActiveQuery
    {
        return $this->hasMany(Order::class, ['created_by' => 'id']);
    }

    public function getNotifications(): ActiveQuery
    {
        return $this->hasMany(Notification::class, ['user_id' => 'id']);
    }

    public function getAuditLogs(): ActiveQuery
    {
        return $this->hasMany(AuditLog::class, ['user_id' => 'id']);
    }

    public function getRoleNames(): array
    {
        $roles = Yii::$app->authManager->getRolesByUser((string) $this->id);
        return array_keys($roles);
    }

    public function hasRole(string $role): bool
    {
        return Yii::$app->authManager->checkAccess((string) $this->id, $role);
    }

    public function search(array $params): \yii\data\ActiveDataProvider
    {
        $query = static::find()->alias('u')->with('profile');

        $query->andFilterWhere(['like', 'u.username', $params['q'] ?? ''])
            ->andFilterWhere(['like', 'u.email', $params['q'] ?? ''])
            ->andFilterWhere(['u.status' => $params['status'] ?? null]);

        if (!empty($params['role'])) {
            $query->innerJoin('{{%auth_assignment}} a', 'a.user_id = u.id')
                ->andWhere(['a.item_name' => $params['role']]);
        }

        return new \yii\data\ActiveDataProvider([
            'query' => $query->orderBy(['u.id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);
    }
}
