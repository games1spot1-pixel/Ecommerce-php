<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use InvalidArgumentException;

/** Registration + login + logout. No HTML, no SQL — delegates to AuthService. */
final class AuthController extends AbstractController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function showRegister(): void
    {
        $this->render('register');
    }

    public function register(): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);

        try {
            $message = $this->authService->register(
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
            );
            $this->flash($message);
        } catch (InvalidArgumentException $exception) {
            // Validation errors are safe to show verbatim.
            $this->flash($exception->getMessage(), isError: true);
        }

        $this->redirect('/login');
    }

    public function showLogin(): void
    {
        $this->render('login');
    }

    public function login(): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);

        try {
            $user = $this->authService->login(
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
            );
            // Fixation defence: new session id, only the user id is stored.
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user->id;
            $this->flash('Welcome back!');
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), isError: true);
        }

        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);
        session_destroy();
        $this->redirect('/');
    }

    /** @return list<string> */
    protected function allowedTemplates(): array
    {
        return ['register', 'login'];
    }
}
