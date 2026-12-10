<?php

declare(strict_types=1);

/**
 * One-shot seed script for Step 3 smoke test. Deletes itself after running.
 * Seeds an admin user, a driver profile, and a customer.
 */

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/common/config/bootstrap.php';

$app = new \yii\console\Application(require __DIR__ . '/console/config/main.php');
$db = $app->get('db');

// Make seed idempotent
$db->createCommand()->delete('user_profiles')->execute();
$db->createCommand()->delete('user_sessions')->execute();
$db->createCommand()->delete('driver_vehicles')->execute();
$db->createCommand()->delete('drivers')->execute();
$db->createCommand()->delete('customers')->execute();
$db->createCommand()->delete('pricing_rules')->execute();
$db->createCommand()->delete('delivery_zones')->execute();
$db->createCommand()->delete('users')->execute();

$hash = password_hash('admin123', PASSWORD_BCRYPT);
$auth = Yii::$app->security->generateRandomString();

$db->createCommand()->insert('users', [
    'username' => 'admin',
    'email' => 'admin@satya.test',
    'password_hash' => $hash,
    'auth_key' => $auth,
    'status' => 10,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();
$uid = (int) $db->getLastInsertID();

$db->createCommand()->insert('user_profiles', [
    'user_id' => $uid,
    'full_name' => 'Admin User',
    'phone' => '0123456789',
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();

// Driver user + profile
$db->createCommand()->insert('users', [
    'username' => 'driver1',
    'email' => 'driver1@satya.test',
    'password_hash' => password_hash('driver123', PASSWORD_BCRYPT),
    'auth_key' => Yii::$app->security->generateRandomString(),
    'status' => 10,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();
$did = (int) $db->getLastInsertID();

$db->createCommand()->insert('drivers', [
    'user_id' => $did,
    'driver_code' => 'DRV-0001',
    'license_number' => 'LIC-001',
    'status' => 10,
    'availability' => 10,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();

$db->createCommand()->insert('user_profiles', [
    'user_id' => $did,
    'full_name' => 'Driver One',
    'phone' => '0987654321',
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();

// A customer
$db->createCommand()->insert('customers', [
    'customer_code' => 'CUST-0001',
    'name' => 'Test Customer',
    'phone' => '0555123456',
    'email' => 'cust@satya.test',
    'status' => 10,
    'created_by' => $uid,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();

// A vehicle
$db->createCommand()->insert('vehicles', [
    'vehicle_code' => 'VEH-0001',
    'plate_number' => 'ABC-1234',
    'make' => 'Honda',
    'model' => 'Wave',
    'year' => '2022',
    'vehicle_type' => 'motorbike',
    'max_weight_kg' => 50.00,
    'status' => 10,
    'created_by' => $uid,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();

// A delivery zone + pricing rules (so pricing preview works)
$db->createCommand()->insert('delivery_zones', [
    'zone_code' => 'PHN-CENTRAL',
    'name' => 'Phnom Penh Central',
    'description' => 'Central district zone',
    'base_fee' => 3.00,
    'currency' => 'USD',
    'min_per_km' => 0.50,
    'status' => 10,
    'created_by' => $uid,
    'created_at' => gmdate('Y-m-d H:i:s'),
])->execute();
$zoneId = (int) $db->getLastInsertID();

foreach ([
    ['rule_type' => 'base_fee', 'rate' => 3.00, 'min_value' => null, 'max_value' => null],
    ['rule_type' => 'per_km', 'rate' => 1.50, 'min_value' => null, 'max_value' => null],
    ['rule_type' => 'volume', 'rate' => 0.50, 'min_value' => null, 'max_value' => null],
] as $rule) {
    $db->createCommand()->insert('pricing_rules', array_merge($rule, [
        'zone_id' => $zoneId,
        'currency' => 'USD',
        'is_active' => 10,
        'created_by' => $uid,
        'created_at' => gmdate('Y-m-d H:i:s'),
    ]))->execute();
}

echo "Seeded: admin uid=$uid, driver uid=$did, customer, zone id=$zoneId" . PHP_EOL;
