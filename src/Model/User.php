<?php

declare(strict_types=1);

namespace App\Model;

/** Immutable read model for a registered customer. */
final readonly class User
{
    public function __construct(
        public int $id,
        public string $email,
        public string $passwordHash,
    ) {
    }
}
