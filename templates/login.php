<?php

declare(strict_types=1);

/** Login form. */

/** @var string $csrfToken CSRF token injected by AbstractController::render(). */
?>
<h1>Log in</h1>
<form method="post" action="/login">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <label>Email<br>
        <input type="email" name="email" required maxlength="254">
    </label><br>
    <label>Password<br>
        <input type="password" name="password" required>
    </label><br>
    <button type="submit">Log in</button>
</form>
<p><a href="/register">No account yet? Register</a></p>
