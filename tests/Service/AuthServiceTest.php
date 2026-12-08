<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\AuthService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\FakeRepository;
use Tests\RecordingNotifier;

final class AuthServiceTest extends TestCase
{
    private FakeRepository $repository;

    private RecordingNotifier $notifier;

    private AuthService $service;

    protected function setUp(): void
    {
        $this->repository = new FakeRepository();
        $this->notifier = new RecordingNotifier();
        $this->service = new AuthService($this->repository, $this->notifier);
    }

    public function testRegisterStoresHashedPasswordAndNormalizesEmail(): void
    {
        $this->service->register(' Alice@Example.com ', 'correct-horse');

        $user = $this->repository->findUserByEmail('alice@example.com');
        self::assertNotNull($user, 'Email must be trimmed and lowercased.');
        self::assertNotSame('correct-horse', $user->passwordHash, 'Plaintext must never be stored.');
        self::assertTrue(password_verify('correct-horse', $user->passwordHash));
        self::assertCount(1, $this->notifier->messages);
    }

    public function testRegisterRejectsInvalidEmail(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->register('not-an-email', 'correct-horse');
    }

    public function testRegisterRejectsShortPassword(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->register('alice@example.com', 'short');
    }

    public function testLoginFailsWithWrongPassword(): void
    {
        $this->service->register('alice@example.com', 'correct-horse');

        $this->expectException(InvalidArgumentException::class);
        $this->service->login('alice@example.com', 'wrong-password');
    }

    public function testLoginReturnsUserWithCorrectCredentials(): void
    {
        $this->service->register('alice@example.com', 'correct-horse');
        $user = $this->service->login('alice@example.com', 'correct-horse');

        self::assertSame('alice@example.com', $user->email);
    }
}
