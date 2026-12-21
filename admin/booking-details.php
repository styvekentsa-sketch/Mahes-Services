<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../includes/attachments.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Vehicle.php';
require_once __DIR__ . '/../classes/NemtTrackingToken.php';
require_once __DIR__ . '/../classes/JobTimer.php';
require_once __DIR__ . '/../classes/BookingChat.php';
require_once __DIR__ . '/../includes/chat_widget.php';
require_once __DIR__ . '/../includes/invoice_doc.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';
$issuedLink = '';

$bookingId = (int) ($_GET['id'] ?? $_POST['booking_id'] ?? 0);
if ($bookingId <= 0) {
    header('Location: bookings.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'update_status') {
            $newStatus = mahe_key((string) ($_POST['status'] ?? ''));
            Booking::updateStatus($bookingId, $newStatus, (int) $user['id']);

            $current = Booking::find($bookingId);
            if ($current && $current['service_slug'] === 'nemt' && $newStatus === 'confirmed') {
                $config = require __DIR__ . '/../config/app.php';
                $customerEmail = $current['customer_email'] ?? '';
                $token = NemtTrackingToken::issue($bookingId, $customerEmail, $config['nemt_token_lifetime_hours']);

                if ($customerEmail !== '') {
                    $host = $_SERVER['HTTP_HOST'] ?? 'mahesservices.com';
                    $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
                    $link = "{$scheme}://{$host}/nemt-status.php?token={$token}";
                    mahe_notify_customer(
                        $customerEmail,
                        "MAHE'S SERVICES — Your trip status link ({$current['reference']})",
                        "Your non-emergency transport trip ({$current['reference']}) is confirmed.\n\n"
                        . "You can check its status here at any time before and during the trip:\n{$link}\n\n"
                        . "This link is for you only, and will stop working shortly after the trip is complete."
                    );
                }
            }
            if ($current && $current['service_slug'] === 'nemt' && $newStatus === 'completed') {
                NemtTrackingToken::revokeForBooking($bookingId);
            }

            $flash = 'Booking status updated.';
        } elseif (($_POST['action'] ?? '') === 'issue_nemt_link') {
            $target = Booking::find($bookingId);
            if (!$target || $target['service_slug'] !== 'nemt') {
                throw new InvalidArgumentException('Tracking links are only for NEMT bookings.');
            }
            $config = require __DIR__ . '/../config/app.php';
            $token = NemtTrackingToken::issue($bookingId, 'issued by admin', $config['nemt_token_lifetime_hours']);
            $issuedLink = BookingChat::baseUrl() . '/nemt-status.php?token=' . $token;
            $flash = 'New tracking link created. Copy it now — it is shown only this once.';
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

$booking = Booking::find($bookingId);
if (!$booking) {
    mahe_admin_head('Booking Not Found', 'bookings', $user);
    echo '<div class="card"><div class="empty">That booking does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

$statusHistory = Booking::getStatusHistory($bookingId);
$assignmentHistory = Booking::getAssignmentHistory($bookingId);
$attachments = Booking::getAttachments($bookingId);
$operators = User::listActiveByRole(User::ROLE_OPERATOR);
$vehicles = Vehicle::listActive();
$nemtState = ($booking['service_slug'] === 'nemt') ? NemtTrackingToken::stateForBooking($bookingId) : null;
$bookingInvoices = Invoice::forBooking($bookingId);

mahe_admin_head('Booking ' . $booking['reference'], 'bookings', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($booking['reference']) ?> <span class="badge <?= mahe_e($booking['status']) ?>" style="margin-left:8px;vertical-align:middle;"><?= mahe_e(str_replace('_', ' ', $booking['status'])) ?></span></h1>
  <a href="bookings.php" class="link">&larr; Back to Bookings</a>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Customer</h3>
      <p style="margin:4px 0;"><strong><?= mahe_e($booking['customer_name']) ?></strong></p>
      <p style="margin:4px 0;color:#667;font-size:13px;"><?= mahe_e($booking['customer_email']) ?><?= $booking['customer_phone'] ? ' · ' . mahe_e($booking['customer_phone']) : '' ?></p>
      <p style="margin:8px 0 0;"><a class="link" href="customer-details.php?id=<?= (int) $booking['customer_id'] ?>">View customer history &rarr;</a></p>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Request Details</h3>
      <div class="table-scroll">
      <table>
        <tr><th style="width:160px;">Service</th><td><?= mahe_e($booking['service_slug']) ?><?= $booking['cleaning_type_slug'] ? ' — ' . mahe_e($booking['cleaning_type_slug']) : '' ?></td></tr>
        <tr><th>Preferred date</th><td><?= $booking['preferred_date'] ? mahe_e($booking['preferred_date']) : '—' ?></td></tr>
        <tr><th>Area</th><td><?= $booking['area'] ? mahe_e($booking['area']) : '—' ?></td></tr>
        <tr><th>Address</th><td><?= $booking['address'] ? mahe_e($booking['address']) : '—' ?></td></tr>
        <tr><th>Details</th><td style="white-space:pre-wrap;"><?= mahe_e($booking['details']) ?></td></tr>
        <tr><th>Submitted</th><td><?= mahe_e($booking['created_at']) ?></td></tr>
      </table>
      </div>
      <?php mahe_render_attachments($attachments, 'download.php'); ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Status Timeline</h3>
      <?php if (!$statusHistory): ?>
        <div class="empty">No status history recorded.</div>
      <?php else: ?>
        <div style="border-left:2px solid #eee;margin-left:6px;">
          <?php foreach ($statusHistory as $h): ?>
            <div style="padding:0 0 14px 18px;position:relative;">
              <span style="position:absolute;left:-7px;top:2px;width:12px;height:12px;border-radius:50%;background:var(--gold);border:2px solid #fff;"></span>
              <strong style="font-size:13px;"><?= mahe_e(str_replace('_', ' ', $h['new_status'])) ?></strong>
              <?php if ($h['old_status']): ?><span style="color:#889;font-size:12px;"> (from <?= mahe_e(str_replace('_', ' ', $h['old_status'])) ?>)</span><?php endif; ?>
              <div style="font-size:12px;color:#889;"><?= mahe_e($h['created_at']) ?><?= $h['changed_by_name'] ? ' · by ' . mahe_e($h['changed_by_name']) : ' · automatic' ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($assignmentHistory): ?>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Assignment History</h3>
      <div class="table-scroll">
      <table>
        <thead><tr><th>Operator</th><th>Vehicle</th><th>Assigned</th><th>Unassigned</th></tr></thead>
        <tbody>
        <?php foreach ($assignmentHistory as $a): ?>
          <tr>
            <td><?= mahe_e($a['operator_name']) ?></td>
            <td><?= mahe_e($a['vehicle_identifier']) ?></td>
            <td><?= mahe_e($a['assigned_at']) ?></td>
            <td><?= $a['unassigned_at'] ? mahe_e($a['unassigned_at']) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Change Status</h3>
      <form method="post" onsubmit="return confirm('Change this booking\'s status? The customer may be notified.');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
        <select name="status" style="width:100%;margin-bottom:8px;">
          <?php foreach (Booking::STATUSES as $s): ?>
            <option value="<?= mahe_e($s) ?>" <?= $booking['status'] === $s ? 'selected' : '' ?>><?= mahe_e(ucfirst(str_replace('_', ' ', $s))) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" style="width:100%;">Update Status</button>
      </form>
    </div>

    <div class="card" id="invoices">
      <h3 style="margin-top:0;font-size:15px;">Invoice &amp; receipt</h3>
      <?php foreach ($bookingInvoices as $bi): $bd = Invoice::displayStatus($bi); ?>
        <a href="invoice-details.php?id=<?= (int) $bi['id'] ?>" style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--line);font-size:13px;color:inherit;text-decoration:none;">
          <span><strong><?= mahe_e($bi['number'] ?: 'Draft') ?></strong> · <?= mahe_e(mahe_money($bi['total'])) ?></span>
          <span class="badge <?= Invoice::badgeClass($bd) ?>"><?= mahe_e(Invoice::statusLabel($bd)) ?></span>
        </a>
      <?php endforeach; ?>
      <?php if (!$bookingInvoices): ?><p style="font-size:13px;color:#889;margin:4px 0 10px;">No invoice yet for this booking.</p><?php endif; ?>
      <a class="btn" href="invoice-edit.php?booking_id=<?= (int) $booking['id'] ?>" style="margin-top:10px;"><?= mahe_icon('receipt') ?> <?= $bookingInvoices ? 'Create another invoice' : 'Create invoice' ?></a>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Current Assignment</h3>
      <p style="margin:4px 0;font-size:13px;"><strong>Operator:</strong> <?= mahe_e($booking['operator_name'] ?: 'Unassigned') ?></p>
      <p style="margin:4px 0 12px;font-size:13px;"><strong>Vehicle:</strong> <?= mahe_e($booking['vehicle_identifier'] ?: 'Unassigned') ?></p>
      <?php $needsVehicle = $booking['service_slug'] !== 'cleaning'; ?>
      <form method="post">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="assign">
        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
        <select name="operator_id" style="width:100%;margin-bottom:8px;">
          <option value="">Choose operator…</option>
          <?php foreach ($operators as $op): ?>
            <option value="<?= (int) $op['id'] ?>"><?= mahe_e($op['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($needsVehicle): ?>
        <select name="vehicle_id" style="width:100%;margin-bottom:8px;">
          <option value="">Choose vehicle…</option>
          <?php foreach ($vehicles as $v): ?>
            <option value="<?= (int) $v['id'] ?>"><?= mahe_e($v['identifier']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <button type="submit" style="width:100%;">Assign / Reassign</button>
      </form>
    </div>

    <?php if (in_array($booking['status'], ['assigned', 'in_progress', 'completed'], true) && !empty($booking['started_at'])): ?>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Job Timer &amp; Chat</h3>
      <?php if ($booking['status'] === 'in_progress'): ?>
        <p style="margin:4px 0 8px;"><?php mahe_job_timer($booking['seconds_left'] !== null ? (int) $booking['seconds_left'] : null); ?></p>
      <?php endif; ?>
      <p style="margin:4px 0;font-size:13px;"><strong>Started:</strong> <?= mahe_e($booking['started_at']) ?></p>
      <p style="margin:4px 0;font-size:13px;"><strong>Estimated:</strong> <?= $booking['eta_minutes'] ? mahe_e(JobTimer::formatMinutes((int) $booking['eta_minutes'])) : '—' ?></p>
      <?php if ($booking['status'] === 'in_progress'): ?>
        <p style="margin:12px 0 0;"><a class="link" href="live-jobs.php">Open on the Live Jobs board &rarr;</a></p>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (in_array($booking['service_slug'], ['medical_courier', 'nemt'], true)): ?>
    <div class="card" id="tracking">
      <h3 style="margin-top:0;font-size:15px;">Live Tracking</h3>
      <?php if ($booking['service_slug'] === 'medical_courier'):
          $trackUrl = BookingChat::baseUrl() . '/tracking-courier.php?ref=' . rawurlencode((string) $booking['reference']); ?>
        <p style="font-size:13px;color:#667;margin:4px 0 10px;">Clients track a delivery with its booking reference. The position shows while the job is assigned or in progress.</p>
        <a class="btn" target="_blank" rel="noopener" href="<?= mahe_e($trackUrl) ?>"><i class="bi bi-geo-alt-fill"></i> Open tracking page</a>
        <p style="margin:10px 0 0;font-size:11px;color:#889;word-break:break-all;"><?= mahe_e($trackUrl) ?></p>
      <?php else: ?>
        <?php if ($issuedLink !== ''): ?>
          <p style="font-size:13px;margin:4px 0 6px;"><strong>New tracking link</strong> (shown once):</p>
          <input type="text" readonly value="<?= mahe_e($issuedLink) ?>" onclick="this.select()" style="width:100%;box-sizing:border-box;font-size:12px;">
          <p style="margin:8px 0 12px;"><a class="link" target="_blank" rel="noopener" href="<?= mahe_e($issuedLink) ?>">Open it &rarr;</a></p>
        <?php endif; ?>
        <?php if ($nemtState): ?>
          <p style="margin:4px 0;font-size:13px;"><strong>Latest link:</strong> <span class="badge <?= $nemtState['state'] === 'active' ? 'active' : ($nemtState['state'] === 'expired' ? 'archived' : 'cancelled') ?>"><?= mahe_e($nemtState['state']) ?></span></p>
          <p style="margin:4px 0;font-size:13px;"><strong>Expires:</strong> <?= mahe_e($nemtState['expires_at']) ?></p>
          <p style="margin:4px 0;font-size:13px;"><strong>Times opened:</strong> <?= (int) $nemtState['used_count'] ?></p>
        <?php else: ?>
          <p style="font-size:13px;color:#889;margin:4px 0 8px;">No link yet. One is emailed to the client automatically when the booking is marked <strong>confirmed</strong>.</p>
        <?php endif; ?>
        <form method="post" style="margin-top:10px;">
          <?= mahe_csrf_field() ?>
          <input type="hidden" name="action" value="issue_nemt_link">
          <input type="hidden" name="booking_id" value="<?= (int) $bookingId ?>">
          <button type="submit"><i class="bi bi-link-45deg"></i> Create a new tracking link</button>
        </form>
        <p style="margin:8px 0 0;font-size:11px;color:#aab;">Old links stay valid until they expire. Position shows only while the trip is in progress.</p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php
mahe_admin_foot();
