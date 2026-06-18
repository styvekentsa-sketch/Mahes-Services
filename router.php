<?php

declare(strict_types=1);

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$root = __DIR__;

if ($path === '/') {
    readfile($root . DIRECTORY_SEPARATOR . 'index.html');
    return true;
}

$candidate = realpath($root . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($path)), DIRECTORY_SEPARATOR));

if ($candidate !== false && str_starts_with($candidate, $root) && is_file($candidate)) {
    return false;
}

if ($candidate !== false && str_starts_with($candidate, $root) && is_dir($candidate)) {
    foreach (['index.php', 'index.html'] as $indexFile) {
        $indexPath = $candidate . DIRECTORY_SEPARATOR . $indexFile;

        if (is_file($indexPath)) {
            $_SERVER['SCRIPT_NAME'] = rtrim($path, '/') . '/' . $indexFile;
            require $indexPath;
            return true;
        }
    }
}

http_response_code(404);
readfile($root . DIRECTORY_SEPARATOR . '404.html');
return true;
