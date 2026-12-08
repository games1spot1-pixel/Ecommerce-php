<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Product;
use App\Model\User;
use PDO;

/**
 * PDO-backed persistence. The only place that knows SQL details for
 * reads and the non-transactional user writes.
 */
final class DatabaseRepository implements RepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findUserByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password_hash FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->toUser($row);
    }

    public function createUser(string $email, string $passwordHash): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash) VALUES (:email, :hash)'
        );
        $statement->execute(['email' => $email, 'hash' => $passwordHash]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findUserById(int $id): ?User
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, password_hash FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->toUser($row);
    }

    /** @return list<Product> */
    public function allProducts(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, name, price_cents, stock FROM products ORDER BY name'
        );

        return array_map(
            fn (array $row): Product => new Product(
                (int) $row['id'],
                (string) $row['name'],
                (int) $row['price_cents'],
                (int) $row['stock'],
            ),
            $statement->fetchAll(PDO::FETCH_ASSOC),
        );
    }

    public function findProductById(int $id): ?Product
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, price_cents, stock FROM products WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : new Product(
            (int) $row['id'],
            (string) $row['name'],
            (int) $row['price_cents'],
            (int) $row['stock'],
        );
    }

    public function createOrder(int $userId, int $productId, int $quantity, int $totalCents): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO orders (user_id, product_id, quantity, total_cents)
             VALUES (:user_id, :product_id, :quantity, :total_cents)'
        );
        $statement->execute([
            'user_id' => $userId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'total_cents' => $totalCents,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $row */
    private function toUser(array $row): User
    {
        return new User((int) $row['id'], (string) $row['email'], (string) $row['password_hash']);
    }
}
