<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../classes/ContactMessage.php';

$user = mahe_require_admin();

$messageId = (int) ($_GET['id'] ?? $_POST['message_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    ContactMessage::updateStatus($messageId, mahe_key((string) $_POST['status']));
    header('Location: message-details.php?id=' . $messageId);
    exit;
}

$message = $messageId > 0 ? ContactMessage::find($messageId) : null;

if (!$message) {
    mahe_admin_head('Message Not Found', 'messages', $user);
    echo '<div class="card"><div class="empty">That message does not exist.</div></div>';
    mahe_admin_foot();
    exit;
}

// Auto-mark as read just by opening it — matches how every normal inbox behaves.
if ($message['status'] === 'unread') {
    ContactMessage::updateStatus($messageId, 'read');
    $message['status'] = 'read';
}

$waDigits = preg_replace('/\D+/', '', (string) ($message['phone'] ?? ''));

mahe_admin_head($message['name'], 'messages', $user);
?>
<div class="page-head">
  <h1><?= mahe_e($message['name']) ?> <span class="badge <?= mahe_e($message['status']) ?>" style="margin-left:8px;vertical-align:middle;"><?= mahe_e($message['status']) ?></span></h1>
  <a href="messages.php" class="link">&larr; Back to Messages</a>
</div>

<div class="two-col">
  <div>
    <div class="card">
      <h3 style="margin-top:0;">Message</h3>
      <p style="margin:4px 0 14px;font-size:12px;color:#889;">
        <?= mahe_e(ucfirst($message['request_type'])) ?> inquiry · received <?= mahe_e($message['created_at']) ?>
      </p>
      <p style="white-space:pre-wrap;font-size:13.5px;line-height:1.7;"><?= mahe_e($message['message']) ?></p>
    </div>
  </div>

  <div>
    <div class="card">
      <h3 style="margin-top:0;">Contact</h3>
      <p style="margin:4px 0;font-size:13px;"><strong>Email:</strong> <?= mahe_e($message['email']) ?></p>
      <p style="margin:4px 0 14px;font-size:13px;"><strong>Phone:</strong> <?= $message['phone'] ? mahe_e($message['phone']) : '—' ?></p>

      <div style="display:flex;flex-direction:column;gap:8px;">
        <a class="btn" href="mailto:<?= mahe_e($message['email']) ?>?subject=<?= rawurlencode("Re: your message to MAHE'S SERVICES") ?>"><i class="bi bi-envelope"></i> Reply by Email</a>
        <?php if ($message['phone']): ?>
          <a class="btn" href="tel:<?= mahe_e($message['phone']) ?>" style="background:var(--navy-light);"><i class="bi bi-telephone"></i> Call</a>
          <a class="btn" href="https://wa.me/<?= mahe_e($waDigits) ?>" target="_blank" rel="noopener" style="background:#25D366;"><i class="bi bi-whatsapp"></i> WhatsApp</a>
        <?php endif; ?>
      </div>
      <?php if ($message['phone'] && strlen($waDigits) < 10): ?>
        <p style="font-size:11px;color:#aab;margin-top:8px;">Phone number looks incomplete for WhatsApp — it may need a country code to work.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Status</h3>
      <div style="display:flex;flex-direction:column;gap:8px;">
        <?php foreach (['unread', 'read', 'archived'] as $s): if ($s === $message['status']) continue; ?>
          <form method="post">
            <?= mahe_csrf_field() ?>
            <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
            <input type="hidden" name="status" value="<?= mahe_e($s) ?>">
            <button type="submit" style="width:100%;">Mark <?= mahe_e($s) ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php
mahe_admin_foot();
