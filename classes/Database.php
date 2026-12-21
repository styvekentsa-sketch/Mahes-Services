<?php

declare(strict_types=1);

/**
 * Single PDO connection for the whole request. Every other class goes
 * through Database::pdo() rather than opening its own connection.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function pdo(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $config = require __DIR__ . '/../config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            self::$instance = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            // Never leak connection details (host, credentials) to the
            // browser — log server-side, show a generic message.
            error_log('[MAHE DB] Connection failed: ' . $e->getMessage());
            throw new RuntimeException('The site is temporarily unavailable. Please try again shortly.');
        }

        return self::$instance;
    }
}
