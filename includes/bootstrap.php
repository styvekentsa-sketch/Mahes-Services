<?php

declare(strict_types=1);

define('MAHE_APP_ROOT', dirname(__DIR__));
define('MAHE_DATA_DIR', MAHE_APP_ROOT . DIRECTORY_SEPARATOR . 'data');

mahe_load_env();
mahe_install_error_handler();

/**
 * Safety net for any exception nothing else catches (e.g. Database::pdo()
 * failing before a page's own try/catch runs). Without this, PHP's
 * default behavior is either a blank page or — if display_errors is on,
 * which is common on default XAMPP installs — a raw stack trace with
 * server file paths. Neither is what a visitor should see.
 *
 * Logs the real error server-side always; shows the visitor either a
 * plain-text JSON error (for /api/, /forms/, or anything that already
 * sent a JSON content-type) or a minimal HTML message otherwise.
 */
function mahe_install_error_handler(): void
{
    ini_set('display_errors', '0');
    error_reporting(E_ALL);

    // Keep a private error log inside /data (blocked from the web) when possible.
    $logFile = MAHE_DATA_DIR . DIRECTORY_SEPARATOR . 'php-errors.log';
    if (is_dir(MAHE_DATA_DIR) && (is_writable(MAHE_DATA_DIR) || (is_file($logFile) && is_writable($logFile)))) {
        ini_set('log_errors', '1');
        ini_set('error_log', $logFile);
    }

    set_exception_handler(static function (Throwable $e): void {
        error_log('[MAHE uncaught] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

        if (!headers_sent()) {
            http_response_code(500);
        }

        $isJson = false;
        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'json') !== false) {
                $isJson = true;
                break;
            }
        }
        $path = $_SERVER['SCRIPT_NAME'] ?? '';
        if (!$isJson && (str_contains($path, '/api/') || str_contains($path, '/forms/'))) {
            $isJson = true;
        }

        if ($isJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            echo json_encode(['ok' => false, 'error' => 'The site is temporarily unavailable. Please try again shortly.']);
            return;
        }

        echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<title>Temporarily unavailable</title></head><body style="font-family:sans-serif;'
            . 'max-width:600px;margin:80px auto;text-align:center;color:#333;">'
            . '<h1 style="font-size:22px;">The site is temporarily unavailable.</h1>'
            . '<p>Please try again shortly. If this keeps happening, contact us directly.</p>'
            . '</body></html>';
    });
}

function mahe_load_env(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;
    // The .env file normally sits in the project folder. On a live server it is
    // safer one level ABOVE the public web folder, so we look there as well.
    $path = MAHE_APP_ROOT . DIRECTORY_SEPARATOR . '.env';

    if (!is_readable($path)) {
        $path = dirname(MAHE_APP_ROOT) . DIRECTORY_SEPARATOR . '.env';
    }

    if (!is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if (!$lines) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }

        if (strpos($line, '=') === false) {
            // Malformed line (no key=value) — skip it rather than
            // guessing what it was meant to set.
            continue;
        }

        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");

        if ($name !== '' && getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

/**
 * Settings an admin can change from Admin > Settings. Their value saved in the
 * app_settings table wins over the .env file. Database access stays in .env
 * only (the database is needed to read the table).
 */
const MAHE_EDITABLE_SETTINGS = [
    'MAHE_NOTIFY_EMAIL', 'CONTACT_RECEIVER_EMAIL', 'MAHE_MAIL_FROM', 'MAHE_DISPATCH_PHONE',
    'SESSION_LIFETIME', 'LOGIN_MAX_ATTEMPTS', 'LOGIN_LOCKOUT_SECONDS',
    'TRACKING_MAX_ATTEMPTS', 'TRACKING_WINDOW_SECONDS', 'NEMT_TOKEN_LIFETIME_HOURS',
    'TRACCAR_SERVER_URL', 'TRACCAR_USERNAME', 'TRACCAR_PASSWORD', 'TRACCAR_API_TOKEN', 'TRACCAR_TIMEOUT',
    'INVOICE_DUE_DAYS', 'INVOICE_INTERAC_EMAIL', 'INVOICE_CHEQUE_PAYABLE', 'INVOICE_BUSINESS_ADDRESS', 'INVOICE_PHONE', 'INVOICE_EMAIL',
    'INVOICE_TAX_RATE', 'INVOICE_TAX_LABEL', 'INVOICE_TAX_NUMBER',
];

/** Values saved from the Settings page (read once per request; empty if the table is not there). */
function mahe_saved_settings(bool $reload = false): array
{
    static $saved = null;
    if ($saved !== null && !$reload) {
        return $saved;
    }
    $saved = [];
    try {
        require_once MAHE_APP_ROOT . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Database.php';
        foreach (Database::pdo()->query('SELECT name, value FROM app_settings') as $row) {
            $saved[(string) $row['name']] = (string) $row['value'];
        }
    } catch (Throwable $e) {
        $saved = [];
    }
    return $saved;
}

/** The value from the .env file only (ignores the Settings page). */
function mahe_env_file(string $name, string $default = ''): string
{
    $value = getenv($name);
    return ($value === false || trim((string) $value) === '') ? $default : (string) $value;
}

function mahe_env(string $name, string $default = ''): string
{
    if (in_array($name, MAHE_EDITABLE_SETTINGS, true)) {
        $saved = mahe_saved_settings();
        if (isset($saved[$name]) && trim($saved[$name]) !== '') {
            return $saved[$name];
        }
    }
    $value = getenv($name);
    // A blank value (e.g. "DB_USER=") counts as "not set", so the default applies.
    return ($value === false || trim((string) $value) === '') ? $default : (string) $value;
}

function mahe_services(): array
{
    static $services = null;

    if ($services === null) {
        $services = require MAHE_APP_ROOT . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'services.php';
    }

    return $services;
}

function mahe_clean(string $value, int $maxLength = 500): string
{
    $value = trim(strip_tags($value));
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', ' ', $value) ?? '';
    $value = preg_replace('/\s+/', ' ', $value) ?? '';

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function mahe_clean_text(string $value, int $maxLength = 2500): string
{
    $value = trim(strip_tags($value));
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength);
    }

    return substr($value, 0, $maxLength);
}

function mahe_key(string $value): string
{
    return strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $value) ?? '');
}

function mahe_post_string(string $key, int $maxLength = 500): string
{
    return mahe_clean((string) ($_POST[$key] ?? ''), $maxLength);
}

function mahe_post_text(string $key, int $maxLength = 2500): string
{
    return mahe_clean_text((string) ($_POST[$key] ?? ''), $maxLength);
}

function mahe_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Honeypot spam check. Every public form includes a hidden field named
 * 'website' (a name bots commonly auto-fill, real visitors never see or
 * touch it — see .hp-field in main.css). If it arrives non-empty, the
 * submission is treated as a bot and silently discarded by the caller
 * (return success to the client without writing a record or sending
 * mail, so the bot gets no signal that it was caught).
 */
function mahe_is_spam_submission(): bool
{
    return trim((string) ($_POST['website'] ?? '')) !== '';
}

function mahe_storage_path(string $collection): string
{
    $collection = mahe_key($collection);

    if ($collection === '') {
        throw new InvalidArgumentException('Invalid storage collection.');
    }

    return MAHE_DATA_DIR . DIRECTORY_SEPARATOR . $collection . '.json.php';
}

function mahe_decode_records(string $raw): array
{
    $raw = preg_replace('/^<\?php exit; \?>\s*/', '', $raw) ?? '';

    if (trim($raw) === '') {
        return [];
    }

    $records = json_decode($raw, true);

    return is_array($records) ? $records : [];
}

function mahe_encode_records(array $records): string
{
    return "<?php exit; ?>\n" . json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

function mahe_read_records(string $collection): array
{
    $path = mahe_storage_path($collection);

    if (!is_readable($path)) {
        return [];
    }

    return mahe_decode_records((string) file_get_contents($path));
}

function mahe_mutate_records(string $collection, callable $mutator)
{
    if (!is_dir(MAHE_DATA_DIR)) {
        mkdir(MAHE_DATA_DIR, 0755, true);
    }

    $path = mahe_storage_path($collection);
    $handle = fopen($path, 'c+');

    if (!$handle) {
        throw new RuntimeException('Unable to open local storage.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Unable to lock local storage.');
        }

        rewind($handle);
        $records = mahe_decode_records((string) stream_get_contents($handle));
        $result = $mutator($records);

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, mahe_encode_records($records));
        fflush($handle);
        flock($handle, LOCK_UN);

        return $result;
    } finally {
        fclose($handle);
    }
}

function mahe_append_record(string $collection, array $record): array
{
    return mahe_mutate_records($collection, function (array &$records) use ($record): array {
        array_unshift($records, $record);
        return $record;
    });
}

function mahe_update_record_status(string $collection, string $id, string $status): bool
{
    return (bool) mahe_mutate_records($collection, function (array &$records) use ($id, $status): bool {
        foreach ($records as &$record) {
            if (($record['id'] ?? '') === $id) {
                $record['status'] = $status;
                $record['updated_at'] = date('c');
                return true;
            }
        }

        return false;
    });
}

function mahe_generate_id(string $prefix): string
{
    try {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
    } catch (Throwable $error) {
        $suffix = strtoupper(substr(uniqid('', true), -6));
    }

    return strtoupper($prefix) . '-' . date('Ymd') . '-' . $suffix;
}

function mahe_client_ip(): string
{
    return mahe_clean((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 64);
}

function mahe_source_url(): string
{
    return mahe_clean((string) ($_SERVER['HTTP_REFERER'] ?? ''), 500);
}

/** Domain used for the "From" address of website emails (no "www." and no port). */
function mahe_mail_domain(): string
{
    $host = mahe_clean((string) ($_SERVER['HTTP_HOST'] ?? ''), 120);
    $host = strtolower((string) preg_replace('/:\d+$/', '', $host));
    $host = (string) preg_replace('/^www\./', '', $host);
    return ($host === '' || !preg_match('/^[a-z0-9.-]+$/', $host)) ? 'localhost' : $host;
}

/** "no-reply@yourdomain", or MAHE_MAIL_FROM from .env if you set one (for example a mailbox on your hosting). */
function mahe_mail_from_address(): string
{
    $configured = mahe_env('MAHE_MAIL_FROM');
    return mahe_valid_email($configured) ? $configured : ('no-reply@' . mahe_mail_domain());
}

function mahe_notify_team(array $record): bool
{
    $to = mahe_env('MAHE_NOTIFY_EMAIL', mahe_env('CONTACT_RECEIVER_EMAIL', ''));

    if (!mahe_valid_email($to) || !function_exists('mail')) {
        return false;
    }

    $replyTo = mahe_valid_email((string) ($record['email'] ?? '')) ? (string) $record['email'] : $to;
    $subject = 'MAHE SERVICES: ' . (($record['type'] ?? 'Request') === 'booking' ? 'New booking' : 'New message');
    $body = [];

    foreach ($record as $key => $value) {
        if (is_scalar($value)) {
            $body[] = ucfirst(str_replace('_', ' ', (string) $key)) . ': ' . $value;
        }
    }

    $headers = [
        'From: MAHE Website <' . mahe_mail_from_address() . '>',
        'Reply-To: ' . $replyTo,
        'Content-Type: text/plain; charset=UTF-8',
    ];

    return @mail($to, $subject, implode("\n", $body), implode("\r\n", $headers));
}

/**
 * Send a plain-text email to a customer/contact (booking confirmations,
 * the NEMT single-use tracking link, etc.) — separate from
 * mahe_notify_team() above, which always goes to the internal team
 * inbox. Fails silently (returns false) if mail isn't configured or the
 * address is invalid; callers should not treat a false return as fatal
 * to the surrounding request — a booking should still succeed even if
 * the confirmation email couldn't be sent.
 */
function mahe_notify_customer(string $toEmail, string $subject, string $bodyText): bool
{
    if (!mahe_valid_email($toEmail) || !function_exists('mail')) {
        return false;
    }

    $notifyEmail = mahe_env('MAHE_NOTIFY_EMAIL', mahe_env('CONTACT_RECEIVER_EMAIL', ''));

    $headers = [
        'From: MAHE\'S SERVICES <' . mahe_mail_from_address() . '>',
        'Reply-To: ' . (mahe_valid_email($notifyEmail) ? $notifyEmail : mahe_mail_from_address()),
        'Content-Type: text/plain; charset=UTF-8',
    ];

    return @mail($toEmail, $subject, $bodyText, implode("\r\n", $headers));
}

function mahe_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
