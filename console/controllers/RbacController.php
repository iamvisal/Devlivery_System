<?php

declare(strict_types=1);

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\rbac\Permission;
use yii\rbac\Role;

/**
 * Idempotent RBAC seeder.
 *
 * Usage: php yii rbac/seed
 */
class RbacController extends Controller
{
    public const PERMISSIONS = [
        'dashboard.view' => 'View dashboard',
        'users.view' => 'View users',
        'users.manage' => 'Create / edit / delete users',
        'roles.view' => 'View roles and permissions',
        'roles.manage' => 'Manage roles and permissions',
        'customers.view' => 'View customers',
        'customers.manage' => 'Create / edit / delete customers',
        'drivers.view' => 'View drivers',
        'drivers.manage' => 'Create / edit / delete drivers',
        'vehicles.view' => 'View vehicles',
        'vehicles.manage' => 'Create / edit / delete vehicles',
        'fleet.view' => 'View driver-vehicle assignments',
        'fleet.assign' => 'Assign vehicles to drivers',
        'orders.view' => 'View orders',
        'orders.manage' => 'Create / edit orders',
        'orders.status' => 'Change order status',
        'deliveries.view' => 'View deliveries',
        'deliveries.manage' => 'Create deliveries',
        'deliveries.assign' => 'Assign drivers and vehicles to deliveries',
        'deliveries.status' => 'Change delivery status',
        'deliveries.proof' => 'Upload and download delivery proofs',
        'payments.view' => 'View payments',
        'payments.manage' => 'Mark payments paid or refunded',
        'gps.view' => 'View GPS map',
        'gps.manage' => 'Manage driver GPS samples',
        'notifications.view' => 'View notification center',
        'notifications.manage' => 'Send system notifications',
        'reports.view' => 'View reports',
        'audit.view' => 'View audit logs',
        'profile.manage' => 'Manage own profile',
        'driver.access' => 'Access the driver application',
    ];

    public function actionSeed(): int
    {
        $auth = Yii::$app->authManager;
        $permissions = [];

        foreach (self::PERMISSIONS as $name => $description) {
            $permission = $auth->getPermission($name);
            if ($permission === null) {
                $permission = $auth->createPermission($name);
                $permission->description = $description;
                $auth->add($permission);
                $this->stdout(" + permission {$name}\n");
            } else {
                $permission->description = $description;
                $auth->update($name, $permission);
            }
            $permissions[$name] = $permission;
        }

        $all = array_keys(self::PERMISSIONS);

        $this->syncRole($auth, 'super_admin', 'Super Admin', $all);

        $this->syncRole($auth, 'admin', 'Admin', array_values(array_filter(
            $all,
            static fn (string $name): bool => $name !== 'roles.manage',
        )));

        $this->syncRole($auth, 'staff', 'Staff / Dispatcher', [
            'dashboard.view',
            'customers.view',
            'customers.manage',
            'drivers.view',
            'vehicles.view',
            'fleet.view',
            'orders.view',
            'orders.manage',
            'orders.status',
            'deliveries.view',
            'deliveries.manage',
            'deliveries.assign',
            'deliveries.status',
            'deliveries.proof',
            'payments.view',
            'payments.manage',
            'gps.view',
            'gps.manage',
            'notifications.view',
            'reports.view',
            'profile.manage',
        ]);

        $this->syncRole($auth, 'driver', 'Driver', [
            'driver.access',
        ]);

        Yii::$app->cache->delete('rbac');
        $this->stdout("\nRBAC seed complete. Roles: super_admin, admin, staff, driver.\n", \yii\helpers\Console::FG_GREEN);
        return ExitCode::OK;
    }

    /**
     * @param string[] $permissionNames
     */
    private function syncRole(\yii\rbac\ManagerInterface $auth, string $name, string $description, array $permissionNames): void
    {
        $role = $auth->getRole($name);
        if ($role === null) {
            $role = $auth->createRole($name);
            $role->description = $description;
            $auth->add($role);
            $this->stdout(" + role {$name}\n");
        } else {
            $role->description = $description;
            $auth->update($name, $role);
        }

        // Make the role exactly reflect the declared permission list.
        foreach ($auth->getChildren($name) as $child) {
            $auth->removeChild($role, $child);
        }

        foreach ($permissionNames as $permissionName) {
            $permission = $auth->getPermission($permissionName);
            if ($permission !== null) {
                $auth->addChild($role, $permission);
            }
        }
    }
}
