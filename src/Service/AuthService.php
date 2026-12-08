<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\RepositoryInterface;
use InvalidArgumentException;

/** Business rules for registering and authenticating customers. */
final class AuthService
{
    private const MIN_PASSWORD_LENGTH = 8;

    public function __construct(
        private readonly RepositoryInterface $repository,
        private readonly NotifierInterface $notifier,
    ) {
    }

    /** @return non-empty-string Flash message shown to the visitor. */
    public function register(string $rawEmail, string $rawPassword): string
    {
        $email = $this->normalizeEmail($rawEmail);
        $this->assertValidPassword($rawPassword);

        if ($this->repository->findUserByEmail($email) !== null) {
            throw new InvalidArgumentException('That email is already registered.');
        }

        // Plaintext passwords are never stored or logged.
        $this->repository->createUser($email, password_hash($rawPassword, PASSWORD_DEFAULT));
        $this->notifier->notify('User registered: ' . $email);

        return 'Account created — you can sign in now.';
    }

    public function login(string $rawEmail, string $rawPassword): User
    {
        $user = $this->repository->findUserByEmail($this->normalizeEmail($rawEmail));

        // Same generic error whether the email or the password was wrong.
        if ($user === null || !password_verify($rawPassword, $user->passwordHash)) {
            throw new InvalidArgumentException('Invalid email or password.');
        }

        $this->notifier->notify('User logged in: id=' . $user->id);

        return $user;
    }

    private function normalizeEmail(string $rawEmail): string
    {
        // Server-side validation — HTML required/type="email" is only UX.
        $email = filter_var(trim($rawEmail), FILTER_VALIDATE_EMAIL);

        if ($email === false) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }

        return strtolower($email);
    }

    private function assertValidPassword(string $rawPassword): void
    {
        if (strlen($rawPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new InvalidArgumentException(
                'Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.'
            );
        }
    }
}
