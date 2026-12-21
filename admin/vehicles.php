<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Vehicle.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'create') {
            $identifier = mahe_post_string('identifier', 20);
            if ($identifier === '') {
                throw new InvalidArgumentException('Vehicle identifier is required (e.g. MAHE-001).');
            }
            Vehicle::create(
                $identifier,
                mahe_post_string('license_plate', 20) ?: null,
                mahe_post_string('vehicle_type', 60) ?: null,
                mahe_post_string('traccar_device_id', 60) ?: null
            );
            $flash = 'Vehicle added.';
        } elseif (($_POST['action'] ?? '') === 'update_status') {
            $vehicleId = (int) $_POST['vehicle_id'];
            $newStatus = mahe_key((string) $_POST['status']);
            $current = Vehicle::currentAssignment($vehicleId);
            if ($current && $newStatus !== 'active') {
                throw new InvalidArgumentException(
                    "Can't change status — this vehicle is currently assigned to booking {$current['reference']}. Reassign or complete that booking first."
                );
            }
            Vehicle::updateStatus($vehicleId, $newStatus);
            $flash = 'Vehicle status updated.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$vehicles = Vehicle::listAll();

mahe_admin_head('Vehicles', 'vehicles', $user);
?>
<div class="page-head"><h1>Vehicles</h1></div>
<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="card">
  <h3 style="margin-top:0;font-size:15px;">Add Vehicle</h3>
  <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
    <?= mahe_csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div><label style="display:block;font-size:11px;">Identifier</label><input type="text" name="identifier" placeholder="MAHE-001" required></div>
    <div><label style="display:block;font-size:11px;">License Plate</label><input type="text" name="license_plate"></div>
    <div><label style="display:block;font-size:11px;">Type</label><input type="text" name="vehicle_type" placeholder="Sedan, Van..."></div>
    <div><label style="display:block;font-size:11px;">Traccar Device ID</label><input type="text" name="traccar_device_id"></div>
    <button type="submit">Add</button>
  </form>
</div>

<div class="card">
<?php if (!$vehicles): ?>
  <div class="empty">No vehicles yet.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Identifier</th><th>Plate</th><th>Type</th><th>Status</th><th>Traccar Device</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($vehicles as $v): ?>
      <tr>
        <td><a class="link" href="vehicle-details.php?id=<?= (int) $v['id'] ?>"><?= mahe_e($v['identifier']) ?></a></td>
        <td><?= mahe_e($v['license_plate'] ?: '—') ?></td>
        <td><?= mahe_e($v['vehicle_type'] ?: '—') ?></td>
        <td><span class="badge <?= mahe_e($v['status']) ?>"><?= mahe_e($v['status']) ?></span></td>
        <td><?= mahe_e($v['traccar_device_id'] ?: 'Not linked') ?></td>
        <td>
          <a class="link" href="vehicle-details.php?id=<?= (int) $v['id'] ?>">Manage</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
