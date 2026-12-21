<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Booking.php';

$user = mahe_require_admin();
$flash = '';
$flashType = 'ok';

$operatorId = (int) ($_GET['id'] ?? $_POST['user_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();

    try {
        if (($_POST['action'] ?? '') === 'update_profile') {
            User::updateProfile(
                $operatorId,
                mahe_post_string('name', 150),
                mahe_post_string('email', 190),
                mahe_post_string('phone', 40) ?: null
            );
            $flash = 'Operator profile updated.';
        } elseif (($_POST['action'] ?? '') === 'reset_password') {
            $newPassword = (string) ($_POST['new_password'] ?? '');
            User::resetPassword($operatorId, $newPassword);
            $flash = 'Password reset. Share the new password with the operator directly.';
        } elseif (($_POST['action'] ?? '') === 'toggle_active') {
            User::setActive($operatorId, (int) $_POST['active'] === 1);
            $flash = 'Operator status updated.';
        }
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    }
}

$operator = $operatorId > 0 ? User::findById($operatorId) : null;

if (!$operator || $operator['role'] !== User::ROLE_OPERATOR) {
    mahe_admin_head('Operator Not Found', 'operators', $user);
    echo '<div class="card"><div class="empty">That operator does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

$workload = User::workloadStats($operatorId);
$activeAssignments = Booking::listForOperator($operatorId);
$history = User::assignmentHistory($operatorId);

mahe_admin_head($operator['name'], 'operators', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($operator['name']) ?> <span class="badge <?= $operator['active'] ? 'active' : 'inactive' ?>" style="margin-left:8px;vertical-align:middle;"><?= $operator['active'] ? 'active' : 'inactive' ?></span></h1>
  <a href="operators.php" class="link">&larr; Back to Operators</a>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<?php
require_once __DIR__ . '/../classes/StaffChat.php';
$opTel = StaffChat::telNumber((string) ($operator['phone'] ?? ''));
$opWa = StaffChat::whatsappNumber((string) ($operator['phone'] ?? ''));
?>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 16px;">
  <?php if ($operator['active']): ?><a href="team-chat.php?with=<?= (int) $operator['id'] ?>" style="display:inline-flex;align-items:center;gap:6px;background:#1A2B48;color:#fff;border-radius:100px;padding:9px 16px;font-size:13.5px;font-weight:700;text-decoration:none;"><i class="bi bi-chat-dots-fill"></i> Message privately</a><?php endif; ?>
  <?php if ($opTel !== ''): ?>
    <a href="tel:<?= mahe_e($opTel) ?>" style="display:inline-flex;align-items:center;gap:6px;background:#fff;color:#1A2B48;border:1.5px solid #1A2B48;border-radius:100px;padding:8px 16px;font-size:13.5px;font-weight:700;text-decoration:none;"><i class="bi bi-telephone-fill"></i> Call <?= mahe_e($operator['phone']) ?></a>
    <a href="https://wa.me/<?= mahe_e($opWa) ?>" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px;background:#1f9d6b;color:#fff;border-radius:100px;padding:9px 16px;font-size:13.5px;font-weight:700;text-decoration:none;"><i class="bi bi-whatsapp"></i> WhatsApp</a>
  <?php else: ?>
    <span style="font-size:12.5px;color:#7a8499;align-self:center;">No phone saved &mdash; add one in the profile form below to enable Call and WhatsApp.</span>
  <?php endif; ?>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(2,1fr);max-width:400px;">
  <div class="stat"><div class="num"><?= (int) $workload['active'] ?></div><div class="label">Active Assignments</div></div>
  <div class="stat"><div class="num"><?= (int) $workload['completed'] ?></div><div class="label">Completed Bookings</div></div>
</div>

<div class="two-col">
  <div>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Active Assignments</h3>
      <?php if (!$activeAssignments): ?>
        <div class="empty">No active assignments right now.</div>
      <?php else: ?>
        <div class="table-scroll">
        <table>
          <thead><tr><th>Reference</th><th>Customer</th><th>Vehicle</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($activeAssignments as $b): ?>
            <tr>
              <td><?= mahe_e($b['reference']) ?></td>
              <td><?= mahe_e($b['customer_name']) ?></td>
              <td><?= mahe_e($b['vehicle_identifier'] ?: '—') ?></td>
              <td><span class="badge <?= mahe_e($b['status']) ?>"><?= mahe_e(str_replace('_', ' ', $b['status'])) ?></span></td>
              <td><a class="link" href="booking-details.php?id=<?= (int) $b['id'] ?>">View</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Assignment History</h3>
      <?php if (!$history): ?>
        <div class="empty">No assignments yet.</div>
      <?php else: ?>
        <div class="table-scroll">
        <table>
          <thead><tr><th>Booking</th><th>Vehicle</th><th>Assigned</th><th>Unassigned</th><th>Booking Status</th></tr></thead>
          <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><?= mahe_e($h['booking_reference']) ?></td>
              <td><?= mahe_e($h['vehicle_identifier']) ?></td>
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
      <h3 style="margin-top:0;font-size:15px;">Edit Profile</h3>
      <form method="post">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <input type="hidden" name="user_id" value="<?= (int) $operator['id'] ?>">
        <label style="display:block;font-size:11px;margin-bottom:2px;">Name</label>
        <input type="text" name="name" value="<?= mahe_e($operator['name']) ?>" style="width:100%;margin-bottom:8px;" required>
        <label style="display:block;font-size:11px;margin-bottom:2px;">Email</label>
        <input type="email" name="email" value="<?= mahe_e($operator['email']) ?>" style="width:100%;margin-bottom:8px;" required>
        <label style="display:block;font-size:11px;margin-bottom:2px;">Phone</label>
        <input type="text" name="phone" value="<?= mahe_e($operator['phone'] ?? '') ?>" style="width:100%;margin-bottom:8px;" placeholder="Optional">
        <button type="submit" style="width:100%;">Save Changes</button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Reset Password</h3>
      <p style="font-size:12px;color:#889;margin-top:-6px;">Sets a new password directly — no email/reset-link flow yet. Share the new password with the operator through a secure channel.</p>
      <form method="post" onsubmit="return confirm('Reset this operator\'s password? Their current password will stop working immediately.');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_id" value="<?= (int) $operator['id'] ?>">
        <input type="text" name="new_password" placeholder="New password (min. 10 characters)" style="width:100%;margin-bottom:8px;" required>
        <button type="submit" style="width:100%;">Reset Password</button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Account Status</h3>
      <p style="font-size:12px;color:#889;">A deactivated operator can't be assigned new bookings, but keeps their existing assignment history.</p>
      <form method="post" onsubmit="return confirm('<?= $operator['active'] ? 'Deactivate' : 'Reactivate' ?> this operator?');">
        <?= mahe_csrf_field() ?>
        <input type="hidden" name="action" value="toggle_active">
        <input type="hidden" name="user_id" value="<?= (int) $operator['id'] ?>">
        <input type="hidden" name="active" value="<?= $operator['active'] ? 0 : 1 ?>">
        <button type="submit" class="<?= $operator['active'] ? 'danger' : '' ?>" style="width:100%;"><?= $operator['active'] ? 'Deactivate' : 'Reactivate' ?></button>
      </form>
    </div>
  </div>
</div>
<?php
mahe_admin_foot();
