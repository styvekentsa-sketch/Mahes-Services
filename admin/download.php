<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Booking.php';
require_once __DIR__ . '/../classes/CareerApplication.php';

/**
 * Serves uploaded files (booking attachments, résumés) to signed-in staff.
 *
 *  - admin / super_admin : any booking attachment, and résumés
 *  - operator            : only attachments of bookings assigned to THEM
 *
 * Errors are returned as short plain-text messages (never a redirect or an
 * HTML page) so that, if an <img> ever fails, opening the image address
 * directly in a browser tab tells you exactly why.
 */

function mahe_download_fail(int $status, string $message): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

$user = mahe_current_user();

if ($user === null) {
    mahe_download_fail(401, 'Please sign in first.');
}

$role = (string) ($user['role'] ?? '');
$isStaffAdmin = in_array($role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true);

if (!$isStaffAdmin && $role !== User::ROLE_OPERATOR) {
    mahe_download_fail(403, 'Not available for this account.');
}

$type = mahe_key((string) ($_GET['type'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);

$storedPath = null;
$downloadName = null;

if ($type === 'booking_attachment' && $id > 0) {
    $row = Database::pdo()->prepare('SELECT original_name, stored_path, booking_id FROM booking_attachments WHERE id = :id');
    $row->execute(['id' => $id]);
    $attachment = $row->fetch();

    if ($attachment) {
        if (!$isStaffAdmin) {
            $booking = Booking::find((int) $attachment['booking_id']);
            if (!$booking || (int) ($booking['assigned_operator_id'] ?? 0) !== (int) $user['id']) {
                mahe_download_fail(403, 'That file is not part of one of your assignments.');
            }
        }
        $storedPath = (string) $attachment['stored_path'];
        $downloadName = (string) $attachment['original_name'];
    }
} elseif ($type === 'resume' && $id > 0) {
    if (!$isStaffAdmin) {
        mahe_download_fail(403, 'Not available.');
    }
    foreach (CareerApplication::listAll() as $app) {
        if ((int) $app['id'] === $id) {
            $storedPath = $app['resume_path'] ?? null;
            $downloadName = $app['resume_filename'] ?? 'resume';
            break;
        }
    }
}

if ($storedPath === null) {
    mahe_download_fail(404, 'File record not found.');
}

// storedPath is always written by FileUpload::store() as
// "uploads/<subdir>/<random-hex>.<ext>" — reject anything else so a
// tampered/legacy DB row can never be used to read outside /data.
if (!preg_match('#^uploads/[a-z0-9_-]+/[a-f0-9]+\.[a-z0-9]+$#i', $storedPath)) {
    mahe_download_fail(400, 'Invalid file reference.');
}

$fullPath = MAHE_DATA_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedPath);

if (!is_file($fullPath) || !is_readable($fullPath)) {
    mahe_download_fail(404, 'The file is missing on the server (record exists, file does not).');
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeByExt = [
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$contentType = $mimeByExt[$ext] ?? 'application/octet-stream';
$isInlineable = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true);
$disposition = $isInlineable ? 'inline' : 'attachment';

// Several thumbnails load at once; release the session lock so they don't queue.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Anything printed before this point (a notice, stray whitespace) would
// corrupt the image bytes — discard it.
while (ob_get_level() > 0) {
    ob_end_clean();
}

if (!$isStaffAdmin) {
    // Operators never get the client's original file name (it can contain their name).
    $downloadName = 'attachment-' . $id . '.' . $ext;
}

$safeName = preg_replace('/[\r\n"\\\\]+/', '', (string) $downloadName);

header('Content-Type: ' . $contentType);
header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
header('Content-Length: ' . (string) filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($fullPath);
exit;
