<?php

declare(strict_types=1);

/**
 * One invoice: preview, send (email with PDF, WhatsApp, link), record the payment (gives the receipt),
 * void / delete, history.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../includes/invoice_doc.php';

$user = mahe_require_admin();
$uid = (int) $user['id'];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$inv = $id > 0 ? Invoice::find($id) : null;
if (!$inv) {
    mahe_admin_head('Invoice not found', 'invoices', $user);
    echo '<div class="card"><div class="empty">That invoice does not exist. <a class="link" href="invoices.php">Back to Invoices</a></div></div>';
    mahe_admin_foot();
    exit;
}

$flash = [
    'created' => 'Draft saved. Check it, then issue and send it.',
    'saved' => 'Changes saved.',
    'issued' => 'Invoice issued. You can now send it to the client.',
][$_GET['done'] ?? ''] ?? '';
$flashType = 'ok';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $doc = ($_POST['doc'] ?? '') === 'receipt' ? 'receipt' : 'invoice';
    try {
        switch ($action) {
            case 'issue':
                Invoice::issue($id, $uid);
                $flash = 'Invoice issued. You can now send it to the client.';
                break;

            case 'email':
                $to = trim((string) ($_POST['to'] ?? ''));
                if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidArgumentException('Enter a valid email address.');
                }
                if ($doc === 'receipt' && $inv['status'] !== 'paid') {
                    throw new InvalidArgumentException('The receipt exists once the invoice is paid.');
                }
                if ($inv['status'] === 'void') {
                    throw new InvalidArgumentException('A void invoice cannot be sent.');
                }
                $inv = Invoice::issue($id, $uid);
                [$subject, $body] = mahe_invoice_email($inv, $doc);
                $pdf = mahe_invoice_pdf($inv, Invoice::items($id), $doc);
                if (!mahe_mail_with_pdf($to, $subject, $body, $pdf, mahe_invoice_filename($inv, $doc))) {
                    Invoice::log($id, 'email_failed', $to, $uid);
                    throw new RuntimeException('The email could not be sent by the server. Try again, or send the link by WhatsApp.');
                }
                Invoice::markSent($id, $doc === 'receipt' ? 'receipt_email' : 'email', $to, $uid);
                $flash = ($doc === 'receipt' ? 'Receipt' : 'Invoice') . ' sent by email to ' . $to . ', with the PDF attached.';
                break;

            case 'whatsapp':
                if ($inv['status'] === 'void') {
                    throw new InvalidArgumentException('A void invoice cannot be sent.');
                }
                if ($doc === 'receipt' && $inv['status'] !== 'paid') {
                    throw new InvalidArgumentException('The receipt exists once the invoice is paid.');
                }
                $inv = Invoice::issue($id, $uid);
                Invoice::markSent($id, $doc === 'receipt' ? 'receipt_whatsapp' : 'whatsapp', (string) ($inv['bill_phone'] ?: 'contact chosen in WhatsApp'), $uid);
                header('Location: ' . mahe_whatsapp_url($inv['bill_phone'], mahe_invoice_chat_text($inv, $doc)), true, 303);
                exit;

            case 'paid':
                $inv = Invoice::markPaid($id, (string) ($_POST['method'] ?? ''), (string) ($_POST['paid_at'] ?? ''), (string) ($_POST['reference'] ?? ''), $uid);
                $flash = 'Payment recorded. Receipt ' . $inv['receipt_number'] . ' is ready.';
                if (!empty($_POST['send_receipt']) && $inv['bill_email']) {
                    [$subject, $body] = mahe_invoice_email($inv, 'receipt');
                    $pdf = mahe_invoice_pdf($inv, Invoice::items($id), 'receipt');
                    if (mahe_mail_with_pdf((string) $inv['bill_email'], $subject, $body, $pdf, mahe_invoice_filename($inv, 'receipt'))) {
                        Invoice::markSent($id, 'receipt_email', (string) $inv['bill_email'], $uid);
                        $flash .= ' It was emailed to ' . $inv['bill_email'] . '.';
                    } else {
                        Invoice::log($id, 'email_failed', (string) $inv['bill_email'], $uid);
                        $flash .= ' The email could not be sent: send it again below.';
                        $flashType = 'err';
                    }
                }
                break;

            case 'undo_paid':
                Invoice::undoPayment($id, $uid);
                $flash = 'Payment removed. The invoice is unpaid again.';
                break;

            case 'void':
                Invoice::void($id, $uid);
                $flash = 'Invoice voided. Its number is kept in the records.';
                break;

            case 'delete':
                Invoice::deleteDraft($id);
                header('Location: invoices.php?deleted=1');
                exit;
        }
    } catch (InvalidArgumentException | RuntimeException $e) {
        $flash = $e->getMessage();
        $flashType = 'err';
    } catch (Throwable $e) {
        error_log('[MAHE invoice action] ' . $e->getMessage());
        $flash = 'Something went wrong. Please try again.';
        $flashType = 'err';
    }
    $inv = Invoice::find($id);
}

$items = Invoice::items($id);
$events = Invoice::events($id);
$display = Invoice::displayStatus($inv);
$isPaid = $inv['status'] === 'paid';
$canSend = $inv['status'] !== 'void';
$clientUrl = $inv['status'] !== 'draft' ? mahe_invoice_url($inv) : '';
$waNumber = mahe_wa_number($inv['bill_phone']);
$eventLabels = [
    'created' => 'Created', 'edited' => 'Edited', 'issued' => 'Issued', 'sent_email' => 'Invoice emailed', 'sent_whatsapp' => 'Invoice sent on WhatsApp',
    'sent_receipt_email' => 'Receipt emailed', 'sent_receipt_whatsapp' => 'Receipt sent on WhatsApp', 'paid' => 'Payment recorded',
    'payment_undone' => 'Payment removed', 'voided' => 'Voided', 'email_failed' => 'Email failed',
];

mahe_admin_head($inv['number'] ? 'Invoice ' . $inv['number'] : 'Draft invoice', 'invoices', $user);
?>
<link href="<?= mahe_e(mahe_asset('assets/css/invoice.css')) ?>" rel="stylesheet">
<style>
  .inv-actions { display: flex; flex-direction: column; gap: 8px; }
  .inv-actions .btn, .inv-actions form, .inv-actions form .btn { width: 100%; justify-content: center; }
  .inv-row { display: flex; gap: 8px; }
  .inv-row input { flex: 1; min-width: 0; }
  .inv-sum { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin: 4px 0 14px; }
  .inv-sum strong { font-size: 1.5rem; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; }
  .inv-hist { list-style: none; margin: 0; padding: 0; }
  .inv-hist li { padding: 8px 0; border-bottom: 1px solid var(--line); font-size: 13px; }
  .inv-hist li:last-child { border-bottom: 0; }
  .inv-hist small { display: block; color: var(--text-muted); font-size: 12px; overflow-wrap: anywhere; }
  .inv-preview .idoc { border-radius: 14px; }
  .inv-tabs { display: flex; gap: 6px; margin-bottom: 12px; }
  .inv-tabs .inv-tab { cursor: pointer; color: var(--text); padding: 6px 14px; border-radius: 999px; border: 1px solid var(--line); background: var(--surface); font-size: 13px; font-weight: 600; }
  .inv-tabs .inv-tab[aria-pressed="true"] { background: var(--anthracite, #14213A); color: #fff; border-color: transparent; }
</style>

<div class="page-head">
  <h1><span class="badge <?= Invoice::badgeClass($display) ?>"><?= mahe_e(Invoice::statusLabel($display)) ?></span></h1>
  <a href="invoices.php" class="link">&larr; Back to Invoices</a>
</div>

<?php if ($flash): ?><div class="msg <?= $flashType ?>"><?= mahe_e($flash) ?></div><?php endif; ?>

<div class="two-col">
  <div class="inv-preview">
    <?php if ($isPaid): ?>
      <div class="inv-tabs" role="group" aria-label="Document">
        <button type="button" class="inv-tab" aria-pressed="true" data-show="invoice">Invoice</button>
        <button type="button" class="inv-tab" aria-pressed="false" data-show="receipt">Receipt</button>
      </div>
    <?php endif; ?>
    <div data-doc="invoice"><?= mahe_invoice_html($inv, $items, 'invoice') ?></div>
    <?php if ($isPaid): ?><div data-doc="receipt" hidden><?= mahe_invoice_html($inv, $items, 'receipt') ?></div><?php endif; ?>
  </div>

  <div>
    <div class="card">
      <div class="inv-sum"><span style="color:var(--text-muted);font-size:13px;"><?= $isPaid ? 'Paid' : 'Amount due' ?></span><strong><?= mahe_e(mahe_money($inv['total'])) ?></strong></div>
      <div class="inv-actions">
        <?php if ($inv['status'] === 'draft'): ?>
          <form method="post"><?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="issue">
            <button type="submit" class="btn btn--primary"><?= mahe_icon('check') ?> Issue the invoice</button></form>
        <?php endif; ?>
        <?php if (in_array($inv['status'], ['draft', 'open'], true)): ?>
          <a class="btn btn--ghost" href="invoice-edit.php?id=<?= $id ?>"><?= mahe_icon('edit') ?> Edit</a>
        <?php endif; ?>
        <a class="btn btn--ghost" href="invoice-pdf.php?id=<?= $id ?>" target="_blank" rel="noopener"><?= mahe_icon('download') ?> Invoice PDF</a>
        <?php if ($isPaid): ?>
          <a class="btn btn--ghost" href="invoice-pdf.php?id=<?= $id ?>&amp;doc=receipt" target="_blank" rel="noopener"><?= mahe_icon('download') ?> Receipt PDF</a>
        <?php endif; ?>
      </div>
      <?php if ($inv['status'] === 'draft'): ?>
        <p class="field__hint" style="margin:10px 0 0;">A draft has no number and the client cannot see it yet. Sending it issues it automatically.</p>
      <?php endif; ?>
    </div>

    <?php if ($canSend): ?>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Send <?= $isPaid ? 'to the client' : 'the invoice' ?></h3>
      <?php $docs = $isPaid ? ['receipt' => 'receipt', 'invoice' => 'invoice'] : ['invoice' => 'invoice']; ?>
      <?php foreach ($docs as $d => $dl): ?>
        <?php if ($isPaid): ?><p style="margin:<?= $d === 'invoice' ? '16px' : '0' ?> 0 6px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);">The <?= $dl ?></p><?php endif; ?>
        <form method="post" style="margin-bottom:8px;">
          <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="email"><input type="hidden" name="doc" value="<?= $d ?>">
          <label class="visually-hidden" for="to-<?= $d ?>">Email address</label>
          <div class="inv-row">
            <input id="to-<?= $d ?>" type="email" name="to" value="<?= mahe_e((string) $inv['bill_email']) ?>" placeholder="client@email.com" required>
            <button type="submit" class="btn btn--primary" title="Send by email with the PDF attached"><?= mahe_icon('mail') ?> Email</button>
          </div>
        </form>
        <form method="post" target="_blank" style="margin-bottom:8px;">
          <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="whatsapp"><input type="hidden" name="doc" value="<?= $d ?>">
          <button type="submit" class="btn btn--whatsapp" style="width:100%;justify-content:center;"><?= mahe_icon('whatsapp') ?> Send on WhatsApp</button>
        </form>
      <?php endforeach; ?>
      <p class="field__hint" style="margin:4px 0 0;">
        <?= $waNumber ? 'WhatsApp opens with the message ready for +' . mahe_e($waNumber) . '. Press Send.' : 'No phone number: WhatsApp opens and you choose the contact.' ?>
        The client receives a private link to view and download the PDF.
      </p>
      <?php if ($clientUrl !== ''): ?>
        <div class="inv-row" style="margin-top:12px;">
          <input type="text" readonly value="<?= mahe_e($clientUrl) ?>" id="client-link" onclick="this.select()" aria-label="Client link" style="font-size:12px;">
          <button type="button" class="btn btn--ghost btn--sm" data-copy="client-link"><?= mahe_icon('share') ?> Copy</button>
        </div>
        <p class="field__hint" style="margin:6px 0 0;">For SMS or any other app. <a class="link" href="<?= mahe_e($clientUrl) ?>" target="_blank" rel="noopener">Open the client page &rarr;</a></p>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($inv['status'] === 'open' || $inv['status'] === 'draft'): ?>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Record the payment</h3>
      <form method="post" class="form" style="gap:10px;">
        <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="paid">
        <div class="field"><label for="p-method">Paid by</label>
          <select id="p-method" name="method" required>
            <?php foreach (Invoice::METHODS as $k => $label): ?><option value="<?= $k ?>"><?= mahe_e($label) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label for="p-date">Payment date</label><input id="p-date" type="date" name="paid_at" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
        <div class="field"><label for="p-ref">Reference <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label><input id="p-ref" type="text" name="reference" maxlength="100" placeholder="Interac reference, cheque number…"></div>
        <?php if ($inv['bill_email']): ?>
          <label class="check" style="font-size:13px;display:flex;gap:8px;align-items:center;"><input type="checkbox" name="send_receipt" value="1" checked> Email the receipt to <?= mahe_e((string) $inv['bill_email']) ?></label>
        <?php endif; ?>
        <button type="submit" class="btn btn--primary" onclick="return confirm('Record the payment of <?= mahe_e(mahe_money($inv['total'])) ?>?');"><?= mahe_icon('check') ?> Mark as paid</button>
      </form>
    </div>
    <?php elseif ($isPaid): ?>
    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Payment</h3>
      <p style="margin:4px 0;font-size:13px;"><strong>Receipt:</strong> <?= mahe_e((string) $inv['receipt_number']) ?></p>
      <p style="margin:4px 0;font-size:13px;"><strong>Paid by:</strong> <?= mahe_e(Invoice::METHODS[$inv['payment_method']] ?? '—') ?></p>
      <p style="margin:4px 0;font-size:13px;"><strong>Date:</strong> <?= mahe_e(date('M j, Y', strtotime((string) $inv['paid_at']))) ?></p>
      <?php if ($inv['payment_reference']): ?><p style="margin:4px 0;font-size:13px;"><strong>Reference:</strong> <?= mahe_e((string) $inv['payment_reference']) ?></p><?php endif; ?>
      <form method="post" style="margin-top:12px;" onsubmit="return confirm('Remove this payment? The invoice becomes unpaid again.');">
        <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="undo_paid">
        <button type="submit" class="btn btn--danger btn--sm">Payment entered by mistake</button>
      </form>
    </div>
    <?php endif; ?>

    <div class="card">
      <h3 style="margin-top:0;font-size:15px;">Details</h3>
      <?php if ($inv['booking_id']): ?><p style="margin:4px 0;font-size:13px;"><strong>Booking:</strong> <a class="link" href="booking-details.php?id=<?= (int) $inv['booking_id'] ?>"><?= mahe_e((string) $inv['booking_reference']) ?></a></p><?php endif; ?>
      <?php if ($inv['customer_id']): ?><p style="margin:4px 0;font-size:13px;"><strong>Client:</strong> <a class="link" href="customer-details.php?id=<?= (int) $inv['customer_id'] ?>">Client history &rarr;</a></p><?php endif; ?>
      <p style="margin:4px 0;font-size:13px;"><strong>Language:</strong> <?= $inv['lang'] === 'fr' ? 'Français' : 'English' ?></p>
      <h3 style="margin:16px 0 4px;font-size:13px;">History</h3>
      <ul class="inv-hist">
        <?php foreach ($events as $ev): ?>
          <li><?= mahe_e($eventLabels[$ev['event']] ?? $ev['event']) ?><?= $ev['detail'] ? ' · ' . mahe_e($ev['detail']) : '' ?>
            <small><?= mahe_e(date('M j, Y g:i a', strtotime((string) $ev['created_at']))) ?><?= $ev['user_name'] ? ' · ' . mahe_e($ev['user_name']) : '' ?></small></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($inv['status'] === 'open'): ?>
        <form method="post" style="margin-top:12px;" onsubmit="return confirm('Void this invoice? It stays in the records with its number, marked VOID.');">
          <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="void">
          <button type="submit" class="btn btn--danger btn--sm"><?= mahe_icon('x') ?> Void the invoice</button>
        </form>
      <?php elseif ($inv['status'] === 'draft'): ?>
        <form method="post" style="margin-top:12px;" onsubmit="return confirm('Delete this draft?');">
          <?= mahe_csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn--danger btn--sm"><?= mahe_icon('trash') ?> Delete the draft</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function () {
  document.querySelectorAll('[data-show]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('[data-show]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      document.querySelectorAll('[data-doc]').forEach(function (d) { d.hidden = d.getAttribute('data-doc') !== b.getAttribute('data-show'); });
    });
  });
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.getElementById(b.getAttribute('data-copy'));
      input.select();
      (navigator.clipboard ? navigator.clipboard.writeText(input.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
      b.lastChild.textContent = ' Copied';
      setTimeout(function () { b.lastChild.textContent = ' Copy'; }, 1800);
    });
  });
})();
</script>
<?php
mahe_admin_foot();
