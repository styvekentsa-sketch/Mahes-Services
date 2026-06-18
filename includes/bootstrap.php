<?php

declare(strict_types=1);

define('MAHE_APP_ROOT', dirname(__DIR__));
define('MAHE_DATA_DIR', MAHE_APP_ROOT . DIRECTORY_SEPARATOR . 'data');

mahe_load_env();

function mahe_load_env(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;
    $path = MAHE_APP_ROOT . DIRECTORY_SEPARATOR . '.env';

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
            if (getenv('GEMINI_API_KEY') === false) {
                putenv('GEMINI_API_KEY=' . $line);
                $_ENV['GEMINI_API_KEY'] = $line;
            }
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

function mahe_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : (string) $value;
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

function mahe_notify_team(array $record): bool
{
    $to = mahe_env('MAHE_NOTIFY_EMAIL', mahe_env('CONTACT_RECEIVER_EMAIL', ''));

    if (!mahe_valid_email($to) || !function_exists('mail')) {
        return false;
    }

    $host = mahe_clean((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'), 120);
    $replyTo = mahe_valid_email((string) ($record['email'] ?? '')) ? (string) $record['email'] : $to;
    $subject = 'MAHE SERVICES: ' . (($record['type'] ?? 'Request') === 'booking' ? 'New booking' : 'New message');
    $body = [];

    foreach ($record as $key => $value) {
        if (is_scalar($value)) {
            $body[] = ucfirst(str_replace('_', ' ', (string) $key)) . ': ' . $value;
        }
    }

    $headers = [
        'From: MAHE Website <no-reply@' . $host . '>',
        'Reply-To: ' . $replyTo,
        'Content-Type: text/plain; charset=UTF-8',
    ];

    return @mail($to, $subject, implode("\n", $body), implode("\r\n", $headers));
}

function mahe_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
