<?php

declare(strict_types=1);

/** PDF of an invoice (?id=) or of its receipt (?id=&doc=receipt), drafts included, for the admin team. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/invoice_doc.php';

mahe_require_admin();

$inv = Invoice::find((int) ($_GET['id'] ?? 0));
if (!$inv) {
    http_response_code(404);
    exit('Invoice not found.');
}
$doc = (($_GET['doc'] ?? '') === 'receipt' && $inv['status'] === 'paid') ? 'receipt' : 'invoice';
$pdf = mahe_invoice_pdf($inv, Invoice::items((int) $inv['id']), $doc);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . mahe_invoice_filename($inv, $doc) . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
