<?php

declare(strict_types=1);

/**
 * Product catalogue + order forms.
 *
 * @var list<App\Model\Product> $products
 * @var bool   $isLoggedIn
 * @var string $csrfToken CSRF token injected by AbstractController::render().
 */
?>
<h1>Products</h1>

<table>
    <thead>
        <tr><th>Name</th><th>Price</th><th>Stock</th><th>Order</th></tr>
    </thead>
    <tbody>
    <?php foreach ($products as $product): ?>
        <tr>
            <td><?= e($product->name) ?></td>
            <td>$<?= e($product->formattedPrice()) ?></td>
            <td><?= e($product->stock) ?></td>
            <td>
                <?php if ($isLoggedIn && $product->stock > 0): ?>
                    <form method="post" action="/order" style="display:flex;gap:.3rem;align-items:center">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="product_id" value="<?= e($product->id) ?>">
                        <input type="number" name="quantity" min="1" max="<?= e($product->stock) ?>" value="1" required>
                        <button type="submit">Buy</button>
                    </form>
                <?php elseif (!$isLoggedIn): ?>
                    <span class="muted">Log in to buy</span>
                <?php else: ?>
                    <span class="muted">Sold out</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
