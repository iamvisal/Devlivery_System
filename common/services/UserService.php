<?php

declare(strict_types=1);

namespace common\services;

use common\enums\UserStatus;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\User;
use common\models\UserProfile;
use Yii;

/**
 * Manages internal user accounts and their RBAC roles.
 */
class UserService
{
    public const ASSIGNABLE_ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'staff' => 'Staff / Dispatcher',
        'driver' => 'Driver',
    ];

    public function create(array $data, string $role, ?string $password = null): User
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $user = new User();
            $user->load($data, '');
            $user->status = (int) ($data['status'] ?? UserStatus::ACTIVE);
            $user->password = $password ?: ($data['password'] ?? null);

            if ($user->password === null || $user->password === '') {
                throw new ServiceException('A password is required for a new user.');
            }

            if (!$user->validate()) {
                throw ValidationException::fromModel($user);
            }
            $user->save(false);

            $profile = UserProfile::findOne(['user_id' => (int) $user->id]) ?? new UserProfile();
            $profile->user_id = (int) $user->id;
            $profile->full_name = $data['full_name'] ?: $user->username;
            $profile->phone = $data['phone'] ?? null;
            if (!$profile->validate()) {
                throw ValidationException::fromModel($profile);
            }
            $profile->save(false);

            $this->assignRole($user, $role);

            (new AuditLogService())->log('user.create', 'user', (int) $user->id, null, [
                'username' => $user->username,
                'email' => $user->email,
                'role' => $role,
            ]);

            $transaction->commit();
            return $user;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function update(User $user, array $data, ?string $role = null, ?string $password = null): User
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $old = $user->getOldAttributes();
            $user->load($data, '');
            if ($password !== null && $password !== '') {
                $user->password = $password;
            }
            $user->status = (int) ($data['status'] ?? $user->status);

            if (!$user->validate()) {
                throw ValidationException::fromModel($user);
            }
            $user->save(false);

            $profile = $user->profile ?: new UserProfile();
            $profile->user_id = (int) $user->id;
            $profile->full_name = $data['full_name'] ?? $profile->full_name ?: $user->username;
            $profile->phone = $data['phone'] ?? $profile->phone;
            if (!$profile->validate()) {
                throw ValidationException::fromModel($profile);
            }
            $profile->save(false);

            if ($role !== null && $role !== '') {
                $this->assignRole($user, $role);
            }

            (new AuditLogService())->log('user.update', 'user', (int) $user->id, $old, [
                'username' => $user->username,
                'email' => $user->email,
                'status' => $user->status,
                'role' => $role,
            ]);

            $transaction->commit();
            return $user;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function assignRole(User $user, string $role): void
    {
        if (!isset(self::ASSIGNABLE_ROLES[$role])) {
            throw new ServiceException('Unknown role: ' . $role);
        }

        $auth = Yii::$app->authManager;
        $rbacRole = $auth->getRole($role);
        if ($rbacRole === null) {
            throw new ServiceException('RBAC role not found. Run the rbac/seed console command first.');
        }

        if ($user->hasRole('super_admin') && $role !== 'super_admin') {
            $this->guardLastSuperAdmin($user);
        }

        $auth->revokeAll((string) $user->id);
        $auth->assign($rbacRole, (string) $user->id);
    }

    public function softDelete(User $user): void
    {
        if ((int) $user->id === (int) Yii::$app->user->id) {
            throw new ServiceException('You cannot delete your own account.');
        }
        if ($user->hasRole('super_admin')) {
            $this->guardLastSuperAdmin($user);
        }
        if ($user->driver !== null) {
            throw new ServiceException('Delete or deactivate the driver profile first.');
        }

        $user->deleted_at = gmdate('Y-m-d H:i:s');
        $user->status = UserStatus::INACTIVE;
        $user->save(false, ['deleted_at', 'status', 'updated_at']);

        // Revoke access immediately.
        Yii::$app->authManager->revokeAll((string) $user->id);

        (new AuditLogService())->log('user.delete', 'user', (int) $user->id);
    }

    private function guardLastSuperAdmin(User $user): void
    {
        $ids = Yii::$app->authManager->getUserIdsByRole('super_admin');
        $activeOthers = 0;
        foreach ($ids as $id) {
            if ((int) $id === (int) $user->id) {
                continue;
            }
            $other = User::find()->andWhere(['id' => $id, 'deleted_at' => null, 'status' => UserStatus::ACTIVE])->exists();
            if ($other) {
                $activeOthers++;
            }
        }
        if ($activeOthers === 0) {
            throw new ServiceException('At least one active Super Admin must remain.');
        }
    }
}
