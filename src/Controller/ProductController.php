<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\OrderService;
use InvalidArgumentException;

/** Shows the catalogue and handles the "place order" action. */
final class ProductController extends AbstractController
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(): void
    {
        $this->render('home', ['products' => $this->orderService->listProducts()]);
    }

    public function order(): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);

        if (!isset($_SESSION['user_id'])) {
            $this->flash('Please sign in first.', isError: true);
            $this->redirect('/login');
        }

        try {
            $message = $this->orderService->placeOrder(
                (int) $_SESSION['user_id'],
                (int) filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT) ?: 0,
                (int) filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT) ?: 0,
            );
            $this->flash($message);
        } catch (InvalidArgumentException $exception) {
            $this->flash($exception->getMessage(), isError: true);
        }

        $this->redirect('/');
    }

    /** @return list<string> */
    protected function allowedTemplates(): array
    {
        return ['home'];
    }
}
