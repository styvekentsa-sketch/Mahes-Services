<?php

declare(strict_types=1);

/**
 * The client's invoice or receipt, opened from the private link sent by email or WhatsApp:
 *   invoice.php?t=<token>                 the invoice
 *   invoice.php?t=<token>&doc=receipt     the receipt (once paid)
 *   … &pdf=1                              the same document as a PDF file
 * The 40-character random token is the key; drafts are never shown.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/invoice_doc.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$inv = null;
try {
    $inv = Invoice::findByToken((string) ($_GET['t'] ?? ''));
} catch (Throwable $e) {
    error_log('[MAHE invoice page] ' . $e->getMessage());
}

if (!$inv) {
    http_response_code(404);
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Document not found — MAHE'S SERVICES</title>
<link href="assets/css/site.css" rel="stylesheet"></head>
<body style="background:var(--paper)"><main class="wrap" style="max-width:560px;padding:80px 20px;text-align:center">
<h1 class="h-md">Document not found</h1>
<p class="lead" style="margin:16px auto 0">This link is not valid. Please contact us at <a href="tel:+15062698433" style="color:var(--ink);font-weight:600">+1 (506) 269-8433</a>.</p>
<p class="lead" style="margin:12px auto 0">Ce lien n'est pas valide. Contactez-nous au <a href="tel:+15062698433" style="color:var(--ink);font-weight:600">+1 (506) 269-8433</a>.</p>
</main></body></html>
<?php
    exit;
}

$doc = (($_GET['doc'] ?? '') === 'receipt' && $inv['status'] === 'paid') ? 'receipt' : 'invoice';
$items = Invoice::items((int) $inv['id']);
$l = $inv['lang'];

if (!empty($_GET['pdf'])) {
    $pdf = mahe_invoice_pdf($inv, $items, $doc);
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . mahe_invoice_filename($inv, $doc) . '"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}

$number = $doc === 'receipt' ? $inv['receipt_number'] : $inv['number'];
$pdfUrl = 'invoice.php?t=' . rawurlencode((string) $inv['public_token']) . ($doc === 'receipt' ? '&doc=receipt' : '') . '&pdf=1';
$otherUrl = 'invoice.php?t=' . rawurlencode((string) $inv['public_token']) . ($doc === 'receipt' ? '' : '&doc=receipt');
?><!DOCTYPE html>
<html lang="<?= mahe_e($l) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= mahe_e(ucfirst(mb_strtolower(mahe_inv_t($l, $doc))) . ' ' . $number) ?> — MAHE'S SERVICES</title>
<link rel="icon" href="favicon.ico" sizes="48x48">
<meta name="theme-color" content="#14213A">
<link rel="preload" href="assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
<link href="assets/css/site.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/site.css') ?>" rel="stylesheet">
<link href="assets/css/invoice.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/invoice.css') ?>" rel="stylesheet">
<style>
  body { background: var(--paper); }
  .ibar { max-width: 860px; margin: 0 auto; padding: 24px 20px 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
  .ibar__actions { display: flex; flex-wrap: wrap; gap: 10px; }
  .ipage { padding: 0 20px 64px; }
  @media (max-width: 640px) { .ipage { padding: 0 0 40px; } }
  @media print { .ibar { display: none; } .ipage { padding: 0; } body { background: #fff; } }
</style>
</head>
<body>
<div class="ibar">
  <a href="./" class="brand"><img src="assets/img/icons/icon-96.png" alt="" width="36" height="36"><span>MAHE'S SERVICES</span></a>
  <div class="ibar__actions">
    <?php if ($inv['status'] === 'paid'): ?>
      <a class="btn btn--line btn--sm" href="<?= mahe_e($otherUrl) ?>"><?= mahe_e(mahe_inv_t($l, $doc === 'receipt' ? 'view_invoice' : 'view_receipt')) ?></a>
    <?php endif; ?>
    <button type="button" class="btn btn--line btn--sm" onclick="window.print()"><?= mahe_e(mahe_inv_t($l, 'print')) ?></button>
    <a class="btn btn--dark btn--sm" href="<?= mahe_e($pdfUrl) ?>" download="<?= mahe_e(mahe_invoice_filename($inv, $doc)) ?>"><?= mahe_e(mahe_inv_t($l, 'download')) ?></a>
  </div>
</div>
<main class="ipage">
  <?= mahe_invoice_html($inv, $items, $doc) ?>
</main>
</body>
</html>
