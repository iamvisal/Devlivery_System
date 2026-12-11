<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;
use yii\db\Expression;
use Yii;
use yii\web\IdentityInterface;
use yii\behaviors\TimestampBehavior;
use yii\rbac\ManagerInterface;

/**
 * This is the model class for table `{{%users}}`.
 *
 * Authentication identity shared by all tiers (frontend, backend, api).
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DISABLED = 0;
    const STATUS_ACTIVE = 10;
    const STATUS_INACTIVE = 20;
    const STATUS_SUSPENDED = 30;
    const STATUS_MAP = [
        self::STATUS_DISABLED => "Disabled",
        self::STATUS_ACTIVE   => "Active",
        self::STATUS_INACTIVE => "Inactive",
        self::STATUS_SUSPENDED => "Suspended",
    ];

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
     * Resolves an API Bearer token against `{{%user_sessions}}`: token is
     * sha256-hashed, must be unrevoked (`revoked_at IS NULL`) and unexpired
     * (`expires_at > UTC_TIMESTAMP()`).
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        $session = UserSession::find()
            ->where(['token_hash' => hash('sha256', $token)])
            ->andWhere(['is', 'revoked_at', new \yii\db\Expression('NULL')])
            ->andWhere(['>', 'expires_at', new \yii\db\Expression('UTC_TIMESTAMP()')])
            ->one();

        if ($session === null) {
            return null;
        }

        return static::findIdentity($session->user_id);
    }

    /**
     * Returns the human-readable RBAC role name of this user, or null when no
     * role is assigned.
     */
    public function getRoleName(): ?string
    {
        $auth = Yii::$app->get('authManager', false);
        if ($auth === null || !$auth instanceof \yii\rbac\ManagerInterface) {
            return null;
        }

        $assignments = $auth->getAssignments((int) $this->id);
        if ($assignments === []) {
            return null;
        }

        // Return the role with the highest precedence (super_admin first).
        $precedence = [
            'super_admin' => 5,
            'dispatcher'  => 4,
            'accountant'  => 3,
            'driver'      => 2,
            'customer'    => 1,
        ];
        $best = null;
        $bestRank = -1;
        foreach ($assignments as $roleName => $assignment) {
            $rank = $precedence[$roleName] ?? 0;
            if ($rank > $bestRank) {
                $bestRank = $rank;
                $best = $roleName;
            }
        }

        return $best;
    }

    /**
     * Returns true when this user holds the given RBAC role.
     */
    public function hasRole(string $role): bool
    {
        $auth = Yii::$app->get('authManager', false);
        if ($auth === null || !$auth instanceof \yii\rbac\ManagerInterface) {
            return false;
        }

        return $auth->getAssignment($role, (int) $this->id) !== null;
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
     * Sets the password hash from a plain password.
     */
    public function setPassword(string $password): void
    {
        $this->password_hash = self::generatePasswordHash($password);
    }

    /**
     * Generates a unique random authentication key.
     */
    public static function generateAuthKey(): string
    {
        return Yii::$app->security->generateRandomString();
    }

}