<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Vehicle.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

$vehicleId = (int) ($_GET['id'] ?? $_POST['vehicle_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'update') {
            Vehicle::update(
                $vehicleId,
                mahe_post_string('identifier', 20),
                mahe_post_string('license_plate', 20) ?: null,
                mahe_post_string('vehicle_type', 60) ?: null,
                mahe_post_string('traccar_device_id', 60) ?: null
            );
            $flash = 'Vehicle details updated.';
        } elseif (($_POST['action'] ?? '') === 'update_status') {
            $newStatus = mahe_key((string) ($_POST['status'] ?? ''));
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

$vehicle = $vehicleId > 0 ? Vehicle::findById($vehicleId) : null;

if (!$vehicle) {
    mahe_admin_head('Vehicle Not Found', 'vehicles', $user);
    echo '<div class="card"><div class="empty">That vehicle does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

$currentAssignment = Vehicle::currentAssignment($vehicleId);
$history = Vehicle::assignmentHistory($vehicleId);

mahe_admin_head($vehicle['identifier'], 'vehicles', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($vehicle['identifier']) ?> <span class="badge <?= mahe_e($vehicle['status']) ?>" style="margin-left:8px;vertical-align:middle;"><?= mahe_e($vehicle['status']) ?></span></h1>
  <a href="vehicles.php" class="link">&larr; Back to Vehicles</a>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Current Assignment</h3>
      <?php if (!$currentAssignment): ?>
        <div class="empty">Not currently assigned to a booking.</div>
      <?php else: ?>
        <p style="margin:4px 0;font-size:13px;"><strong>Booking:</strong> <a class="link" href="booking-details.php?id=<?= (int) $currentAssignment['id'] ?>"><?= mahe_e($currentAssignment['reference']) ?></a></p>
        <p style="margin:4px 0;font-size:13px;"><strong>Customer:</strong> <?= mahe_e($currentAssignment['customer_name']) ?></p>
        <p style="margin:4px 0;font-size:13px;"><strong>Operator:</strong> <?= mahe_e($currentAssignment['operator_name'] ?: '—') ?></p>
        <p style="margin:4px 0;font-size:13px;"><strong>Status:</strong> <span class="badge <?= mahe_e($currentAssignment['status']) ?>"><?= mahe_e(str_replace('_', ' ', $currentAssignment['status'])) ?></span></p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Assignment History</h3>
      <?php if (!$history): ?>
        <div class="empty">No assignments yet.</div>
      <?php else: ?>
        <div class="table-scroll">
        <table>
          <thead><tr><th>Booking</th><th>Operator</th><th>Assigned</th><th>Unassigned</th><th>Booking Status</th></tr></thead>
          <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><?= mahe_e($h['booking_reference']) ?></td>
              <td><?= mahe_e($h['operator_name']) ?></td>
              <td><?= mahe_e($h['assigned_at']) ?></td>
              <td><?= $h['unassigned_at'] ? mahe_e($h['unassigned_at']) : '—' ?></td>
              <td><span class="badge <?= mahe_e($h['booking_status']) ?>"><?= mahe_e(str_replace('_', ' ', $h['booking_status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Edit Vehicle</h3>
      <form method="post">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['id'] ?>">
        <label style="display:block;font-size:11px;margin-bottom:2px;">Identifier</label>
        <input type="text" name="identifier" value="<?= mahe_e($vehicle['identifier']) ?>" style="width:100%;margin-bottom:8px;" required>
        <label style="display:block;font-size:11px;margin-bottom:2px;">License Plate</label>
        <input type="text" name="license_plate" value="<?= mahe_e($vehicle['license_plate'] ?? '') ?>" style="width:100%;margin-bottom:8px;">
        <label style="display:block;font-size:11px;margin-bottom:2px;">Type</label>
        <input type="text" name="vehicle_type" value="<?= mahe_e($vehicle['vehicle_type'] ?? '') ?>" style="width:100%;margin-bottom:8px;">
        <label style="display:block;font-size:11px;margin-bottom:2px;">Traccar Device ID</label>
        <input type="text" name="traccar_device_id" value="<?= mahe_e($vehicle['traccar_device_id'] ?? '') ?>" style="width:100%;margin-bottom:8px;">
        <button type="submit" style="width:100%;">Save Changes</button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Status</h3>
      <p style="font-size:12px;color:#889;">A vehicle in Maintenance or Inactive won't appear as an assignment option for new bookings.</p>
      <form method="post" onsubmit="return confirm('Change this vehicle\'s status?');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['id'] ?>">
        <select name="status" style="width:100%;margin-bottom:8px;">
          <?php foreach (['active', 'maintenance', 'inactive'] as $s): ?>
            <option value="<?= mahe_e($s) ?>" <?= $vehicle['status'] === $s ? 'selected' : '' ?>><?= mahe_e(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" style="width:100%;">Update Status</button>
      </form>
    </div>
  </div>
</div>
<?php
mahe_admin_foot();
