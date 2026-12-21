<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/ContactMessage.php';

$user = mahe_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    ContactMessage::updateStatus((int) $_POST['message_id'], mahe_key((string) $_POST['status']));
    header('Location: messages.php');
    exit;
}

$messages = ContactMessage::listAll();

mahe_admin_head('Messages', 'messages', $user);
?>
<div class="page-head"><h1>Contact Messages</h1></div>
<div class="card">
<?php if (!$messages): ?>
  <div class="empty">No messages yet.</div>
<?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>From</th><th>Type</th><th>Message</th><th>Status</th><th>Received</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($messages as $m): $waDigits = preg_replace('/\D+/', '', (string) $m['phone']); ?>
      <tr>
        <td><a class="link" href="message-details.php?id=<?= (int) $m['id'] ?>"><?= mahe_e($m['name']) ?></a><br><span style="color:#889;font-size:11px;"><?= mahe_e($m['email']) ?></span></td>
        <td><?= mahe_e($m['request_type']) ?></td>
        <td style="max-width:320px;"><?= mahe_e(mb_strimwidth($m['message'], 0, 140, '…')) ?></td>
        <td><span class="badge <?= mahe_e($m['status']) ?>"><?= mahe_e($m['status']) ?></span></td>
        <td><?= mahe_e($m['created_at']) ?></td>
        <td style="white-space:nowrap;">
          <a class="link" href="message-details.php?id=<?= (int) $m['id'] ?>" title="View full message"><i class="bi bi-eye"></i></a>
          <a class="link" href="mailto:<?= mahe_e($m['email']) ?>" title="Reply by email" style="margin-left:8px;"><i class="bi bi-envelope"></i></a>
          <?php if ($m['phone']): ?>
            <a class="link" href="tel:<?= mahe_e($m['phone']) ?>" title="Call" style="margin-left:8px;"><i class="bi bi-telephone"></i></a>
            <a class="link" href="https://wa.me/<?= mahe_e($waDigits) ?>" target="_blank" rel="noopener" title="WhatsApp" style="margin-left:8px;"><i class="bi bi-whatsapp"></i></a>
          <?php endif; ?>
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
