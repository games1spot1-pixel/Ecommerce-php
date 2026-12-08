<?php

declare(strict_types=1);

namespace App\Controller;

use RuntimeException;

/**
 * Shared view rendering, CSRF protection and flash messages for all
 * controllers. Templates are only ever included from a fixed whitelist —
 * never from user input.
 */
abstract class AbstractController
{
    private const TOKEN_BYTES = 32;

    /** @param array<string, mixed> $data Variables extracted into the template scope. */
    protected function render(string $template, array $data = []): void
    {
        if (!in_array($template, $this->allowedTemplates(), true)) {
            throw new RuntimeException('Unknown template: ' . $template);
        }

        // Layout expects these locals; extract() keeps views dead simple.
        $data['content'] = $this->renderPartial($template, $data);
        $data['csrfToken'] = $this->csrfToken();
        $data['flash'] = $this->pullFlash();
        $data['isLoggedIn'] = isset($_SESSION['user_id']);

        extract($data, EXTR_SKIP);
        require __DIR__ . '/../../templates/layout.php';
    }

    /** @return list<string> */
    abstract protected function allowedTemplates(): array;

    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    protected function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(self::TOKEN_BYTES));
        }

        return (string) $_SESSION['csrf_token'];
    }

    /** Aborts the request unless the posted token matches the session token. */
    protected function assertValidCsrf(mixed $token): void
    {
        $expected = (string) ($_SESSION['csrf_token'] ?? '');

        if ($expected === '' || !is_string($token) || !hash_equals($expected, $token)) {
            http_response_code(400);
            exit('Invalid form submission. Please go back and try again.');
        }
    }

    protected function flash(string $message, bool $isError = false): void
    {
        $_SESSION['flash'] = ['message' => $message, 'isError' => $isError];
    }

    /** @return array{message: string, isError: bool}|null */
    private function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_array($flash) ? $flash : null;
    }

    /** @param array<string, mixed> $data */
    private function renderPartial(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../../templates/' . $template . '.php';

        return (string) ob_get_clean();
    }
}
