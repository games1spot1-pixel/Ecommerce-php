<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Model\Product;
use App\Repository\DatabaseRepository;
use App\Repository\OrderTransactionRepository;
use App\Service\OrderService;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\RecordingNotifier;

final class OrderServiceTest extends TestCase
{
    private PDO $pdo;

    private RecordingNotifier $notifier;

    private OrderService $service;

    protected function setUp(): void
    {
        // Real SQLite connection so the transaction logic itself is tested.
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, password_hash TEXT)');
        $this->pdo->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price_cents INTEGER, stock INTEGER)');
        $this->pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER, product_id INTEGER, quantity INTEGER, total_cents INTEGER)');
        $this->pdo->exec("INSERT INTO products (id, name, price_cents, stock) VALUES (1, 'Keyboard', 7990, 2)");

        $this->notifier = new RecordingNotifier();
        $this->service = new OrderService(
            new DatabaseRepository($this->pdo),
            new OrderTransactionRepository($this->pdo),
            $this->notifier,
        );
    }

    public function testPlaceOrderCommitsBothOrderRowAndStockDecrement(): void
    {
        $message = $this->service->placeOrder(userId: 7, productId: 1, quantity: 2);

        self::assertStringContainsString('order #1', $message);
        self::assertSame(0, $this->stockLeft());
        self::assertSame(15980, $this->totalOrderedCents());
        self::assertCount(1, $this->notifier->messages);
    }

    public function testPlaceOrderRollsBackWhenQuantityExceedsStock(): void
    {
        try {
            $this->service->placeOrder(userId: 7, productId: 1, quantity: 3);
            self::fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('stock', $exception->getMessage());
        }

        self::assertSame(2, $this->stockLeft(), 'Stock must be untouched after a failed order.');
        self::assertSame(0, $this->totalOrderedCents(), 'No order row may survive a rollback.');
    }

    public function testPlaceOrderRejectsUnknownProduct(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->placeOrder(userId: 7, productId: 999, quantity: 1);
    }

    public function testListProductsReturnsModels(): void
    {
        $products = $this->service->listProducts();

        self::assertCount(1, $products);
        self::assertInstanceOf(Product::class, $products[0]);
        self::assertSame('79.90', $products[0]->formattedPrice());
    }

    private function stockLeft(): int
    {
        return (int) $this->pdo->query('SELECT stock FROM products WHERE id = 1')->fetchColumn();
    }

    private function totalOrderedCents(): int
    {
        return (int) $this->pdo->query('SELECT COALESCE(SUM(total_cents), 0) FROM orders')->fetchColumn();
    }
}
