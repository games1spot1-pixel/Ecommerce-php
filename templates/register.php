<?php

declare(strict_types=1);

/** Registration form (server-side validation happens in AuthService). */

/** @var string $csrfToken CSRF token injected by AbstractController::render(). */
?>
<h1>Create an account</h1>
<form method="post" action="/register">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <label>Email<br>
        <input type="email" name="email" required maxlength="254">
    </label><br>
    <label>Password (min. 8 characters)<br>
        <input type="password" name="password" minlength="8" required>
    </label><br>
    <button type="submit">Register</button>
</form>
