<?php

declare(strict_types=1);

namespace Tests\Model;

use App\Model\Product;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function testFormattedPriceRendersCentsAsDecimalCurrency(): void
    {
        $product = new Product(id: 1, name: 'USB-C Hub', priceCents: 3450, stock: 30);

        self::assertSame('34.50', $product->formattedPrice());
    }
}
