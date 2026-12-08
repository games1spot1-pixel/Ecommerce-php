<?php

declare(strict_types=1);

/**
 * Global layout. Every dynamic value is escaped via e() — an alias of
 * htmlspecialchars(..., ENT_QUOTES, 'UTF-8') defined in public/index.php.
 *
 * @var string $content   Pre-rendered page body (already escaped per-value).
 * @var string $csrfToken
 * @var array{message: string, isError: bool}|null $flash
 * @var bool $isLoggedIn
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mini Store</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        nav { display: flex; gap: 1rem; border-bottom: 1px solid #ddd; padding-bottom: .5rem; margin-bottom: 1.5rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #eee; }
        input, button { padding: .4rem .6rem; margin: .2rem 0; }
        .flash { padding: .6rem; margin-bottom: 1rem; border-radius: 4px; }
        .flash.ok { background: #e6f6e6; }
        .flash.error { background: #fdecea; }
        .muted { color: #777; }
    </style>
</head>
<body>
<nav>
    <a href="/"><strong>Mini Store</strong></a>
    <a href="/">Products</a>
    <?php if ($isLoggedIn): ?>
        <form method="post" action="/logout" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit">Log out</button>
        </form>
    <?php else: ?>
        <a href="/login">Log in</a>
        <a href="/register">Register</a>
    <?php endif; ?>
</nav>

<?php if ($flash !== null): ?>
    <div class="flash <?= $flash['isError'] ? 'error' : 'ok' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?= $content ?>

<footer class="muted"><p>Vanilla PHP assignment app — users, products, orders.</p></footer>
</body>
</html>
