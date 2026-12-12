<?php

declare(strict_types=1);

namespace backend\models;

use common\enums\UserStatus;
use common\models\User;
use common\services\UserService;
use yii\base\Model;

/**
 * Back-office user create/edit form.
 */
class UserForm extends Model
{
    public ?int $id = null;
    public string $username = '';
    public string $email = '';
    public string $full_name = '';
    public string $phone = '';
    public int $status = UserStatus::ACTIVE;
    public string $role = 'staff';
    public string $password = '';
    public string $password_repeat = '';

    public bool $isNew = true;

    public function rules(): array
    {
        return [
            [['username', 'email', 'full_name', 'role', 'status'], 'required'],
            [['username'], 'match', 'pattern' => '/^[a-zA-Z0-9._-]{3,64}$/', 'message' => 'Use 3-64 letters, numbers, dots, underscores or dashes.'],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['full_name'], 'string', 'max' => 150],
            [['phone'], 'string', 'max' => 30],
            [['status'], 'in', 'range' => UserStatus::values()],
            [['role'], 'in', 'range' => array_keys(UserService::ASSIGNABLE_ROLES)],
            [['username'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'username', 'filter' => $this->id ? ['<>', 'id', $this->id] : null],
            [['email'], 'unique', 'targetClass' => User::class, 'targetAttribute' => 'email', 'filter' => $this->id ? ['<>', 'id', $this->id] : null],
            [['password'], 'string', 'min' => 8, 'max' => 72],
            [['password'], 'required', 'when' => fn (self $model): bool => $model->isNew, 'whenClient' => 'function(){return true;}'],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Username',
            'email' => 'Email',
            'full_name' => 'Full name',
            'phone' => 'Phone',
            'status' => 'Account status',
            'role' => 'Role',
            'password' => 'Password',
            'password_repeat' => 'Confirm password',
        ];
    }

    public function initFromUser(User $user): void
    {
        $this->id = (int) $user->id;
        $this->isNew = false;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->full_name = $user->profile?->full_name ?? $user->username;
        $this->phone = $user->profile?->phone ?? '';
        $this->status = (int) $user->status;
        $roles = $user->getRoleNames();
        $this->role = $roles[0] ?? 'staff';
    }

    public function save(): User
    {
        $data = [
            'username' => $this->username,
            'email' => $this->email,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'status' => $this->status,
        ];

        $service = new UserService();
        if ($this->isNew) {
            return $service->create($data, $this->role, $this->password);
        }

        $user = User::findOne((int) $this->id);
        if ($user === null) {
            throw new \yii\web\NotFoundHttpException('User not found.');
        }
        return $service->update($user, $data, $this->role, $this->password !== '' ? $this->password : null);
    }
}
