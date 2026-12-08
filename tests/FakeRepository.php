<?php

declare(strict_types=1);

namespace Tests;

use App\Model\Product;
use App\Model\User;
use App\Repository\RepositoryInterface;

/**
 * In-memory fake of RepositoryInterface used by unit tests — no database,
 * fully deterministic. (Composition over inheritance: services receive it
 * through their constructor.)
 */
final class FakeRepository implements RepositoryInterface
{
    /** @var array<string, User> */
    public array $usersByEmail = [];

    /** @var array<int, Product> */
    public array $productsById = [];

    /** @var list<array{userId: int, productId: int, quantity: int, totalCents: int}> */
    public array $createdOrders = [];

    public int $nextUserId = 1;

    public function findUserByEmail(string $email): ?User
    {
        return $this->usersByEmail[$email] ?? null;
    }

    public function createUser(string $email, string $passwordHash): int
    {
        $id = $this->nextUserId++;
        $this->usersByEmail[$email] = new User($id, $email, $passwordHash);

        return $id;
    }

    public function findUserById(int $id): ?User
    {
        foreach ($this->usersByEmail as $user) {
            if ($user->id === $id) {
                return $user;
            }
        }

        return null;
    }

    /** @return list<Product> */
    public function allProducts(): array
    {
        return array_values($this->productsById);
    }

    public function findProductById(int $id): ?Product
    {
        return $this->productsById[$id] ?? null;
    }

    public function createOrder(int $userId, int $productId, int $quantity, int $totalCents): int
    {
        $this->createdOrders[] = compact('userId', 'productId', 'quantity', 'totalCents');

        return count($this->createdOrders);
    }
}
