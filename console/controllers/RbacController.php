<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\Driver;
use common\models\User;
use common\models\UserProfile;
use Yii;
use yii\console\Controller;
use yii\db\Transaction;
use yii\rbac\DbManager;

/**
 * Initializes the 5-role RBAC model and seeds default accounts.
 *
 * Usage:
 *   php yii rbac/init
 *
 * Roles (each a superset of the previous, except super_admin which owns all):
 *   customer   — public buyer; can only track orders / view checkout.
 *   driver     — executes deliveries (accept, status, proof, GPS).
 *   dispatcher — operations; manages customers, orders, zones, dispatch.
 *   accountant — finance; payments, cash collections, PayWay settings, reports.
 *   super_admin — owns every permission (inherits all roles & permissions).
 *
 * Seeds: admin / Admin@12345 (super_admin), dispatcher1, driver1 (+Driver
 * profile), accountant1 — only when they do not already exist.
 */
class RbacController extends Controller
{
    /** Permissions: [name => description] */
    private const PERMISSIONS = [
        // System & Users
        'manageUsers'        => 'Manage user accounts and profiles.',
        'manageSettings'     => 'Manage system settings.',
        'managePaywaySettings'=> 'Manage ABA PayWay / Bakong KHQR settings.',
        'viewAuditLogs'      => 'View audit logs.',
        // Operations & Dispatch
        'manageCustomers'    => 'Manage customers and their contacts/addresses.',
        'manageOrders'       => 'Manage orders (create, confirm, status).',
        'dispatchDeliveries' => 'Assign drivers/vehicles and dispatch deliveries.',
        'viewLiveTracking'   => 'View live driver GPS tracking board.',
        // Driver Execution
        'acceptDeliveries'   => 'Accept assigned delivery jobs.',
        'updateDeliveryStatus'=> 'Update delivery status (pickup, transit, arrived).',
        'uploadDeliveryProof'=> 'Upload proof of delivery / attempt photos.',
        'submitGpsLocation'  => 'Submit GPS location fixes.',
        // Finance & PayWay
        'managePayments'         => 'Manage payments (mark paid/failed/verify).',
        'verifyOnlinePayments'   => 'Verify online (KHQR / PayWay) payments.',
        'refundPaywayPayments'   => 'Refund PayWay payments.',
        'reconcileDriverCash'    => 'Reconcile driver cash / COD collections.',
        'manageExpenses'         => 'Manage operating expenses.',
        'viewFinancialReports'   => 'View financial reports and CSV exports.',
    ];

    /** Role => list of permission names it directly owns. */
    private const ROLE_PERMISSIONS = [
        'customer'    => [],
        'driver'      => [
            'acceptDeliveries',
            'updateDeliveryStatus',
            'uploadDeliveryProof',
            'submitGpsLocation',
        ],
        'dispatcher'  => [
            'manageCustomers',
            'manageOrders',
            'dispatchDeliveries',
            'viewLiveTracking',
        ],
        'accountant'  => [
            'managePayments',
            'verifyOnlinePayments',
            'refundPaywayPayments',
            'reconcileDriverCash',
            'manageExpenses',
            'viewFinancialReports',
        ],
        'super_admin' => [
            'manageUsers',
            'manageSettings',
            'managePaywaySettings',
            'viewAuditLogs',
        ],
    ];

    /** Role => roles it inherits (implied roles). */
    private const ROLE_INHERITS = [
        'super_admin' => ['accountant', 'dispatcher', 'driver', 'customer'],
        'accountant'  => [],
        'dispatcher'  => [],
        'driver'      => [],
        'customer'    => [],
    ];

    /** Seed accounts: [username => [email, password, role, profileName]] */
    private const SEEDS = [
        'admin'     => ['admin@satya.test', 'Admin@12345', 'super_admin', 'System Administrator'],
        'dispatcher1'=> ['dispatcher1@satya.test', 'Dispatcher@12345', 'dispatcher', 'Dispatcher One'],
        'driver1'   => ['driver1@satya.test', 'Driver@12345', 'driver', 'Driver One'],
        'accountant1'=> ['accountant1@satya.test', 'Accountant@12345', 'accountant', 'Accountant One'],
    ];

    /** @inheritdoc */
    public function options($actionID)
    {
        return array_merge(parent::options($actionID), ['force']);
    }

    /** @inheritdoc */
    public function optionAliases()
    {
        return array_merge(parent::optionAliases(), ['f' => 'force']);
    }

    /**
     * @var bool whether to re-seed accounts even when they exist.
     */
    public $force = false;

    /**
     * Initialize RBAC roles, permissions, assignments and seed accounts.
     */
    public function actionInit(): int
    {
        $auth = Yii::$app->authManager;
        if (!$auth instanceof DbManager) {
            $this->stderr('authManager is not a DbManager. Configure it in console config before running rbac/init.' . PHP_EOL);
            return 1;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // 1. Permissions.
            foreach (self::PERMISSIONS as $name => $description) {
                $perm = $auth->getPermission($name);
                if ($perm === null) {
                    $perm = $auth->createPermission($name);
                    $perm->description = $description;
                    $auth->add($perm);
                } elseif ($perm->description !== $description) {
                    $perm->description = $description;
                    $auth->update($name, $perm);
                }
            }

            // 2. Roles.
            $roleOrder = ['customer', 'driver', 'dispatcher', 'accountant', 'super_admin'];
            foreach ($roleOrder as $roleName) {
                $role = $auth->getRole($roleName);
                if ($role === null) {
                    $role = $auth->createRole($roleName);
                    $role->description = ucfirst($roleName) . ' role';
                    $auth->add($role);
                }
            }

            // 3. Permission -> role grants.
            foreach (self::ROLE_PERMISSIONS as $roleName => $perms) {
                $role = $auth->getRole($roleName);
                if ($role === null) {
                    continue;
                }
                // Remove existing children that are permissions, then re-add.
                foreach ($auth->getChildren($roleName) as $childName => $child) {
                    $perm = $auth->getPermission($childName);
                    if ($perm !== null) {
                        $auth->removeChild($role, $perm);
                    }
                }
                foreach ($perms as $permName) {
                    $perm = $auth->getPermission($permName);
                    if ($perm !== null) {
                        $auth->addChild($role, $perm);
                    }
                }
            }

            // 4. Role inheritance (hierarchy).
            foreach (self::ROLE_INHERITS as $roleName => $children) {
                $role = $auth->getRole($roleName);
                if ($role === null) {
                    continue;
                }
                foreach ($auth->getChildren($roleName) as $childName => $child) {
                    $childRole = $auth->getRole($childName);
                    if ($childRole !== null) {
                        $auth->removeChild($role, $childRole);
                    }
                }
                foreach ($children as $childName) {
                    $child = $auth->getRole($childName);
                    if ($child !== null) {
                        $auth->addChild($role, $child);
                    }
                }
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            $this->stderr('Failed to initialize RBAC: ' . $e->getMessage() . PHP_EOL);
            return 1;
        }

        // 5. Seed accounts.
        $this->seedAccounts($auth);

        $this->stdout('RBAC initialized: 5 roles, ' . count(self::PERMISSIONS) . ' permissions.' . PHP_EOL);
        $this->stdout('Seed accounts:' . PHP_EOL);
        foreach (self::SEEDS as $username => $seed) {
            $this->stdout("  - {$username} / {$seed[2]} (email: {$seed[0]})" . PHP_EOL);
        }
        $this->stdout('Default super_admin password: Admin@12345' . PHP_EOL);

        return 0;
    }

    /**
     * Create (or refresh) the seed accounts + profiles + RBAC assignments.
     */
    private function seedAccounts($auth): void
    {
        foreach (self::SEEDS as $username => $seed) {
            [$email, $password, $role, $profileName] = $seed;

            $user = User::find()->where(['username' => $username])->one();
            $exists = $user !== null;

            if ($exists && !$this->force) {
                // Ensure assignment exists without touching the password.
                $this->assignRole($auth, (int) $user->id, $role);
                $this->ensureProfile((int) $user->id, $profileName);
                continue;
            }

            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($user === null) {
                    $user = new User();
                    $user->username = $username;
                    $user->email = $email;
                    $user->auth_key = User::generateAuthKey();
                    $user->status = User::STATUS_ACTIVE;
                    $user->created_at = gmdate('Y-m-d H:i:s');
                    $user->updated_at = gmdate('Y-m-d H:i:s');
                    $user->setPassword($password);
                    if (!$user->save(false)) {
                        throw new \Exception('Cannot create user ' . $username . ': ' . json_encode($user->getErrors()));
                    }
                } else {
                    $user->email = $email;
                    $user->setPassword($password);
                    $user->status = User::STATUS_ACTIVE;
                    $user->updated_at = gmdate('Y-m-d H:i:s');
                    if (!$user->save(false)) {
                        throw new \Exception('Cannot update user ' . $username . ': ' . json_encode($user->getErrors()));
                    }
                }

                $this->ensureProfile((int) $user->id, $profileName);
                $this->assignRole($auth, (int) $user->id, $role);

                // Driver profile for driver1.
                if ($username === 'driver1') {
                    $this->ensureDriver((int) $user->id);
                }

                $transaction->commit();
            } catch (\Throwable $e) {
                $transaction->rollBack();
                $this->stderr('Failed to seed account ' . $username . ': ' . $e->getMessage() . PHP_EOL);
            }
        }
    }

    private function ensureProfile(int $userId, string $name): void
    {
        $profile = UserProfile::find()->where(['user_id' => $userId])->one();
        if ($profile === null) {
            $profile = new UserProfile();
            $profile->user_id = $userId;
            $profile->full_name = $name;
            $profile->phone = '';
            $profile->created_at = gmdate('Y-m-d H:i:s');
            $profile->updated_at = gmdate('Y-m-d H:i:s');
            $profile->save(false);
        }
    }

    private function ensureDriver(int $userId): void
    {
        if (Driver::find()->where(['user_id' => $userId])->exists()) {
            return;
        }
        $driver = new Driver();
        $driver->user_id = $userId;
        $driver->driver_code = 'DRV' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
        $driver->license_number = '';
        $driver->status = Driver::STATUS_ACTIVE;
        $driver->availability = Driver::AVAILABILITY_AVAILABLE;
        $driver->created_at = gmdate('Y-m-d H:i:s');
        $driver->updated_at = gmdate('Y-m-d H:i:s');
        $driver->save(false);
    }

    private function assignRole($auth, int $userId, string $role): void
    {
        if ($auth->getAssignment($role, $userId) !== null) {
            return;
        }
        $auth->assign($auth->getRole($role), $userId);
    }
}
