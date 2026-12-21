<?php

declare(strict_types=1);

/**
 * Admin-only checkup for the Traccar connection. Shows exactly what is wrong
 * (wrong address, login rejected, SSL problem, device not linked...) instead
 * of the vague "position unavailable" visitors see.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Vehicle.php';

$user = mahe_require_admin();
$config = require __DIR__ . '/../config/traccar.php';

$base = (string) $config['base_url'];
$usingToken = (string) $config['token'] !== '';
$auth = $usingToken
    ? 'Bearer ' . $config['token']
    : 'Basic ' . base64_encode($config['username'] . ':' . $config['password']);

/** @return array{ok:bool,status:int,error:string,data:mixed} */
function traccar_call(string $base, string $auth, string $path): array
{
    if ($base === '') {
        return ['ok' => false, 'status' => 0, 'error' => 'TRACCAR_SERVER_URL is empty in your .env file.', 'data' => null];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'error' => 'The PHP curl extension is not enabled (php.ini: remove the ; before extension=curl).', 'data' => null];
    }
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Authorization: ' . $auth, 'Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'error' => $err, 'data' => null];
    }
    $data = json_decode((string) $body, true);
    if ($status >= 400) {
        return ['ok' => false, 'status' => $status, 'error' => substr(trim(strip_tags((string) $body)), 0, 200), 'data' => null];
    }
    return ['ok' => is_array($data), 'status' => $status, 'error' => is_array($data) ? '' : 'Reply was not JSON.', 'data' => $data];
}

$devicesRes = traccar_call($base, $auth, '/api/devices');
$positionsRes = $devicesRes['ok'] ? traccar_call($base, $auth, '/api/positions') : ['ok' => false, 'data' => null];

$devices = $devicesRes['ok'] ? (array) $devicesRes['data'] : [];
$positions = [];
foreach ((array) ($positionsRes['data'] ?? []) as $p) {
    $positions[(string) ($p['deviceId'] ?? '')] = $p;
}
$deviceById = [];
foreach ($devices as $d) {
    $deviceById[(string) $d['id']] = $d;
}

$hint = '';
if (!$devicesRes['ok']) {
    $e = strtolower($devicesRes['error']);
    if (str_contains($e, 'ssl') || str_contains($e, 'certificate')) {
        $hint = 'XAMPP cannot verify secure (https) sites. Fix: download https://curl.se/ca/cacert.pem, save it as C:\\Xampp-2\\php\\extras\\ssl\\cacert.pem, then in C:\\Xampp-2\\php\\php.ini set  curl.cainfo = "C:\\Xampp-2\\php\\extras\\ssl\\cacert.pem"  and restart Apache.';
    } elseif ($devicesRes['status'] === 401 || $devicesRes['status'] === 403) {
        $hint = 'Traccar rejected the login. Check the email/password (or token) in .env, and that TRACCAR_API_TOKEN is empty if you use email + password.';
    } elseif (str_contains($e, 'resolve') || str_contains($e, 'connect') || str_contains($e, 'timed out')) {
        $hint = 'The server address could not be reached. Check TRACCAR_SERVER_URL (e.g. https://server.traccar.org) and your internet connection.';
    } elseif ($base === '') {
        $hint = 'Add TRACCAR_SERVER_URL to your .env file and restart Apache.';
    }
}

$vehicles = Vehicle::listActive();

mahe_admin_head('Traccar Check', 'vehicles', $user);
?>
<style>
  .ok{color:#0f5132;font-weight:700;} .bad{color:#842029;font-weight:700;}
  code{background:#f1f3f6;padding:2px 6px;border-radius:5px;font-size:12px;}
</style>
<div class="page-head"><h1>Traccar Connection Check</h1><a class="link" href="vehicles.php">&larr; Vehicles</a></div>

<div class="card">
  <h3>1. Connection</h3>
  <p style="margin:4px 0;font-size:13px;"><strong>Server:</strong> <?= $base !== '' ? '<code>' . mahe_e($base) . '</code>' : '<span class="bad">not set</span>' ?></p>
  <p style="margin:4px 0;font-size:13px;"><strong>Login method:</strong> <?= $usingToken ? 'API token' : ($config['username'] !== '' ? 'Email + password (' . mahe_e($config['username']) . ')' : '<span class="bad">nothing set</span>') ?></p>
  <p style="margin:8px 0 0;font-size:14px;">
    <?php if ($devicesRes['ok']): ?>
      <span class="ok">&#10003; Connected.</span> Traccar returned <?= count($devices) ?> device(s).
    <?php else: ?>
      <span class="bad">&#10007; Not connected.</span> <?= mahe_e($devicesRes['error']) ?><?= $devicesRes['status'] ? ' (HTTP ' . (int) $devicesRes['status'] . ')' : '' ?>
    <?php endif; ?>
  </p>
  <?php if ($hint !== ''): ?><div class="msg err" style="margin:12px 0 0;"><?= mahe_e($hint) ?></div><?php endif; ?>
</div>

<?php if ($devicesRes['ok']): ?>
<div class="card">
  <h3>2. Devices in Traccar</h3>
  <p style="font-size:12.5px;color:#667;margin-top:0;">Use the <strong>Device ID</strong> number below in <em>Traccar Device ID</em> on your vehicle.</p>
  <div class="table-scroll"><table>
    <thead><tr><th>Device ID</th><th>Name</th><th>Phone identifier</th><th>Status</th><th>Last position</th></tr></thead>
    <tbody>
    <?php foreach ($devices as $d): $pos = $positions[(string) $d['id']] ?? null; ?>
      <tr>
        <td><strong><?= (int) $d['id'] ?></strong></td>
        <td><?= mahe_e($d['name'] ?? '') ?></td>
        <td><?= mahe_e($d['uniqueId'] ?? '') ?></td>
        <td><?= mahe_e($d['status'] ?? 'unknown') ?></td>
        <td><?= $pos ? mahe_e(round((float) $pos['latitude'], 5) . ', ' . round((float) $pos['longitude'], 5)) . '<br><span style="color:#889;font-size:11px;">' . mahe_e((string) ($pos['fixTime'] ?? '')) . '</span>' : '<span class="bad">none yet</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$devices): ?><tr><td colspan="5" class="empty">No devices on this Traccar account yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="card">
  <h3>3. Your vehicles</h3>
  <div class="table-scroll"><table>
    <thead><tr><th>Vehicle</th><th>Traccar Device ID saved</th><th>Result</th></tr></thead>
    <tbody>
    <?php foreach ($vehicles as $v): $id = trim((string) ($v['traccar_device_id'] ?? '')); ?>
      <tr>
        <td><a class="link" href="vehicle-details.php?id=<?= (int) $v['id'] ?>"><?= mahe_e($v['identifier']) ?></a></td>
        <td><?= $id !== '' ? mahe_e($id) : '—' ?></td>
        <td>
          <?php if ($id === ''): ?><span class="bad">No Traccar Device ID set &mdash; open the vehicle and enter one.</span>
          <?php elseif (!isset($deviceById[$id])): ?><span class="bad">No device with this number in Traccar. Use a Device ID from the table above.</span>
          <?php elseif (!isset($positions[$id])): ?><span class="bad">Linked, but the device has not sent a location yet.</span>
          <?php else: ?><span class="ok">&#10003; Working &mdash; <?= mahe_e($deviceById[$id]['name'] ?? '') ?></span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$vehicles): ?><tr><td colspan="3" class="empty">No active vehicles.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>
<?php
mahe_admin_foot();
