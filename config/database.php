<?php

declare(strict_types=1);

/**
 * Database connection settings, read entirely from environment
 * variables (populated via .env locally, or real env vars in
 * production). Nothing here is a secret — the actual values live in
 * .env, which is git-ignored (see .env.example for the keys to set).
 */

require_once __DIR__ . '/../includes/bootstrap.php'; // for mahe_env()

return [
    'host' => mahe_env('DB_HOST', '127.0.0.1'),
    'port' => mahe_env('DB_PORT', '3306'),
    'database' => mahe_env('DB_NAME', 'mahes_services'),
    'username' => mahe_env('DB_USER', 'root'),
    'password' => mahe_env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
];
