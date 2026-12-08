<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Product;
use App\Repository\DatabaseRepository;
use App\Repository\OrderTransactionRepository;
use InvalidArgumentException;

/** Catalogue reads plus the atomic "place order" use case. */
final class OrderService
{
    private const MAX_QUANTITY = 99;

    public function __construct(
        private readonly DatabaseRepository $databaseRepository,
        private readonly OrderTransactionRepository $orderRepository,
        private readonly NotifierInterface $notifier,
    ) {
    }

    /** @return list<Product> */
    public function listProducts(): array
    {
        return $this->databaseRepository->allProducts();
    }

    /** @return non-empty-string Confirmation message with the order number. */
    public function placeOrder(int $userId, int $productId, int $quantity): string
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new InvalidArgumentException('Quantity must be between 1 and ' . self::MAX_QUANTITY . '.');
        }

        $product = $this->databaseRepository->findProductById($productId);

        if ($product === null) {
            throw new InvalidArgumentException('Unknown product.');
        }

        if ($product->stock < $quantity) {
            throw new InvalidArgumentException('Not enough stock left for this product.');
        }

        // Two writes (order row + stock decrement) commit atomically together.
        $orderId = $this->orderRepository->placeOrder($userId, $productId, $quantity, $product->priceCents * $quantity);
        $this->notifier->notify('Order placed: id=' . $orderId . ' user=' . $userId . ' total_cents=' . $product->priceCents * $quantity);

        return 'Thank you! Your order #' . $orderId . ' has been placed.';
    }
}
