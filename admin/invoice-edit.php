<?php

declare(strict_types=1);

/**
 * Create or change an invoice.
 *   invoice-edit.php                    new invoice (any client)
 *   invoice-edit.php?booking_id=12      new invoice filled from a booking
 *   invoice-edit.php?customer_id=5      new invoice for a known client
 *   invoice-edit.php?id=7               change a draft or an unpaid invoice
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_chrome.php';
require_once __DIR__ . '/../includes/invoice_doc.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/Customer.php';

$user = mahe_require_admin();
Invoice::ensureSchema();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$bookingId = (int) ($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$inv = $id > 0 ? Invoice::find($id) : null;
if ($id > 0 && !$inv) {
    header('Location: invoices.php');
    exit;
}
if ($inv && !in_array($inv['status'], ['draft', 'open'], true)) {
    header('Location: invoice-details.php?id=' . $id);
    exit;
}
$booking = (!$inv && $bookingId > 0) ? Booking::find($bookingId) : null;
if (!$booking) {
    $bookingId = 0;
}

$error = '';
$form = null;
$lines = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    mahe_require_csrf();
    $form = $_POST;
    try {
        [$data, $items] = Invoice::validate($_POST);
        if ($inv) {
            Invoice::update($id, $data, $items, (int) $user['id']);
            $newId = $id;
        } else {
            $newId = Invoice::create($data, $items, $bookingId ?: null, (int) $user['id']);
        }
        $msg = $inv ? 'saved' : 'created';
        if (($_POST['action'] ?? '') === 'issue') {
            Invoice::issue($newId, (int) $user['id']);
            $msg = 'issued';
        }
        header('Location: invoice-details.php?id=' . $newId . '&done=' . $msg);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[MAHE invoice save] ' . $e->getMessage());
        $error = 'The invoice could not be saved. Please try again.';
    }
    foreach ((array) ($_POST['item_desc'] ?? []) as $i => $d) {
        $lines[] = ['description' => (string) $d, 'quantity' => (string) ($_POST['item_qty'][$i] ?? ''), 'unit_price' => (string) ($_POST['item_price'][$i] ?? '')];
    }
}

// Values shown in the form
$dueDays = max(0, min(120, (int) mahe_env('INVOICE_DUE_DAYS', '14')));
if ($form === null) {
    if ($inv) {
        $form = $inv;
        foreach (Invoice::items($id) as $it) {
            $lines[] = ['description' => $it['description'], 'quantity' => mahe_qty($it['quantity']), 'unit_price' => number_format((float) $it['unit_price'], 2, '.', '')];
        }
    } else {
        $form = ['bill_name' => '', 'bill_email' => '', 'bill_phone' => '', 'bill_address' => '', 'lang' => 'en',
            'issue_date' => date('Y-m-d'), 'due_date' => $dueDays > 0 ? date('Y-m-d', strtotime("+{$dueDays} days")) : '', 'notes' => ''];
        if ($booking) {
            $form['bill_name'] = $booking['customer_name'];
            $form['bill_email'] = $booking['customer_email'];
            $form['bill_phone'] = (string) $booking['customer_phone'];
            $form['bill_address'] = trim(implode(', ', array_filter([$booking['address'], $booking['area']])));
            $service = ['cleaning' => 'Professional cleaning', 'medical_courier' => 'Medical courier delivery', 'nemt' => 'Non-emergency patient transport'][$booking['service_slug']] ?? 'Service';
            if ($booking['cleaning_type_slug']) {
                $service .= ' — ' . ucfirst(str_replace(['_', '-'], ' ', (string) $booking['cleaning_type_slug']));
            }
            if ($booking['preferred_date']) {
                $service .= ' (' . date('M j, Y', strtotime((string) $booking['preferred_date'])) . ')';
            }
            $lines[] = ['description' => $service, 'quantity' => '1', 'unit_price' => ''];
        } elseif (($cid = (int) ($_GET['customer_id'] ?? 0)) > 0 && ($c = Customer::find($cid))) {
            $form['bill_name'] = $c['name'];
            $form['bill_email'] = $c['email'];
            $form['bill_phone'] = (string) $c['phone'];
        }
    }
}
if (!$lines) {
    $lines[] = ['description' => '', 'quantity' => '1', 'unit_price' => ''];
}
$taxRate = $inv ? (float) $inv['tax_rate'] : max(0.0, (float) mahe_env('INVOICE_TAX_RATE', '0'));
$taxLabel = $inv ? (string) $inv['tax_label'] : mahe_env('INVOICE_TAX_LABEL', 'GST');

// Known clients, to fill the form in one click (new invoice without a booking)
$clients = [];
if (!$inv && !$booking) {
    $rows = Database::pdo()->query('SELECT name, email, phone FROM customers ORDER BY created_at DESC LIMIT 400')->fetchAll();
    foreach ($rows as $r) {
        $clients[] = ['label' => $r['name'] . ' <' . $r['email'] . '>', 'name' => $r['name'], 'email' => $r['email'], 'phone' => (string) $r['phone']];
    }
}

$title = $inv ? 'Edit ' . ($inv['number'] ?: 'draft invoice') : 'New invoice';
mahe_admin_head($title, 'invoices', $user);
$v = static fn (string $k): string => mahe_e((string) ($form[$k] ?? ''));
?>
<div class="page-head">
  <h1><?= $inv && $inv['number'] ? '<span>' . mahe_e($inv['number']) . '</span>' : '' ?></h1>
  <a href="<?= $inv ? 'invoice-details.php?id=' . (int) $id : ($booking ? 'booking-details.php?id=' . (int) $bookingId : 'invoices.php') ?>" class="link">&larr; Back</a>
</div>

<?php if ($error): ?><div class="msg err"><?= mahe_e($error) ?></div><?php endif; ?>
<?php if ($inv && $inv['status'] === 'open'): ?><div class="msg">This invoice was already issued<?= $inv['last_sent_at'] ? ' and sent to the client' : '' ?>. After saving, send it again so the client has the new version.</div><?php endif; ?>

<form method="post" class="form" id="invoice-form" novalidate>
  <?= mahe_csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="booking_id" value="<?= (int) $bookingId ?>">

  <div class="card">
    <h3 style="margin-top:0;font-size:15px;">Client</h3>
    <?php if ($booking): ?>
      <p class="field__hint" style="margin:-4px 0 14px;">From booking <a class="link" href="booking-details.php?id=<?= (int) $bookingId ?>"><?= mahe_e($booking['reference']) ?></a>. You can change the details below; the booking is not changed.</p>
    <?php elseif ($inv && $inv['booking_reference']): ?>
      <p class="field__hint" style="margin:-4px 0 14px;">Linked to booking <?= mahe_e($inv['booking_reference']) ?>.</p>
    <?php endif; ?>
    <?php if ($clients): ?>
      <div class="field" style="margin-bottom:14px;">
        <label for="client-pick">Existing client <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
        <input id="client-pick" type="text" list="client-list" placeholder="Type a name or an email to fill the details…" autocomplete="off">
        <datalist id="client-list"><?php foreach ($clients as $c): ?><option value="<?= mahe_e($c['label']) ?>"><?php endforeach; ?></datalist>
      </div>
    <?php endif; ?>
    <div class="form-grid">
      <div class="field"><label for="i-name">Name or company *</label><input id="i-name" type="text" name="bill_name" value="<?= $v('bill_name') ?>" maxlength="150" required></div>
      <div class="field"><label for="i-email">Email</label><input id="i-email" type="email" name="bill_email" value="<?= $v('bill_email') ?>" maxlength="190"><span class="field__hint">Needed to send by email.</span></div>
      <div class="field"><label for="i-phone">Phone / WhatsApp</label><input id="i-phone" type="tel" name="bill_phone" value="<?= $v('bill_phone') ?>" maxlength="40"><span class="field__hint">Needed to send by WhatsApp.</span></div>
      <div class="field field--wide"><label for="i-address">Address</label><input id="i-address" type="text" name="bill_address" value="<?= $v('bill_address') ?>" maxlength="255"></div>
      <div class="field"><label for="i-lang">Document language</label>
        <select id="i-lang" name="lang"><option value="en" <?= ($form['lang'] ?? 'en') !== 'fr' ? 'selected' : '' ?>>English</option><option value="fr" <?= ($form['lang'] ?? '') === 'fr' ? 'selected' : '' ?>>Français</option></select></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;font-size:15px;">Dates</h3>
    <div class="form-grid">
      <div class="field"><label for="i-issue">Invoice date *</label><input id="i-issue" type="date" name="issue_date" value="<?= $v('issue_date') ?>" required></div>
      <div class="field"><label for="i-due">Due date</label><input id="i-due" type="date" name="due_date" value="<?= $v('due_date') ?>"><span class="field__hint">Empty = payable upon receipt.</span></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;font-size:15px;">Lines</h3>
    <div class="sheet-wrap">
      <table class="sheet no-stack">
        <thead><tr><th class="sheet__n">#</th><th>Description</th><th style="width:96px;">Qty</th><th style="width:140px;">Unit price ($)</th><th class="sheet__col--amount" style="text-align:right;">Amount</th><th class="sheet__del"></th></tr></thead>
        <tbody data-lines>
        <?php foreach ($lines as $i => $ln): ?>
          <tr data-line>
            <td class="sheet__n"><?= $i + 1 ?></td>
            <td><input type="text" name="item_desc[]" value="<?= mahe_e($ln['description']) ?>" maxlength="255" placeholder="e.g. Post-construction cleaning, 3 bedrooms" aria-label="Description"></td>
            <td><input type="text" inputmode="decimal" name="item_qty[]" value="<?= mahe_e($ln['quantity']) ?>" aria-label="Quantity" style="text-align:right;"></td>
            <td><input type="text" inputmode="decimal" name="item_price[]" value="<?= mahe_e($ln['unit_price']) ?>" placeholder="0.00" aria-label="Unit price" style="text-align:right;"></td>
            <td class="sheet__amount"><input type="text" value="" readonly tabindex="-1" aria-label="Amount" data-amount></td>
            <td class="sheet__del"><button type="button" class="icon-btn icon-btn--danger" data-del title="Remove this line" aria-label="Remove this line"><?= mahe_icon('trash') ?></button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="sheet-actions">
      <button type="button" class="btn btn--ghost btn--sm" data-add><?= mahe_icon('plus') ?> Add a line</button>
      <span class="field__hint">Hours, visits, trips, kilometres… one line per item.</span>
    </div>

    <div class="cinv-bottom">
      <div class="field">
        <label for="i-notes">Notes for the client <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
        <textarea id="i-notes" name="notes" rows="4" maxlength="2000" placeholder="e.g. Thank you for your trust. Recurring cleaning every Friday."><?= $v('notes') ?></textarea>
      </div>
      <div class="cinv-totals">
        <dl>
          <div><dt>Subtotal</dt><dd data-subtotal>$0.00</dd></div>
          <?php if ($taxRate > 0): ?><div><dt><?= mahe_e($taxLabel . ' (' . mahe_qty($taxRate) . ' %)') ?></dt><dd data-tax>$0.00</dd></div><?php endif; ?>
          <div class="cinv-totals__grand"><dt>Total</dt><dd data-total>$0.00</dd></div>
        </dl>
        <?php if ($taxRate <= 0): ?><p class="field__hint" style="margin:8px 0 0;">No tax is added (Settings → Invoices).</p><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:flex-end;">
    <?php if (!$inv || $inv['status'] === 'draft'): ?>
      <span class="field__hint" style="margin-right:auto;">A draft has no number yet. <strong>Save and issue</strong> gives it its number so you can send it.</span>
      <button type="submit" name="action" value="save" class="btn btn--ghost"><?= mahe_icon('save') ?> Save draft</button>
      <button type="submit" name="action" value="issue" class="btn btn--primary"><?= mahe_icon('check') ?> Save and issue</button>
    <?php else: ?>
      <button type="submit" name="action" value="save" class="btn btn--primary"><?= mahe_icon('save') ?> Save changes</button>
    <?php endif; ?>
  </div>
</form>

<script>
(function () {
  var taxRate = <?= json_encode($taxRate) ?>;
  var body = document.querySelector('[data-lines]');
  var money = function (n) { return '$' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
  var num = function (s) { s = String(s || '').replace(/[$\s]/g, '').replace(',', '.'); var n = parseFloat(s); return isFinite(n) ? n : 0; };
  function recalc() {
    var sub = 0;
    body.querySelectorAll('[data-line]').forEach(function (tr, i) {
      tr.querySelector('.sheet__n').textContent = i + 1;
      var q = num(tr.querySelector('[name="item_qty[]"]').value), p = num(tr.querySelector('[name="item_price[]"]').value);
      var a = Math.round(q * p * 100) / 100;
      sub += a;
      tr.querySelector('[data-amount]').value = (q || p) ? money(a) : '';
    });
    sub = Math.round(sub * 100) / 100;
    var tax = Math.round(sub * taxRate) / 100;
    document.querySelector('[data-subtotal]').textContent = money(sub);
    var t = document.querySelector('[data-tax]'); if (t) t.textContent = money(tax);
    document.querySelector('[data-total]').textContent = money(sub + tax);
  }
  function addLine() {
    var first = body.querySelector('[data-line]');
    var tr = first.cloneNode(true);
    tr.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'item_qty[]' ? '1' : ''; });
    body.appendChild(tr);
    tr.querySelector('[name="item_desc[]"]').focus();
    recalc();
  }
  document.querySelector('[data-add]').addEventListener('click', addLine);
  body.addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]');
    if (!b) return;
    var rows = body.querySelectorAll('[data-line]');
    var tr = b.closest('[data-line]');
    if (rows.length > 1) tr.remove(); else tr.querySelectorAll('input').forEach(function (i) { i.value = i.name === 'item_qty[]' ? '1' : ''; });
    recalc();
  });
  body.addEventListener('input', recalc);
  // Enter in the last line adds a new line instead of submitting the form
  body.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
    e.preventDefault();
    var tr = e.target.closest('[data-line]');
    if (tr === body.lastElementChild) addLine(); else tr.nextElementSibling.querySelector('input').focus();
  });
  recalc();

  // Fill the client from the list of known clients
  var clients = <?= json_encode($clients, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var pick = document.getElementById('client-pick');
  if (pick) pick.addEventListener('change', function () {
    var c = clients.find(function (x) { return x.label === pick.value; });
    if (!c) return;
    document.getElementById('i-name').value = c.name;
    document.getElementById('i-email').value = c.email;
    document.getElementById('i-phone').value = c.phone;
  });
})();
</script>
<?php
mahe_admin_foot();
