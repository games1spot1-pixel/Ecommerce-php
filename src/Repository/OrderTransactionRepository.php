<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Owns the single atomic multi-step write: placing an order inserts the
 * order row AND decrements stock inside one transaction — both or neither.
 */
final class OrderTransactionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @throws RuntimeException when the product sold out concurrently. */
    public function placeOrder(int $userId, int $productId, int $quantity, int $totalCents): int
    {
        $this->pdo->beginTransaction();

        try {
            // Atomic conditional decrement: fails (0 rows) if stock ran out
            // between the service's pre-check and this moment.
            $decrement = $this->pdo->prepare(
                'UPDATE products SET stock = stock - :quantity
                 WHERE id = :id AND stock >= :available'
            );
            $decrement->execute([
                'quantity' => $quantity,
                'id' => $productId,
                'available' => $quantity,
            ]);

            if ($decrement->rowCount() === 0) {
                throw new RuntimeException('The product just went out of stock.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO orders (user_id, product_id, quantity, total_cents)
                 VALUES (:user_id, :product_id, :quantity, :total_cents)'
            );
            $insert->execute([
                'user_id' => $userId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'total_cents' => $totalCents,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }
}
