<?php

declare(strict_types=1);

namespace App\Model;

/** Immutable read model for a product in the catalogue. */
final readonly class Product
{
    public function __construct(
        public int $id,
        public string $name,
        /** Stored as an integer number of cents — never floats for money. */
        public int $priceCents,
        public int $stock,
    ) {
    }

    public function formattedPrice(): string
    {
        return number_format($this->priceCents / 100, 2);
    }
}
