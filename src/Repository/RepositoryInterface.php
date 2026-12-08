<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Product;
use App\Model\User;

/**
 * Data-access contract (Dependency Inversion): services depend on this
 * interface, never on PDO or concrete repositories.
 */
interface RepositoryInterface
{
    public function findUserByEmail(string $email): ?User;

    public function createUser(string $email, string $passwordHash): int;

    public function findUserById(int $id): ?User;

    /** @return list<Product> */
    public function allProducts(): array;

    public function findProductById(int $id): ?Product;

    public function createOrder(int $userId, int $productId, int $quantity, int $totalCents): int;
}
