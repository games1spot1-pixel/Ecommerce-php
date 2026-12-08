<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap: loads .env.test so DB_DSN points at a throwaway
 * SQLite database even before any test runs.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../vendor/autoload.php';

if (is_file(__DIR__ . '/../.env.test')) {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/../', '.env.test')->safeLoad();
}

$_SERVER['APP_ENV'] = 'test';
