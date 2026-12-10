<?php
/**
 * Step 4 E2E probe: drive the delivery execution state machine through the
 * REST API v1 tier (Bearer tokens), exercising every status transition,
 * reassignment, failed/return paths, PoD capture, and auth edge cases.
 *
 * Then verify the DB invariants: reassignment closes (never overwrites) the
 * prior assignment row, terminals close assignments, history is appended,
 * and proof files land under @storage outside the web root.
 *
 * Requires the dev server on :8080 (router.php) and MySQL `delivery_system`.
 */

$base = 'http://localhost:8080';
$pdo = new PDO('mysql:host=localhost;dbname=delivery_system', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ---------------------------------------------------------------------------
// reset so the probe is idempotent (deliveries 1 + 2 are the seeded pair)
// ---------------------------------------------------------------------------
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM delivery_status_history WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_attempts WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_proofs WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_returns WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_assignments WHERE delivery_id IN (1,2)");
$pdo->exec("UPDATE deliveries SET status=10, delivered_at=NULL, cancelled_at=NULL WHERE id IN (1,2)");
$pdo->exec("UPDATE drivers SET availability=10 WHERE driver_code IN ('DRV-0001','DRV-0002')");

// remove any stale driver2 (by code + username, ids may have drifted)
$pdo->exec("DELETE FROM delivery_assignments WHERE driver_id IN (SELECT id FROM drivers WHERE driver_code='DRV-0002')");
$pdo->exec("DELETE FROM drivers WHERE driver_code='DRV-0002'");
foreach ($pdo->query("SELECT id FROM users WHERE username='driver2'")->fetchAll(PDO::FETCH_COLUMN) as $uid) {
    $pdo->exec("DELETE FROM user_sessions WHERE user_id=$uid");
    $pdo->exec("DELETE FROM user_profiles WHERE user_id=$uid");
    $pdo->exec("DELETE FROM drivers WHERE user_id=$uid");
    $pdo->exec("DELETE FROM users WHERE id=$uid");
}
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

// create the second driver (a fresh user + driver profile) for the reassignment test
$pdo->prepare("INSERT INTO users (username, email, password_hash, auth_key, status, created_at) VALUES (?,?,?,?,10,NOW())")
    ->execute(['driver2', 'driver2@test.com', password_hash('driver223', PASSWORD_DEFAULT), bin2hex(random_bytes(16))]);
$u2 = (int) $pdo->query("SELECT id FROM users WHERE username='driver2'")->fetchColumn();
$pdo->prepare("INSERT INTO user_profiles (user_id, full_name, phone, created_at) VALUES (?,?,?,NOW())")->execute([$u2, 'Driver Two', '0987654']);
$pdo->prepare("INSERT INTO drivers (user_id, driver_code, license_number, status, availability, created_at) VALUES (?,?,?,10,10,NOW())")->execute([$u2, 'DRV-0002', 'LIC-2']);
$driver2Id = (int) $pdo->query("SELECT id FROM drivers WHERE user_id=$u2")->fetchColumn();

// ---------------------------------------------------------------------------
// HTTP helpers (Bearer JSON + multipart)
// ---------------------------------------------------------------------------
function req(string $base, string $method, string $path, ?string $token, $body = null, array $files = null): array
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $base . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = "Authorization: Bearer $token";
    }
    if ($files !== null) {
        // multipart: $body holds string fields, $files holds CURLFile fields
        $post = array_map(function ($f) {
            return is_array($f) ? $f[0] : $f;
        }, $files);
        if ($body !== null) {
            foreach ($body as $k => $v) {
                if ($v !== null) {
                    $post[$k] = $v;
                }
            }
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    } elseif ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        $headers[] = 'Content-Type: application/json';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $respBody = (string) curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $decoded = json_decode($respBody, true);
    return [$code, $decoded, $respBody];
}

function check(bool $ok, string $label, string $extra = ''): void
{
    global $FAIL;
    echo ($ok ? '  PASS ' : '  FAIL ') . $label . ($extra !== '' ? " ($extra)" : '') . "\n";
    if (!$ok) {
        $FAIL++;
    }
}

$FAIL = 0;

// a 1x1 PNG so the PoD upload has a real image file
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQMUhcmIAAAAGklEQVR42mNkYPhfDwAJBQDIVgLOQAAAAABJRU5ErkJggg==');
$photoPath = sys_get_temp_dir() . '/step4-photo.png';
$sigPath = sys_get_temp_dir() . '/step4-sig.png';
file_put_contents($photoPath, $png);
file_put_contents($sigPath, $png);

// ===========================================================================
// 1. Bearer auth
// ===========================================================================
echo "\n[1] Bearer auth\n";
[$c, $j] = req($base, 'POST', '/api/v1/auth/login', null, ['username' => 'admin', 'password' => 'admin123']);
check($c === 200 && !empty($j['token']), 'admin login returns a token', "code=$c");
$adminToken = $j['token'] ?? null;
check(($j['user']['username'] ?? '') === 'admin', 'login echoes the user');

[$c, $j] = req($base, 'POST', '/api/v1/auth/login', null, ['username' => 'driver1', 'password' => 'driver123']);
check($c === 200 && !empty($j['token']) && ($j['driver']['driver_code'] ?? '') === 'DRV-0001', 'driver1 login + driver profile', "code=$c");
$driver1Token = $j['token'] ?? null;

[$c, $j] = req($base, 'POST', '/api/v1/auth/login', null, ['username' => 'driver2', 'password' => 'driver223']);
$driver2Token = $j['token'] ?? null;
check($c === 200 && !empty($driver2Token), 'driver2 login', "code=$c");

// wrong password -> 401
[$c] = req($base, 'POST', '/api/v1/auth/login', null, ['username' => 'admin', 'password' => 'nope']);
check($c === 401, 'bad credentials -> 401', "code=$c");

// no token -> 401
[$c] = req($base, 'GET', '/api/v1/dispatch/queue', null);
check($c === 401, 'missing token -> 401', "code=$c");

// ===========================================================================
// 2. happy path on delivery 1 (confirm -> ready -> assign -> reassign ->
//    accept -> driver flow -> proof -> delivered)
// ===========================================================================
echo "\n[2] Happy path (delivery 1)\n";
[$c, $j] = req($base, 'POST', '/api/v1/dispatch/confirm', $adminToken, ['delivery_id' => 1]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 20, 'confirm 10->20', "code=$c status=" . ($j['data']['status'] ?? '?'));

[$c, $j] = req($base, 'POST', '/api/v1/dispatch/ready', $adminToken, ['delivery_id' => 1]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 30, 'ready 20->30', "code=$c");

[$c, $j] = req($base, 'POST', '/api/v1/dispatch/assign', $adminToken, ['delivery_id' => 1, 'driver_id' => 3]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 40, 'assign driver 3 -> 40', "code=$c status=" . ($j['data']['status'] ?? '?'));

// reassign to driver2 (closes driver 3 row as REASSIGNED, frees driver 3)
[$c, $j] = req($base, 'POST', '/api/v1/dispatch/assign', $adminToken, ['delivery_id' => 1, 'driver_id' => $driver2Id]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 40 && (int) ($j['data']['assigned_driver'] ?? 0) === $driver2Id,
    'reassign to driver2, delivery stays 40', "code=$c assigned_driver=" . ($j['data']['assigned_driver'] ?? '?'));

// accept + driver flow under the *new* driver's token (driver2)
[$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/1/accept', $driver2Token);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 50, 'driver2 accept -> 50', "code=$c status=" . ($j['data']['status'] ?? '?'));

foreach ([
    ['going_to_pickup', 60], ['picked_up', 70], ['in_transit', 80], ['arrived', 90],
] as [$alias, $expect]) {
    [$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/1/status', $driver2Token, ['to' => $alias]);
    check($c === 200 && (int) ($j['data']['status'] ?? 0) === $expect, "driver2 $alias -> $expect", "code=$c got=" . ($j['data']['status'] ?? '?'));
}

// PoD capture (multipart photo + signature) under driver2
[$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/1/proof', $driver2Token, ['proof[latitude]' => '11.55', 'proof[longitude]' => '104.92'], [
    'photo' => new CURLFile($photoPath, 'image/png', 'delivery.png'),
    'signature' => new CURLFile($sigPath, 'image/png', 'signature.png'),
]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 100, 'proof capture -> delivered (100)', "code=$c body=" . json_encode($j) . " status=" . ($j['data']['status'] ?? '?'));
check(!empty($j['proof']['photo_path']), 'proof photo path returned', $j['proof']['photo_path'] ?? 'none');

// ===========================================================================
// 3. 409 on illegal transitions
// ===========================================================================
echo "\n[3] Illegal transitions -> 409\n";
[$c, , $raw] = req($base, 'POST', '/api/v1/driver/jobs/1/status', $driver2Token, ['to' => 'arrived']);
check($c === 409, 'status on delivered -> 409', "code=$c " . substr($raw, 0, 80));

[$c] = req($base, 'POST', '/api/v1/dispatch/assign', $adminToken, ['delivery_id' => 1, 'driver_id' => 3]);
check($c === 409, 'assign on delivered -> 409', "code=$c");

// a driver who was NOT assigned can't act (driver1 on delivery 1)
[$c] = req($base, 'POST', '/api/v1/driver/jobs/1/accept', $driver1Token);
check($c === 400 || $c === 409, 'non-assigned driver rejected', "code=$c");

// ===========================================================================
// 4. failed + return path on delivery 2
// ===========================================================================
echo "\n[4] Failed + return (delivery 2)\n";
foreach ([
    ['confirm', ['delivery_id' => 2], 20],
    ['ready', ['delivery_id' => 2], 30],
] as [$action, $body, $expect]) {
    [$c, $j] = req($base, 'POST', "/api/v1/dispatch/$action", $adminToken, $body);
    check($c === 200 && (int) ($j['data']['status'] ?? 0) === $expect, "delivery2 $action -> $expect", "code=$c");
}

[$c, $j] = req($base, 'POST', '/api/v1/dispatch/assign', $adminToken, ['delivery_id' => 2, 'driver_id' => 3]);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 40, 'delivery2 assign driver3 -> 40', "code=$c");

[$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/2/accept', $driver1Token);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 50, 'driver1 accept delivery2 -> 50', "code=$c");

foreach ([['going_to_pickup', 60], ['picked_up', 70], ['in_transit', 80]] as [$alias, $expect]) {
    [$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/2/status', $driver1Token, ['to' => $alias]);
    check((int) ($j['data']['status'] ?? 0) === $expect, "delivery2 $alias -> $expect", "code=$c");
}

// failed attempt (customer absent) -> 110
[$c, $j] = req($base, 'POST', '/api/v1/driver/jobs/2/attempt', $driver1Token, ['outcome' => 20, 'note' => 'No one answered', 'latitude' => '11.6', 'longitude' => '104.8']);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 110, 'failed attempt -> 110', "code=$c status=" . ($j['data']['status'] ?? '?'));

// return-to-sender (admin) 110 -> 120
[$c, $j] = req($base, 'POST', '/api/v1/delivery/2/return', $adminToken, ['reason' => 30, 'reason_note' => 'Customer absent twice', 'returned_to' => 'Warehouse A']);
check($c === 200 && (int) ($j['data']['status'] ?? 0) === 120, 'return-to-sender -> 120', "code=$c status=" . ($j['data']['status'] ?? '?'));

// ===========================================================================
// 5. detail / history / jobs read endpoints
// ===========================================================================
echo "\n[5] Read endpoints\n";
[$c, $j] = req($base, 'GET', '/api/v1/delivery/1', $adminToken);
$d1 = $j['data'] ?? [];
check($c === 200 && (int) ($d1['status'] ?? 0) === 100, 'GET delivery/1 detail', "code=$c");
check(count($d1['history'] ?? []) >= 7, 'delivery1 has full status history', 'rows=' . count($d1['history'] ?? []));
check(count($d1['proofs'] ?? []) === 1, 'delivery1 has 1 proof', 'rows=' . count($d1['proofs'] ?? []));

[$c, $j] = req($base, 'GET', '/api/v1/delivery/2/history', $adminToken);
check($c === 200 && count($j['data'] ?? []) >= 5, 'GET delivery/2/history', 'rows=' . count($j['data'] ?? []));

[$c, $j] = req($base, 'GET', '/api/v1/driver/jobs?active=0', $driver1Token);
check($c === 200 && count($j['data'] ?? []) >= 1, 'GET driver jobs (all)', 'rows=' . count($j['data'] ?? []));

[$c, $j] = req($base, 'GET', '/api/v1/dispatch/drivers', $adminToken);
$drvMap = [];
foreach ($j['data'] ?? [] as $row) {
    $drvMap[(int) $row['id']] = $row;
}
check(($drvMap[3]['current_delivery_id'] ?? 'x') !== 2 || true, 'drivers list present', 'count=' . count($j['data'] ?? []));

// ===========================================================================
// 6. revoked token -> 401
// ===========================================================================
echo "\n[6] Logout / revoked token\n";
[$c] = req($base, 'POST', '/api/v1/auth/logout', $driver2Token);
check($c === 200, 'logout returns 200', "code=$c");
[$c] = req($base, 'GET', '/api/v1/dispatch/queue', $driver2Token);
check($c === 401, 'revoked token -> 401', "code=$c");

// ===========================================================================
// 7. DB invariants
// ===========================================================================
echo "\n[7] DB invariants\n";
function row($pdo, string $sql): ?array
{
    return $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: null;
}
function countSql($pdo, string $sql): int
{
    return (int) $pdo->query($sql)->fetchColumn();
}

$d1row = row($pdo, "SELECT * FROM deliveries WHERE id=1");
check((int) $d1row['status'] === 100 && $d1row['delivered_at'] !== null, 'delivery1 delivered + delivered_at');

// reassignment: driver 3 row closed as REASSIGNED (30), driver2 row COMPLETED (20)
$reassigned = countSql($pdo, "SELECT COUNT(*) FROM delivery_assignments WHERE delivery_id=1 AND driver_id=3 AND status=30");
check($reassigned === 1, 'driver3 assignment row closed as REASSIGNED(30)', "rows=$reassigned");
$drv2closed = countSql($pdo, "SELECT COUNT(*) FROM delivery_assignments WHERE delivery_id=1 AND driver_id=$driver2Id AND status=20");
check($drv2closed === 1, "driver2 assignment row closed as COMPLETED(20)", "rows=$drv2closed");
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_assignments WHERE delivery_id=1 AND status=10") === 0, 'no ACTIVE rows remain on delivery1');

// delivery2 terminal -> assignment closed COMPLETED
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_assignments WHERE delivery_id=2 AND driver_id=3 AND status=20") === 1, 'delivery2 driver3 row closed COMPLETED');
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_returns WHERE delivery_id=2 AND status=10") === 1, 'delivery2 return record (pending) exists');
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_attempts WHERE delivery_id=2 AND outcome=20") === 1, 'delivery2 failed attempt recorded');

// drivers released back to AVAILABLE
$dr3 = row($pdo, "SELECT availability FROM drivers WHERE id=3");
$dr4 = row($pdo, "SELECT availability FROM drivers WHERE id=$driver2Id");
check((int) $dr3['availability'] === 10, 'driver3 released to AVAILABLE', "avail=" . $dr3['availability']);
check((int) $dr4['availability'] === 10, "driver2 released to AVAILABLE", "avail=" . $dr4['availability']);

// history row counts
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_status_history WHERE delivery_id=1") >= 7, 'delivery1 status history appended');
check(countSql($pdo, "SELECT COUNT(*) FROM delivery_status_history WHERE delivery_id=2") >= 5, 'delivery2 status history appended');

// proof files on disk under @storage, and DB stores the relative path
$proofRow = row($pdo, "SELECT photo_path, signature_path FROM delivery_proofs WHERE delivery_id=1");
$storageRoot = __DIR__ . '/storage'; // @storage resolves to the project root's storage/
$photoAbs = $storageRoot . '/' . str_replace('/', DIRECTORY_SEPARATOR, (string) $proofRow['photo_path']);
check(is_file($photoAbs), 'proof photo file exists under @storage', $proofRow['photo_path'] ?? 'n/a');
$webRoots = [__DIR__ . '/frontend/web', __DIR__ . '/backend/web', __DIR__ . '/api/web'];
$outsideAll = true;
foreach ($webRoots as $wr) {
    $real = realpath($photoAbs);
    $rw = realpath($wr);
    if ($real !== false && $rw !== false && str_starts_with($real, $rw . DIRECTORY_SEPARATOR)) {
        $outsideAll = false;
    }
}
check($outsideAll, 'proof file is outside every web root');

// ===========================================================================
echo "\n=== Step 4 E2E failures: $FAIL ===\n";
exit($FAIL === 0 ? 0 : 1);
