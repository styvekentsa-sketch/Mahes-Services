<?php

declare(strict_types=1);

/**
 * Invoice and receipt documents: business details, wording (English / French), money and dates,
 * the HTML version (client page and admin preview), the PDF, the email with the PDF attached
 * and the WhatsApp message.
 *
 * $doc is 'invoice' or 'receipt' (a receipt exists only once the invoice is paid).
 */
require_once __DIR__ . '/../classes/Invoice.php';
require_once __DIR__ . '/../classes/MahePdf.php';
require_once __DIR__ . '/../classes/BookingChat.php';

/** Business details printed on the documents (Settings → Invoices & receipts). */
function mahe_invoice_business(string $lang = 'en'): array
{
    $fr = $lang === 'fr';
    return [
        'name' => "MAHE'S SERVICES",
        'tagline' => $fr ? 'Nettoyage professionnel · Coursier médical · Transport de patients' : 'Professional cleaning · Medical courier · Patient transport',
        'address' => mahe_env('INVOICE_BUSINESS_ADDRESS', $fr ? 'Grand Vancouver, Colombie-Britannique, Canada' : 'Metro Vancouver, British Columbia, Canada'),
        'phone' => mahe_env('INVOICE_PHONE', '+1 (506) 269-8433'),
        'email' => mahe_env('INVOICE_EMAIL', 'mahesservices@gmail.com'),
        'web' => 'www.mahesservices.com',
        'registration' => $fr ? 'Enregistrée en C.-B. : FM1071979' : 'BC registration FM1071979',
        'interac' => mahe_env('INVOICE_INTERAC_EMAIL', mahe_env('INVOICE_EMAIL', 'mahesservices@gmail.com')),
        'cheque_to' => mahe_env('INVOICE_CHEQUE_PAYABLE', "MAHE'S SERVICES"),
    ];
}

function mahe_inv_t(string $lang, string $key): string
{
    static $t = [
        'en' => [
            'invoice' => 'INVOICE', 'receipt' => 'RECEIPT', 'bill_to' => 'BILL TO', 'received_from' => 'RECEIVED FROM',
            'number' => 'Invoice number', 'receipt_number' => 'Receipt number', 'date' => 'Invoice date', 'due' => 'Due date',
            'booking' => 'Booking reference', 'paid_on' => 'Payment date', 'method' => 'Payment method', 'pay_ref' => 'Payment reference',
            'for_invoice' => 'For invoice',
            'description' => 'Description', 'qty' => 'Qty', 'unit' => 'Unit price', 'amount' => 'Amount',
            'subtotal' => 'Subtotal', 'total' => 'Total', 'amount_due' => 'Amount due', 'amount_paid' => 'Amount paid', 'balance' => 'Balance due',
            'how_to_pay' => 'How to pay', 'notes' => 'Notes',
            'pay_interac' => 'Interac e-Transfer to %s (please write %s in the message)',
            'pay_cash' => 'Cash', 'pay_cheque' => 'Cheque payable to %s',
            'thanks_invoice' => 'Thank you for choosing MAHE\'S SERVICES.',
            'thanks_receipt' => 'Thank you for your payment. Please keep this receipt for your records.',
            'paid' => 'PAID', 'void' => 'VOID', 'tax_number' => 'Tax number', 'page' => 'Page %d of %d',
            'download' => 'Download PDF', 'print' => 'Print', 'view_invoice' => 'View the invoice', 'view_receipt' => 'View the receipt',
            'on_receipt' => 'Upon receipt',
            'm_interac' => 'Interac e-Transfer', 'm_cash' => 'Cash', 'm_cheque' => 'Cheque',
        ],
        'fr' => [
            'invoice' => 'FACTURE', 'receipt' => 'REÇU', 'bill_to' => 'FACTURÉ À', 'received_from' => 'REÇU DE',
            'number' => 'Numéro de facture', 'receipt_number' => 'Numéro de reçu', 'date' => 'Date de facture', 'due' => 'Date d\'échéance',
            'booking' => 'Référence de réservation', 'paid_on' => 'Date du paiement', 'method' => 'Mode de paiement', 'pay_ref' => 'Référence du paiement',
            'for_invoice' => 'Pour la facture',
            'description' => 'Description', 'qty' => 'Qté', 'unit' => 'Prix unitaire', 'amount' => 'Montant',
            'subtotal' => 'Sous-total', 'total' => 'Total', 'amount_due' => 'Montant dû', 'amount_paid' => 'Montant payé', 'balance' => 'Solde dû',
            'how_to_pay' => 'Comment payer', 'notes' => 'Remarques',
            'pay_interac' => 'Virement Interac à %s (indiquez %s dans le message)',
            'pay_cash' => 'Comptant', 'pay_cheque' => 'Chèque à l\'ordre de %s',
            'thanks_invoice' => 'Merci d\'avoir choisi MAHE\'S SERVICES.',
            'thanks_receipt' => 'Merci pour votre paiement. Conservez ce reçu pour vos dossiers.',
            'paid' => 'PAYÉ', 'void' => 'ANNULÉE', 'tax_number' => 'Numéro de taxe', 'page' => 'Page %d sur %d',
            'download' => 'Télécharger le PDF', 'print' => 'Imprimer', 'view_invoice' => 'Voir la facture', 'view_receipt' => 'Voir le reçu',
            'on_receipt' => 'Sur réception',
            'm_interac' => 'Virement Interac', 'm_cash' => 'Comptant', 'm_cheque' => 'Chèque',
        ],
    ];
    return $t[$lang][$key] ?? $t['en'][$key] ?? $key;
}

function mahe_money($amount, string $lang = 'en'): string
{
    $a = (float) $amount;
    return $lang === 'fr'
        ? number_format($a, 2, ',', ' ') . ' $'
        : '$' . number_format($a, 2, '.', ',');
}

function mahe_qty($q): string
{
    $q = (float) $q;
    return rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
}

function mahe_inv_date(?string $date, string $lang = 'en'): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if ($lang === 'fr') {
        $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return (int) date('j', $ts) . ' ' . $m[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }
    return date('F j, Y', $ts);
}

function mahe_inv_method(?string $method, string $lang): string
{
    return $method ? mahe_inv_t($lang, 'm_' . $method) : '';
}

/** Client link: the invoice, or the receipt. */
function mahe_invoice_url(array $inv, string $doc = 'invoice', bool $pdf = false): string
{
    $url = BookingChat::baseUrl() . '/invoice.php?t=' . $inv['public_token'];
    if ($doc === 'receipt') {
        $url .= '&doc=receipt';
    }
    return $pdf ? $url . '&pdf=1' : $url;
}

function mahe_invoice_filename(array $inv, string $doc): string
{
    $num = $doc === 'receipt' ? ($inv['receipt_number'] ?: 'receipt') : ($inv['number'] ?: 'draft-' . $inv['id']);
    $prefix = $doc === 'receipt'
        ? ($inv['lang'] === 'fr' ? 'Recu' : 'Receipt')
        : ($inv['lang'] === 'fr' ? 'Facture' : 'Invoice');
    return $prefix . '-' . preg_replace('/[^A-Za-z0-9-]+/', '-', (string) $num) . '.pdf';
}

/** Rows of the information block (label, value) for a document. */
function mahe_invoice_meta(array $inv, string $doc): array
{
    $l = $inv['lang'];
    $rows = [];
    if ($doc === 'receipt') {
        $rows[] = [mahe_inv_t($l, 'receipt_number'), (string) $inv['receipt_number']];
        $rows[] = [mahe_inv_t($l, 'paid_on'), mahe_inv_date($inv['paid_at'], $l)];
        $rows[] = [mahe_inv_t($l, 'method'), mahe_inv_method($inv['payment_method'], $l)];
        if (!empty($inv['payment_reference'])) {
            $rows[] = [mahe_inv_t($l, 'pay_ref'), (string) $inv['payment_reference']];
        }
    } else {
        $rows[] = [mahe_inv_t($l, 'number'), $inv['number'] ?: 'DRAFT'];
        $rows[] = [mahe_inv_t($l, 'date'), mahe_inv_date($inv['issue_date'], $l)];
        $rows[] = [mahe_inv_t($l, 'due'), $inv['due_date'] ? mahe_inv_date($inv['due_date'], $l) : mahe_inv_t($l, 'on_receipt')];
    }
    if (!empty($inv['booking_reference'])) {
        $rows[] = [mahe_inv_t($l, 'booking'), (string) $inv['booking_reference']];
    }
    return $rows;
}

/** Payment instructions shown on an unpaid invoice. */
function mahe_invoice_pay_lines(array $inv): array
{
    $l = $inv['lang'];
    $b = mahe_invoice_business($l);
    return [
        sprintf(mahe_inv_t($l, 'pay_interac'), $b['interac'], $inv['number'] ?: ''),
        mahe_inv_t($l, 'pay_cash'),
        sprintf(mahe_inv_t($l, 'pay_cheque'), $b['cheque_to']),
    ];
}

/* ==========================================================================
   HTML (client page and admin preview). Styles: .idoc in assets/css/invoice.css
   ========================================================================== */

/** Phone number as people write it: (604) 555-0100, +1 (604) 555-0100 or +237 677 794 269. */
function mahe_phone_display(string $raw): string
{
    $raw = trim($raw);
    $d = preg_replace('/\D+/', '', $raw);
    if ($d === '' || strlen($d) < 7) {
        return $raw;
    }
    if (strlen($d) === 10) {
        return sprintf('(%s) %s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6));
    }
    if (strlen($d) === 11 && $d[0] === '1') {
        return sprintf('+1 (%s) %s-%s', substr($d, 1, 3), substr($d, 4, 3), substr($d, 7));
    }
    if (str_starts_with($raw, '+') || strlen($d) > 11) {
        $cc = strlen($d) === 12 ? substr($d, 0, 3) : substr($d, 0, strlen($d) - 9);
        return '+' . $cc . ' ' . trim(chunk_split(substr($d, strlen($cc)), 3, ' '));
    }
    return $raw;
}

/** Quantity and unit price only matter when a line is not a single unit. */
function mahe_items_need_qty(array $items): bool
{
    foreach ($items as $it) {
        if (abs((float) $it['quantity'] - 1) > 0.0001) {
            return true;
        }
    }
    return false;
}

function mahe_invoice_html(array $inv, array $items, string $doc): string
{
    $l = $inv['lang'];
    $b = mahe_invoice_business($l);
    $e = 'mahe_e';
    $status = Invoice::displayStatus($inv);
    $stamp = '';
    if ($inv['status'] === 'void') {
        $stamp = '<span class="idoc__stamp idoc__stamp--void">' . $e(mahe_inv_t($l, 'void')) . '</span>';
    } elseif ($inv['status'] === 'paid') {
        $stamp = '<span class="idoc__stamp idoc__stamp--paid">' . $e(mahe_inv_t($l, 'paid')) . '</span>';
    }

    ob_start(); ?>
<article class="idoc" lang="<?= $e($l) ?>">
  <header class="idoc__head">
    <div class="idoc__brand">
      <img src="<?= $e(BookingChat::baseUrl()) ?>/assets/img/invoice-logo.jpg" alt="" width="56" height="50">
      <div><strong><?= $e($b['name']) ?></strong><span><?= $e($b['tagline']) ?></span></div>
    </div>
    <div class="idoc__title">
      <h1><?= $e(mahe_inv_t($l, $doc)) ?></h1>
      <?= $stamp ?>
    </div>
  </header>

  <section class="idoc__parties">
    <div>
      <h2><?= $e(mahe_inv_t($l, $doc === 'receipt' ? 'received_from' : 'bill_to')) ?></h2>
      <p class="idoc__client"><?= $e($inv['bill_name']) ?></p>
      <?php foreach (array_filter([$inv['bill_address'], $inv['bill_email'], mahe_phone_display((string) $inv['bill_phone'])]) as $line): ?>
        <p><?= $e($line) ?></p>
      <?php endforeach; ?>
    </div>
    <dl class="idoc__meta">
      <?php foreach (mahe_invoice_meta($inv, $doc) as [$k, $v]): ?>
        <div><dt><?= $e($k) ?></dt><dd><?= $e($v) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </section>

  <?php $showQty = mahe_items_need_qty($items); ?>
  <div class="idoc__table-wrap">
  <table class="idoc__table no-stack">
    <thead><tr><th><?= $e(mahe_inv_t($l, 'description')) ?></th><?php if ($showQty): ?><th class="num idoc__q"><?= $e(mahe_inv_t($l, 'qty')) ?></th><th class="num idoc__q"><?= $e(mahe_inv_t($l, 'unit')) ?></th><?php endif; ?><th class="num"><?= $e(mahe_inv_t($l, 'amount')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr><td><?= $e($it['description']) ?><?php if ($showQty): ?><span class="idoc__sub"><?= $e(mahe_qty($it['quantity']) . ' × ' . mahe_money($it['unit_price'], $l)) ?></span></td><td class="num idoc__q"><?= $e(mahe_qty($it['quantity'])) ?></td><td class="num idoc__q"><?= $e(mahe_money($it['unit_price'], $l)) ?><?php endif; ?></td><td class="num"><?= $e(mahe_money($it['amount'], $l)) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>

  <div class="idoc__bottom">
    <div class="idoc__notes">
      <?php if ($doc === 'invoice' && in_array($inv['status'], ['draft', 'open'], true)): ?>
        <div class="idoc__pay">
          <h2><?= $e(mahe_inv_t($l, 'how_to_pay')) ?></h2>
          <ul><?php foreach (mahe_invoice_pay_lines($inv) as $p): ?><li><?= $e($p) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <?php if (!empty($inv['notes']) && $doc === 'invoice'): ?>
        <h2><?= $e(mahe_inv_t($l, 'notes')) ?></h2>
        <p class="idoc__pre"><?= $e($inv['notes']) ?></p>
      <?php endif; ?>
      <p class="idoc__thanks"><?= $e(mahe_inv_t($l, $doc === 'receipt' ? 'thanks_receipt' : 'thanks_invoice')) ?></p>
    </div>
    <dl class="idoc__totals">
      <?php if ((float) $inv['tax_rate'] > 0): ?>
        <div><dt><?= $e(mahe_inv_t($l, 'subtotal')) ?></dt><dd><?= $e(mahe_money($inv['subtotal'], $l)) ?></dd></div>
        <div><dt><?= $e($inv['tax_label'] . ' (' . mahe_qty($inv['tax_rate']) . ' %)') ?></dt><dd><?= $e(mahe_money($inv['tax_amount'], $l)) ?></dd></div>
      <?php endif; ?>
      <?php if ($doc === 'receipt'): ?>
        <div class="idoc__grand"><dt><?= $e(mahe_inv_t($l, 'amount_paid')) ?></dt><dd><?= $e(mahe_money($inv['total'], $l)) ?></dd></div>
      <?php else: ?>
        <div class="idoc__grand"><dt><?= $e(mahe_inv_t($l, $status === 'paid' ? 'total' : 'amount_due')) ?></dt><dd><?= $e(mahe_money($inv['total'], $l)) ?></dd></div>
      <?php endif; ?>
    </dl>
  </div>

  <footer class="idoc__foot">
    <?= $e($b['name'] . ' · ' . $b['address']) ?><br>
    <?= $e($b['phone'] . ' · ' . $b['email'] . ' · ' . $b['web'] . ' · ' . $b['registration']) ?>
    <?php if (!empty($inv['tax_number'])): ?><br><?= $e(mahe_inv_t($l, 'tax_number') . ' : ' . $inv['tax_number']) ?><?php endif; ?>
  </footer>
</article>
<?php
    return (string) ob_get_clean();
}

/* ==========================================================================
   PDF (Letter size, as used in Canada)
   ========================================================================== */

function mahe_invoice_pdf(array $inv, array $items, string $doc): string
{
    $l = $inv['lang'];
    $b = mahe_invoice_business($l);
    $W = 215.9;
    $H = 279.4;
    $M = 18.0;
    $R = $W - $M;
    $ink = [20, 33, 58];
    $gold = [168, 132, 58];
    $muted = [94, 104, 120];
    $line = [226, 222, 212];
    $paper = [248, 246, 241];

    $pdf = new MahePdf($W, $H);
    $logo = MahePdf::jpegFile(__DIR__ . '/../assets/img/invoice-logo.jpg');

    // Header
    $drawHead = static function () use ($pdf, $logo, $b, $l, $doc, $inv, $W, $M, $R, $ink, $muted, $gold, $line): void {
        $pdf->rectColor(0, 0, $W * 0.72, 3, $ink);
        $pdf->rectColor($W * 0.72, 0, $W * 0.28, 3, $gold);
        if ($logo) {
            $pdf->image($logo, $M, 15, 17, 15.2);
        }
        $pdf->textColor($M + 21, 21.5, $b['name'], 13, 'bold', 'left', $ink);
        $pdf->textColor($M + 21, 27, $b['tagline'], 8, 'regular', 'left', $muted);
        $pdf->textColor($R, 26, mahe_inv_t($l, $doc), 20, 'bold', 'right', $ink);
        $pdf->lineColor($M, 37, $R, 37, 0.3, $line);
    };
    $drawHead();

    // Status stamp
    if ($inv['status'] === 'paid' || $inv['status'] === 'void') {
        $txt = mahe_inv_t($l, $inv['status'] === 'paid' ? 'paid' : 'void');
        $col = $inv['status'] === 'paid' ? [15, 118, 84] : [180, 35, 24];
        $w = $pdf->width($txt, 10, true) + 8;
        $pdf->rectColor($R - $w, 41, $w, 7.5, null, $col, 0.5);
        $pdf->textColor($R - $w / 2, 46.3, $txt, 10, 'bold', 'center', $col);
    }

    // Parties
    $y = 47;
    $pdf->textColor($M, $y, mahe_inv_t($l, $doc === 'receipt' ? 'received_from' : 'bill_to'), 7.5, 'bold', 'left', $gold);
    $y += 6;
    foreach ($pdf->wrap((string) $inv['bill_name'], 11, true, 88, 2) as $t) {
        $pdf->textColor($M, $y, $t, 11, 'bold', 'left', $ink);
        $y += 5.2;
    }
    foreach (array_filter([$inv['bill_address'], $inv['bill_email'], mahe_phone_display((string) $inv['bill_phone'])]) as $info) {
        foreach ($pdf->wrap((string) $info, 9, false, 88, 2) as $t) {
            $pdf->textColor($M, $y, $t, 9, 'regular', 'left', $muted);
            $y += 4.6;
        }
    }
    $yMeta = ($inv['status'] === 'paid' || $inv['status'] === 'void') ? 56 : 47;
    foreach (mahe_invoice_meta($inv, $doc) as [$k, $v]) {
        $pdf->textColor(122, $yMeta, $k, 8.5, 'regular', 'left', $muted);
        $pdf->textColor($R, $yMeta, $v, 8.5, 'bold', 'right', $ink);
        $yMeta += 5.6;
    }
    $y = max($y, $yMeta) + 8;

    // Lines
    $cDesc = $M + 3;
    $cQty = 132.0;
    $cUnit = 165.0;
    $cAmt = $R - 3;
    $showQty = mahe_items_need_qty($items);
    $tableHead = static function (float $y) use ($pdf, $l, $M, $R, $ink, $cDesc, $cQty, $cUnit, $cAmt, $showQty): float {
        $pdf->rectColor($M, $y, $R - $M, 8, $ink);
        $white = [255, 255, 255];
        $pdf->textColor($cDesc, $y + 5.4, mahe_inv_t($l, 'description'), 8.5, 'bold', 'left', $white);
        if ($showQty) {
            $pdf->textColor($cQty, $y + 5.4, mahe_inv_t($l, 'qty'), 8.5, 'bold', 'right', $white);
            $pdf->textColor($cUnit, $y + 5.4, mahe_inv_t($l, 'unit'), 8.5, 'bold', 'right', $white);
        }
        $pdf->textColor($cAmt, $y + 5.4, mahe_inv_t($l, 'amount'), 8.5, 'bold', 'right', $white);
        return $y + 8;
    };
    $y = $tableHead($y);
    foreach ($items as $it) {
        $rows = $pdf->wrap((string) $it['description'], 9.5, false, $showQty ? 92 : 140);
        $h = count($rows) * 4.6 + 4.4;
        if ($y + $h > 236) {
            $pdf->addPage();
            $drawHead();
            $y = $tableHead(45);
        }
        $ty = $y + 5.6;
        foreach ($rows as $t) {
            $pdf->textColor($cDesc, $ty, $t, 9.5, 'regular', 'left', $ink);
            $ty += 4.6;
        }
        if ($showQty) {
            $pdf->textColor($cQty, $y + 5.6, mahe_qty($it['quantity']), 9.5, 'regular', 'right', $ink);
            $pdf->textColor($cUnit, $y + 5.6, mahe_money($it['unit_price'], $l), 9.5, 'regular', 'right', $ink);
        }
        $pdf->textColor($cAmt, $y + 5.6, mahe_money($it['amount'], $l), 9.5, 'bold', 'right', $ink);
        $y += $h;
        $pdf->lineColor($M, $y, $R, $y, 0.25, $line);
    }

    // Totals
    $totals = [];
    if ((float) $inv['tax_rate'] > 0) {
        $totals[] = [mahe_inv_t($l, 'subtotal'), mahe_money($inv['subtotal'], $l), false];
        $totals[] = [$inv['tax_label'] . ' (' . mahe_qty($inv['tax_rate']) . ' %)', mahe_money($inv['tax_amount'], $l), false];
    }
    if ($doc === 'receipt') {
        $totals[] = [mahe_inv_t($l, 'amount_paid'), mahe_money($inv['total'], $l), true];
    } else {
        $totals[] = [mahe_inv_t($l, $inv['status'] === 'paid' ? 'total' : 'amount_due'), mahe_money($inv['total'], $l), true];
    }
    $minor = array_values(array_filter($totals, static fn ($t) => !$t[2]));
    $grandRow = array_values(array_filter($totals, static fn ($t) => $t[2]))[0];
    $boxH = ($minor ? count($minor) * 7 + 3 : 0) + 12;
    if ($y + 6 + $boxH > 250) {
        $pdf->addPage();
        $drawHead();
        $y = 45;
    }
    $bx = 122.0;
    $by = $y + 6;
    $ty = $by;
    if ($minor) {
        $pdf->rectColor($bx, $by, $R - $bx, count($minor) * 7 + 3, $paper);
        $ty = $by + 6;
        foreach ($minor as [$k, $v]) {
            $pdf->textColor($bx + 4, $ty, $k, 9, 'regular', 'left', $muted);
            $pdf->textColor($R - 4, $ty, $v, 9, 'bold', 'right', $ink);
            $ty += 7;
        }
        $ty = $by + count($minor) * 7 + 3;
    }
    $pdf->rectColor($bx, $ty, $R - $bx, 12, $ink);
    $pdf->textColor($bx + 4, $ty + 7.6, $grandRow[0], 10, 'bold', 'left', [255, 255, 255]);
    $pdf->textColor($R - 4, $ty + 7.9, $grandRow[1], 13, 'bold', 'right', [255, 255, 255]);

    // Payment instructions / notes (left of the totals, then below)
    $ny = $by + 4;
    $noteW = $bx - $M - 8;
    $write = static function (string $text, float $size, string $font, array $col) use ($pdf, &$ny, $M, $noteW): void {
        foreach ($pdf->wrap($text, $size, $font === 'bold', $noteW) as $t) {
            $pdf->textColor($M, $ny, $t, $size, $font, 'left', $col);
            $ny += $size * 0.48;
        }
    };
    if ($doc === 'invoice' && in_array($inv['status'], ['draft', 'open'], true)) {
        $write(mahe_inv_t($l, 'how_to_pay'), 7.5, 'bold', $gold);
        $ny += 1.5;
        foreach (mahe_invoice_pay_lines($inv) as $p) {
            $write('•  ' . $p, 8.5, 'regular', $ink);
            $ny += 1.2;
        }
        $ny += 2;
    }
    if ($doc === 'invoice' && !empty($inv['notes'])) {
        $write(mahe_inv_t($l, 'notes'), 7.5, 'bold', $gold);
        $ny += 1.5;
        foreach (preg_split('/\R/', (string) $inv['notes']) as $para) {
            $write($para !== '' ? $para : ' ', 8.5, 'regular', $ink);
        }
        $ny += 2;
    }
    $ny = max($ny, $by + $boxH + 8);
    $write(mahe_inv_t($l, $doc === 'receipt' ? 'thanks_receipt' : 'thanks_invoice'), 9, 'italic', $muted);

    // Footer on every page
    $pages = $pdf->pageCount();
    for ($p = 0; $p < $pages; $p++) {
        $pdf->setPage($p);
        $pdf->lineColor($M, 262, $R, 262, 0.3, $line);
        $pdf->textColor($W / 2, 267, $b['name'] . ' · ' . $b['address'], 7.5, 'regular', 'center', $muted);
        $pdf->textColor($W / 2, 271, $b['phone'] . ' · ' . $b['email'] . ' · ' . $b['web'] . ' · ' . $b['registration'], 7.5, 'regular', 'center', $muted);
        if (!empty($inv['tax_number'])) {
            $pdf->textColor($W / 2, 275, mahe_inv_t($l, 'tax_number') . ' : ' . $inv['tax_number'], 7.5, 'regular', 'center', $muted);
        }
        if ($pages > 1) {
            $pdf->textColor($R, 275, sprintf(mahe_inv_t($l, 'page'), $p + 1, $pages), 7.5, 'regular', 'right', $muted);
        }
    }

    $title = mahe_inv_t($l, $doc) . ' ' . ($doc === 'receipt' ? $inv['receipt_number'] : ($inv['number'] ?: 'DRAFT')) . ' - ' . $b['name'];
    return $pdf->output($title);
}

/* ==========================================================================
   Messages: email (PDF attached) and WhatsApp
   ========================================================================== */

/** [subject, body] of the email, in the invoice language. */
function mahe_invoice_email(array $inv, string $doc): array
{
    $l = $inv['lang'];
    $b = mahe_invoice_business($l);
    $name = trim((string) $inv['bill_name']);
    $total = mahe_money($inv['total'], $l);
    $url = mahe_invoice_url($inv, $doc);
    $due = $inv['due_date'] ? mahe_inv_date($inv['due_date'], $l) : '';

    if ($doc === 'receipt') {
        if ($l === 'fr') {
            return ["Reçu {$inv['receipt_number']} — MAHE'S SERVICES",
                "Bonjour {$name},\n\nNous avons bien reçu votre paiement de {$total} le " . mahe_inv_date($inv['paid_at'], $l)
                . ' (' . mahe_inv_method($inv['payment_method'], $l) . ").\n\nVotre reçu {$inv['receipt_number']} est joint à ce courriel. Vous pouvez aussi le consulter en ligne :\n{$url}\n\n"
                . "Merci de votre confiance.\n\nMAHE'S SERVICES\n{$b['phone']} · {$b['web']}"];
        }
        return ["Receipt {$inv['receipt_number']} — MAHE'S SERVICES",
            "Hello {$name},\n\nWe have received your payment of {$total} on " . mahe_inv_date($inv['paid_at'], $l)
            . ' (' . mahe_inv_method($inv['payment_method'], $l) . ").\n\nYour receipt {$inv['receipt_number']} is attached to this email. You can also view it online:\n{$url}\n\n"
            . "Thank you for your business.\n\nMAHE'S SERVICES\n{$b['phone']} · {$b['web']}"];
    }

    $pay = implode("\n", array_map(static fn ($p) => '- ' . $p, mahe_invoice_pay_lines($inv)));
    if ($l === 'fr') {
        return ["Facture {$inv['number']} — MAHE'S SERVICES",
            "Bonjour {$name},\n\nVeuillez trouver ci-joint la facture {$inv['number']} d'un montant de {$total}"
            . ($due ? ", payable au plus tard le {$due}" : '') . ".\n\nVous pouvez aussi la consulter en ligne :\n{$url}\n\n"
            . "Comment payer :\n{$pay}\n\nUne question ? Répondez à ce courriel ou appelez-nous au {$b['phone']}.\n\nMerci,\nMAHE'S SERVICES\n{$b['web']}"];
    }
    return ["Invoice {$inv['number']} from MAHE'S SERVICES",
        "Hello {$name},\n\nPlease find attached invoice {$inv['number']} for {$total}"
        . ($due ? ", due by {$due}" : '') . ".\n\nYou can also view it online:\n{$url}\n\n"
        . "How to pay:\n{$pay}\n\nQuestions? Reply to this email or call us at {$b['phone']}.\n\nThank you,\nMAHE'S SERVICES\n{$b['web']}"];
}

/** Short WhatsApp / SMS text with the link. */
function mahe_invoice_chat_text(array $inv, string $doc): string
{
    $l = $inv['lang'];
    $name = trim((string) $inv['bill_name']);
    $total = mahe_money($inv['total'], $l);
    $url = mahe_invoice_url($inv, $doc);
    if ($doc === 'receipt') {
        return $l === 'fr'
            ? "Bonjour {$name}, merci pour votre paiement de {$total}. Voici votre reçu {$inv['receipt_number']} de MAHE'S SERVICES : {$url}"
            : "Hello {$name}, thank you for your payment of {$total}. Here is your receipt {$inv['receipt_number']} from MAHE'S SERVICES: {$url}";
    }
    $due = $inv['due_date'] ? mahe_inv_date($inv['due_date'], $l) : '';
    return $l === 'fr'
        ? "Bonjour {$name}, voici votre facture {$inv['number']} de MAHE'S SERVICES : {$total}" . ($due ? ", à payer d'ici le {$due}" : '') . ". Consulter et télécharger : {$url} Merci !"
        : "Hello {$name}, here is your invoice {$inv['number']} from MAHE'S SERVICES: {$total}" . ($due ? ", due by {$due}" : '') . ". View and download: {$url} Thank you!";
}

/** Phone number in international digits for wa.me (North American numbers get the leading 1). */
function mahe_wa_number(?string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
    if (strlen($digits) === 10) {
        $digits = '1' . $digits;
    }
    return strlen($digits) >= 11 && strlen($digits) <= 15 ? $digits : null;
}

/** WhatsApp link; without a usable number WhatsApp opens and lets you pick the contact. */
function mahe_whatsapp_url(?string $phone, string $text): string
{
    $n = mahe_wa_number($phone);
    return 'https://wa.me/' . ($n ?? '') . '?text=' . rawurlencode($text);
}

/** Email with one PDF attached. Returns false if the server could not send it. */
function mahe_mail_with_pdf(string $to, string $subject, string $body, string $pdf, string $filename): bool
{
    if (!mahe_valid_email($to) || !function_exists('mail')) {
        return false;
    }
    $replyTo = mahe_env('MAHE_NOTIFY_EMAIL', mahe_env('CONTACT_RECEIVER_EMAIL', ''));
    $boundary = 'mahe_' . bin2hex(random_bytes(12));
    $headers = [
        'From: MAHE\'S SERVICES <' . mahe_mail_from_address() . '>',
        'Reply-To: ' . (mahe_valid_email($replyTo) ? $replyTo : mahe_mail_from_address()),
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
    ];
    $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);
    $message = "This is a multi-part message in MIME format.\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($body)) . "\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: application/pdf; name=\"{$safeName}\"\r\n"
        . "Content-Transfer-Encoding: base64\r\n"
        . "Content-Disposition: attachment; filename=\"{$safeName}\"\r\n\r\n"
        . chunk_split(base64_encode($pdf)) . "\r\n"
        . "--{$boundary}--\r\n";
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    return @mail($to, $encodedSubject, $message, implode("\r\n", $headers));
}
