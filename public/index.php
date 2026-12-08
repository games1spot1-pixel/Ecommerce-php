<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\ProductController;
use App\Repository\DatabaseRepository;
use App\Repository\OrderTransactionRepository;
use App\Service\AuthService;
use App\Service\LogNotifier;
use App\Service\OrderService;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

/** The ONLY web-accessible PHP file: front controller + tiny router. */

// The single autoload entry point of the application.
require_once __DIR__ . '/../vendor/autoload.php';

$projectRoot = dirname(__DIR__);
$appEnv = (string) ($_ENV['APP_ENV'] ?? (getenv('APP_ENV') ?: 'dev'));
$isProd = $appEnv === 'prod';

// Never show internals in production; always log them.
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');

/** XSS guard available to every template: escape ALL dynamic output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$logger = new Logger('store');
$logger->pushHandler(new StreamHandler($projectRoot . '/var/app.log', $isProd ? Logger::WARNING : Logger::DEBUG));

if (!is_dir($projectRoot . '/var')) {
    mkdir($projectRoot . '/var', 0775, true);
}

/** config/database.php returns a factory builder: pass the project root. */
$databaseConfigurator = require $projectRoot . '/config/database.php';
$connectionFactory = $databaseConfigurator($projectRoot);
$pdo = $connectionFactory();

// Secure session cookie BEFORE starting the session.
session_set_cookie_params([
    'secure' => $isProd,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Composition root: interfaces injected into services, services into controllers.
$repository = new DatabaseRepository($pdo);
$orderTransactions = new OrderTransactionRepository($pdo);
$notifier = new LogNotifier($logger);
$authService = new AuthService($repository, $notifier);
$orderService = new OrderService($repository, $orderTransactions, $notifier);
$authController = new AuthController($authService);
$productController = new ProductController($orderService);

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    match (true) {
        $path === '/' && $method === 'GET' => $productController->index(),
        $path === '/order' && $method === 'POST' => $productController->order(),
        $path === '/register' && $method === 'GET' => $authController->showRegister(),
        $path === '/register' && $method === 'POST' => $authController->register(),
        $path === '/login' && $method === 'GET' => $authController->showLogin(),
        $path === '/login' && $method === 'POST' => $authController->login(),
        $path === '/logout' && $method === 'POST' => $authController->logout(),
        default => (static function (): never {
            http_response_code(404);
            echo 'Page not found.';
            exit;
        })(),
    };
} catch (Throwable $exception) {
    // Last line of defence: log everything, reveal nothing to visitors.
    $logger->error($exception->getMessage(), ['type' => $exception::class]);
    http_response_code(500);
    echo $isProd ? 'Something went wrong. Please try again later.' : $exception->getMessage();
}
