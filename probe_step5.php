<?php

declare(strict_types=1);

/**
 * Step 5 E2E probe: live GPS tracking + public customer tracking.
 *
 * Covers:
 *   1. driver web tier GPS ingestion (session + CSRF, /driver/gps)
 *   2. API Bearer GPS ingestion (/api/v1/tracking/location + /latest)
 *   3. WebSocket pipeline (node server + ingest + a real WS client
 *      observing delivery-status and driver-location events)
 *   4. public /track page (rate limiting + privacy: no phones/notes/addresses)
 *   5. dispatcher /admin/tracking page
 *   6. DB invariants (received_at, open session, terminal states)
 *
 * Requires: `php -S localhost:8080 router.php` running, MySQL up.
 * The probe starts the node WS server itself if :8090 is not answering.
 */

$base = 'http://localhost:8080';
$failures = 0;
$checks = 0;

function check(bool $cond, string $label, string $detail = ''): void
{
    global $failures, $checks;
    $checks++;
    if ($cond) {
        echo "  PASS $label" . ($detail !== '' ? " ($detail)" : '') . "\n";
    } else {
        $failures++;
        echo "  FAIL $label" . ($detail !== '' ? " ($detail)" : '') . "\n";
    }
}

// ---------------------------------------------------------------------------
// curl helpers
// ---------------------------------------------------------------------------

/**
 * @param array<string,string>|null $headers
 * @param array{cookieFile?:string, follow?:bool, raw?:bool} $opts
 * @return array{code:int, body:string, json:?array}
 */
function req(string $method, string $path, ?array $headers = null, $body = null, array $opts = []): array
{
    global $base;
    $ch = curl_init($base . $path);
    $h = ['Accept: application/json'];
    if ($headers !== null) {
        foreach ($headers as $k => $v) {
            $h[] = "$k: $v";
        }
    }
    if ($body !== null) {
        if (is_array($body)) {
            $h[] = 'Content-Type: application/x-www-form-urlencoded';
            $body = http_build_query($body, '', '&', PHP_QUERY_RFC1738);
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $cookieFile = $opts['cookieFile'] ?? null;
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_FOLLOWLOCATION => $opts['follow'] ?? true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $raw = $raw === false ? '' : (string) $raw;

    return [
        'code' => $code,
        'body' => $raw,
        'json' => json_decode($raw, true),
    ];
}

/** Login against a web tier; returns a fresh cookie jar path. */
function webLogin(string $tierPath, string $csrfParam, string $cookieName, string $user, string $pass): string
{
    global $base;
    $jar = tempnam(sys_get_temp_dir(), 's5c_');
    $r = req('GET', $tierPath, null, null, ['cookieFile' => $jar, 'follow' => false]);
    preg_match('/name="' . $csrfParam . '"[^>]*value="([^"]+)"/', $r['body'], $m);
    $csrf = $m[1] ?? '';
    $cookieHeader = '';
    if (is_file($jar)) {
        foreach (file($jar, FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with($line, "# ") || $line === '') {
                continue;
            }
            $cols = explode("\t", trim($line));
            if (($cols[5] ?? '') === $cookieName) {
                $cookieHeader = "$cookieName=" . ($cols[6] ?? '');
            }
        }
    }
    $post = [
        'LoginForm[username]' => $user,
        'LoginForm[password]' => $pass,
        $csrfParam => $csrf,
    ];
    $r2 = req('POST', $tierPath, ['Cookie' => $cookieHeader, 'Content-Type' => 'application/x-www-form-urlencoded'], http_build_query($post, '', '&', PHP_QUERY_RFC1738), ['cookieFile' => $jar, 'follow' => false]);

    return $jar;
}

function apiToken(string $user, string $pass): ?string
{
    $r = req('POST', '/api/v1/auth/login', ['Content-Type' => 'application/x-www-form-urlencoded'], http_build_query(['username' => $user, 'password' => $pass], '', '&', PHP_QUERY_RFC1738));
    return $r['json']['token'] ?? null;
}

// ---------------------------------------------------------------------------
// reset: make the probe idempotent
// ---------------------------------------------------------------------------

echo "[0] Reset\n";
$pdo = new PDO('mysql:host=localhost;dbname=delivery_system', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM driver_locations");
$pdo->exec("DELETE FROM driver_location_sessions");
$pdo->exec("DELETE FROM delivery_status_history WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_attempts WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_proofs WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_returns WHERE delivery_id IN (1,2)");
$pdo->exec("DELETE FROM delivery_assignments WHERE delivery_id IN (1,2)");
$pdo->exec("UPDATE deliveries SET status=10, delivered_at=NULL, cancelled_at=NULL WHERE id IN (1,2)");
$pdo->exec("UPDATE drivers SET availability=10");

// second driver (content-based: ids drift between runs)
$pdo->exec("DELETE FROM delivery_assignments WHERE driver_id IN (SELECT id FROM drivers WHERE driver_code='DRV-0002')");
$pdo->exec("DELETE FROM drivers WHERE driver_code='DRV-0002'");
foreach ($pdo->query("SELECT id FROM users WHERE username='driver2'")->fetchAll(PDO::FETCH_COLUMN) as $uid) {
    $pdo->exec("DELETE FROM user_sessions WHERE user_id=$uid");
    $pdo->exec("DELETE FROM user_profiles WHERE user_id=$uid");
    $pdo->exec("DELETE FROM users WHERE id=$uid");
}
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");
$pdo->prepare("INSERT INTO users (username, email, password_hash, auth_key, status, created_at) VALUES (?,?,?,?,10,NOW())")
    ->execute(['driver2', 'driver2@test.com', password_hash('driver223', PASSWORD_DEFAULT), bin2hex(random_bytes(16))]);
$u2 = (int) $pdo->query("SELECT id FROM users WHERE username='driver2'")->fetchColumn();
$pdo->prepare("INSERT INTO user_profiles (user_id, full_name, phone, created_at) VALUES (?,?,?,NOW())")->execute([$u2, 'Driver Two', '0987654']);
$pdo->prepare("INSERT INTO drivers (user_id, driver_code, license_number, status, availability, created_at) VALUES (?,?,?,10,10,NOW())")->execute([$u2, 'DRV-0002', 'LIC-2']);

// PII markers: stash internal notes on order 7 so we can prove they are NOT leaked
$origNotes = $pdo->query("SELECT notes FROM orders WHERE id=7")->fetchColumn();
$pdo->exec("UPDATE orders SET notes='INTERNAL-NOTE-SECRET-XYZ' WHERE id=7");

// PII marker: a customer contact phone that must never surface on /track
$pdo->exec("DELETE FROM customer_contacts WHERE customer_id=3 AND phone='098765SECRETPII'");
$pdo->exec("INSERT INTO customer_contacts (customer_id, phone, is_default, created_at) VALUES (3, '098765SECRETPII', 0, NOW())");

// clear the frontend FileCache (rate-limit counters from previous runs)
$cacheDir = __DIR__ . '/frontend/runtime/cache';
if (is_dir($cacheDir)) {
    $rii = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($cacheDir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($rii as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
}
echo "  reset done\n";

// constants used below
$code1 = $pdo->query("SELECT delivery_code FROM deliveries WHERE id=1")->fetchColumn();
$trk1 = $pdo->query("SELECT tracking_number FROM orders WHERE id=7")->fetchColumn();
$driver1Id = 3;

// ---------------------------------------------------------------------------
// WS server lifecycle
// ---------------------------------------------------------------------------

echo "[W] WebSocket server\n";
$wsHealth = @file_get_contents('http://127.0.0.1:8090/health');
$wsSpawned = false;
if ($wsHealth === false) {
    $cmd = 'node ' . escapeshellarg(__DIR__ . '/websocket/server/index.js');
    $node = proc_open($cmd, [1 => ['file', __DIR__ . '/websocket/server/probe_out.log', 'w'], 2 => ['file', __DIR__ . '/websocket/server/probe_err.log', 'w']], $pipes, __DIR__ . '/websocket/server');
    $wsSpawned = $node !== false;
    for ($i = 0; $i < 40 && $wsSpawned; $i++) {
        sleep(1);
        $wsHealth = @file_get_contents('http://127.0.0.1:8090/health');
        if ($wsHealth !== false) {
            break;
        }
    }
}
check($wsHealth !== false, 'ws server reachable on :8090 (spawned by probe: ' . ($wsSpawned ? 'yes' : 'already up') . ')');

// ---------------------------------------------------------------------------
// 1. driver web tier GPS (session + CSRF)
// ---------------------------------------------------------------------------

echo "[1] Driver web GPS (/driver/gps)\n";
$driverJar = webLogin('/site/login', '_csrf-frontend', 'advanced-frontend', 'driver1', 'driver123');
$dash = req('GET', '/driver/dashboard', null, null, ['cookieFile' => $driverJar]);
check($dash['code'] === 200, 'driver dashboard loads (code=' . $dash['code'] . ')');

// The embedded watcher needs the CSRF token; grab it from the page script.
preg_match('/csrf:\s*"([^"]+)"/', $dash['body'], $csrfM);
$csrf = $csrfM[1] ?? '';
check($csrf !== '', 'gps script embeds CSRF token');

$r = req('POST', '/driver/gps', [
    'Content-Type' => 'application/json',
    'X-CSRF-Token' => $csrf,
], json_encode([
    'latitude' => 11.55,
    'longitude' => 104.92,
    'accuracy' => 12.5,
    'speed_kmh' => 30,
    'heading' => 90,
    'recorded_at' => gmdate('Y-m-d\TH:i:s', time() - 10) . 'Z',
]), ['cookieFile' => $driverJar, 'follow' => false]);
$j = $r['json'] ?? [];
check($r['code'] === 200 && ($j['ok'] ?? false) === true, 'driver web gps fix accepted (code=' . $r['code'] . ')');

$locRow = $pdo->query("SELECT * FROM driver_locations WHERE driver_id=$driver1Id ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
check($locRow !== false && $locRow !== null, 'location row stored for driver 1');
check(($locRow['received_at'] ?? '') !== '', 'received_at (server UTC) is set');
check(abs((float) $locRow['latitude'] - 11.55) < 0.001 && abs((float) $locRow['longitude'] - 104.92) < 0.001, 'coordinates stored');
$ses = $pdo->query("SELECT COUNT(*) FROM driver_location_sessions WHERE driver_id=$driver1Id AND ended_at IS NULL")->fetchColumn();
check((int) $ses === 1, 'open GPS session auto-created');

// anonymous POST must not work
$r = req('POST', '/driver/gps', ['Content-Type' => 'application/json'], json_encode(['latitude' => 11, 'longitude' => 104]), ['follow' => false]);
check($r['code'] !== 200, 'anonymous gps rejected (code=' . $r['code'] . ')');

// ---------------------------------------------------------------------------
// 2. API Bearer GPS
// ---------------------------------------------------------------------------

echo "[2] API Bearer GPS (/api/v1/tracking)\n";
$d1 = apiToken('driver1', 'driver123');
$adm = apiToken('admin', 'admin123');
check($d1 !== null && $adm !== null, 'driver1 + admin bearer tokens');

$r = req('POST', '/api/v1/tracking/location', ['Authorization' => "Bearer $d1", 'Content-Type' => 'application/json'], json_encode([
    'latitude' => 11.56,
    'longitude' => 104.93,
    'recorded_at' => '2026-12-10T05:00:00Z',
]));
check($r['code'] === 200 && ($r['json']['ok'] ?? false) === true, 'api location accepted (code=' . $r['code'] . ')');
check(($r['json']['session_id'] ?? null) !== null, 'session id returned');

$r = req('GET', '/api/v1/tracking/latest', ['Authorization' => "Bearer $d1"]);
check($r['code'] === 200 && abs(((float) ($r['json']['location']['latitude'] ?? 0)) - 11.56) < 0.001, 'api latest returns newest fix');

$r = req('POST', '/api/v1/tracking/location', ['Authorization' => "Bearer $adm", 'Content-Type' => 'application/json'], json_encode(['latitude' => 11, 'longitude' => 104]));
check($r['code'] === 401, 'admin (no driver profile) rejected 401 (code=' . $r['code'] . ')');

$r = req('POST', '/api/v1/tracking/location', ['Content-Type' => 'application/json'], json_encode(['latitude' => 11, 'longitude' => 104]));
check($r['code'] === 401, 'missing token rejected 401 (code=' . $r['code'] . ')');

$r = req('POST', '/api/v1/tracking/location', ['Authorization' => "Bearer $d1", 'Content-Type' => 'application/json'], json_encode(['latitude' => 999, 'longitude' => 104]));
check($r['code'] === 400, 'out-of-range latitude -> 400 (code=' . $r['code'] . ')');

$r = req('POST', '/api/v1/tracking/location', ['Authorization' => "Bearer $d1", 'Content-Type' => 'application/json'], json_encode(['longitude' => 104]));
check($r['code'] === 400, 'missing latitude -> 400 (code=' . $r['code'] . ')');

// ---------------------------------------------------------------------------
// 3. WebSocket pipeline
// ---------------------------------------------------------------------------

echo "[3] WebSocket event pipeline\n";
$cmd = 'node ' . escapeshellarg(__DIR__ . '/websocket/server/test-client.js')
    . ' ' . escapeshellarg("dispatch,delivery:$code1") . ' 5 30000';
$wsPipe = proc_open(
    $cmd,
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', __DIR__ . '/websocket/server/probe_client_err.log', 'w']],
    $wsPipes,
    __DIR__ . '/websocket/server'
);
$spawning = $wsPipe !== false;
sleep(2); // let the client connect + subscribe

// drive delivery 1: confirm -> ready -> assign(driver1) -> accept(driver1)
$r = req('POST', '/api/v1/dispatch/confirm', ['Authorization' => "Bearer $adm", 'Content-Type' => 'application/json'], json_encode(['delivery_id' => 1]));
check($r['code'] === 200, 'confirm 10->20');
$r = req('POST', '/api/v1/dispatch/ready', ['Authorization' => "Bearer $adm", 'Content-Type' => 'application/json'], json_encode(['delivery_id' => 1]));
check($r['code'] === 200, 'ready 20->30');
$r = req('POST', '/api/v1/dispatch/assign', ['Authorization' => "Bearer $adm", 'Content-Type' => 'application/json'], json_encode(['delivery_id' => 1, 'driver_id' => $driver1Id]));
check($r['code'] === 200, 'assign driver1 30->40');
$r = req('POST', "/api/v1/driver/jobs/1/accept", ['Authorization' => "Bearer $d1"]);
check($r['code'] === 200, 'driver1 accept 40->50');
$r = req('POST', '/api/v1/tracking/location', ['Authorization' => "Bearer $d1", 'Content-Type' => 'application/json'], json_encode([
    'latitude' => 11.57,
    'longitude' => 104.94,
    'speed_kmh' => 42,
]));
check($r['code'] === 200, 'driver1 location while on delivery1');

// The client exits after 5 events (or its 30s timeout); read until EOF.
$events = [];
if ($spawning) {
    while (($line = fgets($wsPipes[1])) !== false) {
        $line = trim((string) $line);
        if ($line !== '' && !str_starts_with($line, 'TIMEOUT')) {
            $events[] = $line;
        }
    }
    fclose($wsPipes[1]);
    $status = proc_get_status($wsPipe);
    while ($status['running']) {
        usleep(150000);
        $status = proc_get_status($wsPipe);
    }
    proc_close($wsPipe);
}
check(count($events) >= 5, 'ws client received >=5 events (got ' . count($events) . ')');

$hasStatus50 = false;
$hasLocation = false;
foreach ($events as $ev) {
    $e = json_decode($ev, true);
    if (!is_array($e)) {
        continue;
    }
    if (($e['type'] ?? '') === 'delivery-status' && ($e['status'] ?? 0) === 50 && ($e['delivery_code'] ?? '') === $code1) {
        $hasStatus50 = true;
    }
    if (($e['type'] ?? '') === 'driver-location' && ($e['delivery_code'] ?? '') === $code1 && ($e['driver_code'] ?? '') === 'DRV-0001') {
        $hasLocation = true;
    }
}
check($hasStatus50, 'delivery-status event (status 50) reached the delivery room');
check($hasLocation, 'driver-location event with delivery_code reached the delivery room');

// ---------------------------------------------------------------------------
// 4. public /track page
// ---------------------------------------------------------------------------

echo "[4] Public /track page\n";
$r = req('GET', '/track');
check($r['code'] === 200, 'track page renders for guests (code=' . $r['code'] . ')');

$r = req('GET', '/track?t=' . rawurlencode($trk1));
check($r['code'] === 200 && str_contains($r['body'], $trk1), 'lookup by tracking number');
check(str_contains($r['body'], 'Accepted'), 'current status label shown');
check(str_contains($r['body'], $code1), 'delivery code shown');
check(str_contains($r['body'], 'track-live-map'), 'live map section rendered (driver active)');

// privacy: none of these may appear in the page
$leak = [];
foreach ($pdo->query("SELECT phone FROM customer_contacts WHERE customer_id=3")->fetchAll(PDO::FETCH_COLUMN) as $ph) {
    if ((string) $ph !== '' && str_contains($r['body'], (string) $ph)) {
        $leak[] = 'customer phone ' . $ph;
    }
}
foreach ($pdo->query("SELECT up.phone FROM user_profiles up JOIN drivers d ON d.user_id=up.user_id WHERE up.phone IS NOT NULL AND up.phone <> ''")->fetchAll(PDO::FETCH_COLUMN) as $ph) {
    if (str_contains($r['body'], (string) $ph)) {
        $leak[] = 'driver phone ' . $ph;
    }
}
check($leak === [], 'no phone numbers leaked', implode('; ', $leak));
check(!str_contains($r['body'], 'INTERNAL-NOTE-SECRET-XYZ'), 'internal order notes not leaked');
$addrLeak = false;
foreach ($pdo->query("SELECT address_text FROM order_addresses WHERE order_id=7 AND address_text IS NOT NULL AND address_text <> ''")->fetchAll(PDO::FETCH_COLUMN) as $txt) {
    if (str_contains($r['body'], (string) $txt)) {
        $addrLeak = true;
    }
}
check(!$addrLeak, 'order addresses not leaked');

$r = req('GET', '/track?t=TRK-DOES-NOT-EXIST');
check($r['code'] === 200 && str_contains($r['body'], 'No delivery found'), 'unknown number -> friendly not-found');

// rate limiting: 20 lookups / 300s per IP. We already did 3; hammer it.
$codes = [];
for ($i = 0; $i < 25; $i++) {
    $codes[] = req('GET', '/track?t=' . rawurlencode($trk1))['code'];
}
check(in_array(429, $codes, true), 'rate limiter returns 429 within 25 rapid lookups');
check(end($codes) === 429, 'sustained lookups stay 429 after the limit');

// ---------------------------------------------------------------------------
// 5. dispatcher /admin/tracking page
// ---------------------------------------------------------------------------

echo "[5] Dispatcher live map (/admin/tracking)\n";
$adminJar = webLogin('/admin/site/login', '_csrf-backend', 'advanced-backend', 'admin', 'admin123');
$r = req('GET', '/admin/tracking', null, null, ['cookieFile' => $adminJar]);
check($r['code'] === 200, 'tracking page loads for admin (code=' . $r['code'] . ')');
check(str_contains($r['body'], 'DRV-0001'), 'driver list includes DRV-0001');
check(str_contains($r['body'], $code1), 'active delivery list includes delivery 1');
check(str_contains($r['body'], 'ws://') && str_contains($r['body'], 'driver-location'), 'ws client bootstrap embedded');

$r = req('GET', '/admin/tracking', null, null, ['follow' => false]);
check(in_array($r['code'], [302, 403], true), 'unauthenticated /admin/tracking redirects (code=' . $r['code'] . ')');

// ---------------------------------------------------------------------------
// 6. DB invariants
// ---------------------------------------------------------------------------

echo "[6] DB invariants\n";
$count = (int) $pdo->query("SELECT COUNT(*) FROM driver_locations WHERE driver_id=$driver1Id")->fetchColumn();
check($count >= 3, "driver1 location rows stored (rows=$count)");
$missing = (int) $pdo->query("SELECT COUNT(*) FROM driver_locations WHERE driver_id=$driver1Id AND received_at IS NULL")->fetchColumn();
check($missing === 0, 'every location row has received_at');
check((int) $pdo->query("SELECT COUNT(*) FROM driver_location_sessions WHERE driver_id=$driver1Id AND ended_at IS NULL")->fetchColumn() === 1, 'one open GPS session for driver1');
check((int) $pdo->query("SELECT status FROM deliveries WHERE id=1")->fetchColumn() === 50, 'delivery1 at accepted(50)');
check((int) $pdo->query("SELECT COUNT(*) FROM delivery_assignments WHERE delivery_id=1 AND driver_id=$driver1Id AND status=10")->fetchColumn() === 1, 'active assignment row (driver1, delivery1)');
check((int) $pdo->query("SELECT availability FROM drivers WHERE id=$driver1Id")->fetchColumn() === 20, 'driver1 availability=on-delivery(20)');

// ---------------------------------------------------------------------------
// cleanup
// ---------------------------------------------------------------------------

$pdo->exec("UPDATE orders SET notes=" . $pdo->quote((string) $origNotes) . " WHERE id=7");
$pdo->exec("DELETE FROM customer_contacts WHERE customer_id=3 AND phone='098765SECRETPII'");
if ($wsSpawned) {
    @proc_terminate($node);
    @proc_close($node);
}
@unlink(__DIR__ . '/websocket/server/probe_client_err.log');
@unlink(__DIR__ . '/websocket/server/probe_out.log');
@unlink(__DIR__ . '/websocket/server/probe_err.log');
@unlink($driverJar);
@unlink($adminJar);

echo "\n=== Step 5 E2E failures: $failures ===\n";
exit($failures > 0 ? 1 : 0);
