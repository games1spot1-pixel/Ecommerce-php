<?php

declare(strict_types=1);

use Dotenv\Dotenv;

/**
 * Reads configuration from the environment (.env, optionally overridden by
 * .env.test) and returns a PDO connection factory. Each call to the factory
 * opens an isolated connection — required because SQLite ":memory:" databases
 * are per-connection.
 */
return static function (string $projectRoot): callable {
    if (is_file($projectRoot . '/.env')) {
        Dotenv::createImmutable($projectRoot)->safeLoad();
    }

    if (is_file($projectRoot . '/.env.test')) {
        // Test values win when running under PHPUnit/CI.
        Dotenv::createImmutable($projectRoot, '.env.test')->safeLoad();
    }

    $dsn = trim((string) ($_ENV['DB_DSN'] ?? 'sqlite:' . $projectRoot . '/var/store.sqlite'));
    $user = trim((string) ($_ENV['DB_USER'] ?? ''));
    $password = (string) ($_ENV['DB_PASS'] ?? '');

    return static function () use ($dsn, $user, $password): PDO {
        $pdo = new PDO($dsn, $user !== '' ? $user : null, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Real prepared statements server-side: never interpolate values into SQL.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        return $pdo;
    };
};
