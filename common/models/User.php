<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use Yii;
use yii\web\IdentityInterface;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table `{{%users}}`.
 *
 * Authentication identity shared by all tiers (frontend, backend, api).
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DISABLED = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_MAP = [0 => "Disabled", 10 => "Active"];

    /** @inheritdoc */
    public static function tableName(): string
    {
        return '{{%users}}';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'string', 'max' => 50],
            ['username', 'unique'],
            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'string', 'max' => 255],
            ['email', 'unique'],
            ['password_hash', 'trim'],
            ['password_hash', 'required'],
            ['password_hash', 'string', 'max' => 255],
            ['auth_key', 'trim'],
            ['auth_key', 'required'],
            ['auth_key', 'string', 'max' => 32],
            ['status', 'in', 'range' => [0,10]],
            ['last_login_at', 'safe'],
            ['created_at', 'safe'],
            ['updated_at', 'safe']
        ];
    }

    /** @inheritdoc */
    public function attributeLabels(): array
    {
        return [
            'id' => 'Id',
            'username' => 'Username',
            'email' => 'Email',
            'password_hash' => 'Password Hash',
            'auth_key' => 'Auth Key',
            'status' => 'Status',
            'last_login_at' => 'Last Login At',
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
     * Relation: profile
     */
    public function getProfile()
    {
        return $this->hasOne(UserProfile::class, ['user_id' => 'id']);
    }

    /**
     * Relation: sessions
     */
    public function getSessions()
    {
        return $this->hasMany(UserSession::class, ['user_id' => 'id']);
    }

    /**
     * @inheritdoc
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * @inheritdoc
     *
     * Step 3 wires this to `{{%user_sessions}}` (sha256 token hash, unrevoked,
     * unexpired) for API Bearer tokens.
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        return null;
    }

    /**
     * Finds user by username or email.
     */
    public static function findByUsername(string $username): ?self
    {
        $query = static::find();

        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            $query->andWhere(['email' => $username]);
        } else {
            $query->andWhere(['username' => $username]);
        }

        return $query->one();
    }

    /**
     * @inheritdoc
     */
    public function getAuthKey(): string
    {
        return (string) $this->auth_key;
    }

    /**
     * @inheritdoc
     */
    public function validateAuthKey($authKey): bool
    {
        return hash_equals($this->getAuthKey(), (string) $authKey);
    }

    /**
     * @inheritdoc
     */
    public function getId(): string
    {
        return (string) $this->id;
    }

    /**
     * Checks a plain password against the stored bcrypt hash.
     */
    public function validatePassword(string $password): bool
    {
        return password_verify($password, (string) $this->password_hash);
    }

    /**
     * Generates a password hash.
     */
    public static function generatePasswordHash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * Generates a unique random authentication key.
     */
    public static function generateAuthKey(): string
    {
        return Yii::$app->security->generateRandomString();
    }

}