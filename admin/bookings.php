<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/NemtTrackingToken.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    try {
        if (($_POST['action'] ?? '') === 'update_status') {
            $newStatus = mahe_key((string) ($_POST['status'] ?? ''));
            Booking::updateStatus($bookingId, $newStatus, (int) $user['id']);

            // Issue a NEMT tracking token the moment a NEMT booking is
            // confirmed — see spec §7. Revoke shortly after completion.
            $booking = Booking::listAll(null, 1000); // small dataset for now; fine for this scale
            $found = array_filter($booking, static fn($b) => (int) $b['id'] === $bookingId);
            $row = $found ? array_shift($found) : null;

            if ($row && $row['service_slug'] === 'nemt' && $newStatus === 'confirmed') {
                $config = require __DIR__ . '/../config/app.php';
                $customerEmail = $row['customer_email'] ?? '';
                $token = NemtTrackingToken::issue($bookingId, $customerEmail, $config['nemt_token_lifetime_hours']);

                if ($customerEmail !== '') {
                    $host = $_SERVER['HTTP_HOST'] ?? 'mahesservices.com';
                    $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
                    $link = "{$scheme}://{$host}/nemt-status.php?token={$token}";
                    mahe_notify_customer(
                        $customerEmail,
                        "MAHE'S SERVICES — Your trip status link ({$row['reference']})",
                        "Your non-emergency transport trip ({$row['reference']}) is confirmed.\n\n"
                        . "You can check its status here at any time before and during the trip:\n{$link}\n\n"
                        . "This link is for you only, and will stop working shortly after the trip is complete."
                    );
                }
                // NOTE: this sends over plain PHP mail() if MAHE_NOTIFY_EMAIL
                // infrastructure is configured; SMS delivery isn't wired up
                // yet — add an SMS provider call alongside this once one is
                // chosen, using the same $link.
            }
            if ($row && $row['service_slug'] === 'nemt' && $newStatus === 'completed') {
                NemtTrackingToken::revokeForBooking($bookingId);
            }

            $flash = 'Booking status updated.';
        } elseif (($_POST['action'] ?? '') === 'assign') {
            $operatorId = (int) ($_POST['operator_id'] ?? 0);
            $vehicleId = (int) ($_POST['vehicle_id'] ?? 0);

            $target = Booking::find($bookingId);
            if (!$target) {
                throw new InvalidArgumentException('Booking not found.');
            }
            // Cleaning jobs need no vehicle; courier and NEMT jobs do.
            $needsVehicle = $target['service_slug'] !== 'cleaning';

            if ($operatorId <= 0 || ($needsVehicle && $vehicleId <= 0)) {
                throw new InvalidArgumentException($needsVehicle ? 'Select both an operator and a vehicle.' : 'Select an operator.');
            }

            Booking::assignOperatorAndVehicle($bookingId, $operatorId, $vehicleId > 0 ? $vehicleId : null);
            Booking::updateStatus($bookingId, 'assigned', (int) $user['id']);
            $flash = $needsVehicle ? 'Operator and vehicle assigned.' : 'Operator assigned.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = mahe_key((string) ($_GET['status'] ?? ''));
$serviceFilter = mahe_key((string) ($_GET['service'] ?? ''));
$operatorFilter = (int) ($_GET['operator_id'] ?? 0);
$vehicleFilter = (int) ($_GET['vehicle_id'] ?? 0);
$dateFrom = (string) ($_GET['date_from'] ?? '');
$dateTo = (string) ($_GET['date_to'] ?? '');
$sort = mahe_key((string) ($_GET['sort'] ?? 'newest'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$result = Booking::search([
    'q' => $q,
    'status' => $statusFilter,
    'service' => $serviceFilter,
    'operator_id' => $operatorFilter,
    'vehicle_id' => $vehicleFilter,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'sort' => $sort,
], $page, $perPage);
$bookings = $result['rows'];
$totalBookings = $result['total'];
$totalPages = max(1, (int) ceil($totalBookings / $perPage));

// Full operator/vehicle lists (not just active) so a filter can still find
// bookings historically assigned to someone now inactive/retired.
$allOperators = User::listByRole(User::ROLE_OPERATOR);
$allVehicles = Vehicle::listAll();
$operators = User::listActiveByRole(User::ROLE_OPERATOR);
$vehicles = Vehicle::listActive();

// Preserve every current filter across pagination/sort links.
$qs = $_GET;
function mahe_qs(array $overrides, array $base): string
{
    return '?' . http_build_query(array_merge($base, $overrides));
}

mahe_admin_head('Bookings', 'bookings', $user);
?>
<div class="page-head"><h1>Bookings <span style="font-weight:400;color:#889;font-size:14px;">(<?= (int) $totalBookings ?>)</span></h1></div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:14px;">
  <form method="get" class="filters-grid">
    <div class="ff ff--wide"><label for="f-q">Search</label>
    <input id="f-q" type="text" name="q" value="<?= mahe_e($q) ?>" placeholder="Reference, name, phone, email…"></div>
    <div class="ff"><label for="f-status">Status</label>
    <select id="f-status" name="status">
      <option value="">All statuses</option>
      <?php foreach (Booking::STATUSES as $s): ?>
        <option value="<?= mahe_e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= mahe_e(ucfirst(str_replace('_', ' ', $s))) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="ff"><label for="f-service">Service</label>
    <select id="f-service" name="service">
      <option value="">All services</option>
      <?php foreach (['cleaning' => 'Cleaning', 'medical_courier' => 'Medical Courier', 'nemt' => 'NEMT'] as $slug => $label): ?>
        <option value="<?= mahe_e($slug) ?>" <?= $serviceFilter === $slug ? 'selected' : '' ?>><?= mahe_e($label) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="ff"><label for="f-operator">Operator</label>
    <select id="f-operator" name="operator_id">
      <option value="">All operators</option>
      <?php foreach ($allOperators as $op): ?>
        <option value="<?= (int) $op['id'] ?>" <?= $operatorFilter === (int) $op['id'] ? 'selected' : '' ?>><?= mahe_e($op['name']) ?><?= $op['active'] ? '' : ' (inactive)' ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="ff"><label for="f-vehicle">Vehicle</label>
    <select id="f-vehicle" name="vehicle_id">
      <option value="">All vehicles</option>
      <?php foreach ($allVehicles as $v): ?>
        <option value="<?= (int) $v['id'] ?>" <?= $vehicleFilter === (int) $v['id'] ? 'selected' : '' ?>><?= mahe_e($v['identifier']) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="ff"><label for="f-from">From</label><input id="f-from" type="date" name="date_from" value="<?= mahe_e($dateFrom) ?>"></div>
    <div class="ff"><label for="f-to">To</label><input id="f-to" type="date" name="date_to" value="<?= mahe_e($dateTo) ?>"></div>
    <div class="ff"><label for="f-sort">Sort by</label>
    <select id="f-sort" name="sort">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
      <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Status</option>
      <option value="scheduled" <?= $sort === 'scheduled' ? 'selected' : '' ?>>Scheduled date</option>
    </select></div>
    <div class="ff ff--actions"><button type="submit">Search</button>
    <?php if ($q !== '' || $statusFilter !== '' || $serviceFilter !== '' || $operatorFilter || $vehicleFilter || $dateFrom || $dateTo): ?>
      <a href="bookings.php" class="link">Clear filters</a>
    <?php endif; ?></div>
  </form>
</div>

<div class="card">
<?php if (!$bookings): ?>
  <div class="empty">No bookings match this filter.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Reference</th><th>Service</th><th>Customer</th><th>Status</th><th>Assigned</th><th>Scheduled</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
      <tr>
        <td><a class="link" href="booking-details.php?id=<?= (int) $b['id'] ?>"><?= mahe_e($b['reference']) ?></a></td>
        <td><?= mahe_e($b['service_slug']) ?><?= $b['cleaning_type_slug'] ? ' — ' . mahe_e($b['cleaning_type_slug']) : '' ?></td>
        <td><?= mahe_e($b['customer_name']) ?><br><span style="color:#889;font-size:11px;"><?= mahe_e($b['customer_email']) ?></span></td>
        <td><span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e(str_replace('_', ' ', $b['status'])) ?></span></td>
        <td><?= mahe_e($b['operator_name'] ?: '—') ?><?= $b['vehicle_identifier'] ? ' / ' . mahe_e($b['vehicle_identifier']) : '' ?></td>
        <td><?= $b['preferred_date'] ? mahe_e($b['preferred_date']) : '—' ?></td>
        <td>
          <a class="link" href="booking-details.php?id=<?= (int) $b['id'] ?>">View Details</a>
          <details style="margin-top:6px;">
            <summary style="cursor:pointer;color:var(--gold);font-size:12px;font-weight:600;">Quick actions</summary>
            <div style="margin-top:8px;display:flex;flex-direction:column;gap:8px;">
              <form method="post" style="display:flex;gap:6px;">
                <?= mahe_csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <select name="status">
                  <?php foreach (Booking::STATUSES as $s): ?>
                    <option value="<?= mahe_e($s) ?>" <?= $b['status'] === $s ? 'selected' : '' ?>><?= mahe_e(ucfirst(str_replace('_', ' ', $s))) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit">Update</button>
              </form>
              <?php $attachments = Booking::getAttachments((int) $b['id']); ?>
              <?php if ($attachments): ?>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                  <?php foreach ($attachments as $att): $ext = strtolower(pathinfo($att['original_name'], PATHINFO_EXTENSION)); ?>
                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                      <a href="download.php?type=booking_attachment&id=<?= (int) $att['id'] ?>" target="_blank" rel="noopener" title="<?= mahe_e($att['original_name']) ?>">
                        <img src="download.php?type=booking_attachment&id=<?= (int) $att['id'] ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                      </a>
                    <?php else: ?>
                      <a class="link" href="download.php?type=booking_attachment&id=<?= (int) $att['id'] ?>" style="font-size:11px;align-self:center;">&#8595; <?= mahe_e($att['original_name']) ?></a>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php $needsVehicle = $b['service_slug'] !== 'cleaning'; ?>
              <form method="post" style="display:flex;gap:6px;">
                <?= mahe_csrf_field() ?>
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <select name="operator_id">
                  <option value="">Operator…</option>
                  <?php foreach ($operators as $op): ?>
                    <option value="<?= (int) $op['id'] ?>"><?= mahe_e($op['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if ($needsVehicle): ?>
                <select name="vehicle_id">
                  <option value="">Vehicle…</option>
                  <?php foreach ($vehicles as $v): ?>
                    <option value="<?= (int) $v['id'] ?>"><?= mahe_e($v['identifier']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <button type="submit">Assign</button>
              </form>
            </div>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:6px;align-items:center;margin-top:16px;font-size:13px;">
      <?php
      $baseQs = $qs;
      unset($baseQs['page']);
      ?>
      <?php if ($page > 1): ?><a class="link" href="<?= mahe_e(mahe_qs(['page' => $page - 1], $baseQs)) ?>">&larr; Prev</a><?php endif; ?>
      <span style="color:#889;">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="link" href="<?= mahe_e(mahe_qs(['page' => $page + 1], $baseQs)) ?>">Next &rarr;</a><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
</div>
<?php
mahe_admin_foot();
