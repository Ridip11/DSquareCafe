<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use DSquare\Cart;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    /** @var array<string,mixed> */
    private array $session = [];

    private function cart(): Cart
    {
        return new Cart($this->session);
    }

    /** @return array<int,array<string,mixed>> */
    private function catalog(): array
    {
        return [
            1  => ['PRODUCT_ID' => 1, 'PRODUCT_NAME' => 'Fresh Juice', 'PRODUCT_PRICE' => '9.55', 'PRODCUT_STATUS' => 'ACTIVE'],
            4  => ['PRODUCT_ID' => 4, 'PRODUCT_NAME' => 'Coffee', 'PRODUCT_PRICE' => '4.31', 'PRODCUT_STATUS' => 'ACTIVE'],
            9  => ['PRODUCT_ID' => 9, 'PRODUCT_NAME' => 'Brown Coffee', 'PRODUCT_PRICE' => '8.99', 'PRODCUT_STATUS' => 'DISCONTINUED'],
        ];
    }

    public function testStartsEmpty(): void
    {
        self::assertTrue($this->cart()->isEmpty());
        self::assertSame(0, $this->cart()->count());
    }

    public function testAddingTheSameProductMergesQuantities(): void
    {
        $cart = $this->cart();
        $cart->add(1, 2);
        $cart->add(1, 3);
        self::assertSame([1 => 5], $cart->items());
        self::assertSame(5, $cart->count());
    }

    public function testQuantityIsCappedAtTheMaximum(): void
    {
        $cart = $this->cart();
        $cart->add(1, 40);
        $cart->add(1, 40);
        self::assertSame(Cart::MAX_QUANTITY, $cart->items()[1]);
        $cart->set(1, 999);
        self::assertSame(Cart::MAX_QUANTITY, $cart->items()[1]);
    }

    public function testSetToZeroRemovesTheLine(): void
    {
        $cart = $this->cart();
        $cart->add(4, 1);
        $cart->set(4, 0);
        self::assertTrue($cart->isEmpty());
    }

    public function testSetDoesNotAddUnknownLines(): void
    {
        $cart = $this->cart();
        $cart->set(4, 3);
        self::assertTrue($cart->isEmpty());
    }

    public function testRemoveAndClear(): void
    {
        $cart = $this->cart();
        $cart->add(1, 1);
        $cart->add(4, 1);
        $cart->remove(1);
        self::assertSame([4 => 1], $cart->items());
        $cart->clear();
        self::assertTrue($cart->isEmpty());
    }

    public function testRejectsInvalidInput(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cart()->add(1, 0);
    }

    public function testRejectsInvalidProductId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cart()->add(-3, 1);
    }

    public function testLineLimit(): void
    {
        $cart = $this->cart();
        for ($i = 1; $i <= Cart::MAX_LINES; $i++) {
            self::assertTrue($cart->add($i, 1));
        }
        self::assertFalse($cart->add(Cart::MAX_LINES + 1, 1));
        self::assertTrue($cart->add(1, 1), 'existing lines can still grow');
    }

    public function testSummaryUsesCatalogPricesInCents(): void
    {
        $cart = $this->cart();
        $cart->add(1, 3);   // 3 x 9.55 = 28.65
        $cart->add(4, 2);   // 2 x 4.31 = 8.62
        $summary = $cart->summarize($this->catalog());

        self::assertSame(3727, $summary['subtotal_cents']);
        self::assertSame(2865, $summary['lines'][0]['line_cents']);
        self::assertSame(862, $summary['lines'][1]['line_cents']);
        self::assertSame([], $summary['removed']);
    }

    public function testFloatPitfallsAreAvoided(): void
    {
        $cart = $this->cart();
        $cart->add(1, 3);
        // 9.55 * 3 in floating point is 28.650000000000002
        self::assertSame('28.65', \DSquare\Money::toDecimal($cart->summarize($this->catalog())['subtotal_cents']));
    }

    public function testDiscontinuedAndMissingProductsAreDropped(): void
    {
        $cart = $this->cart();
        $cart->add(9, 1);   // discontinued
        $cart->add(77, 1);  // does not exist
        $cart->add(4, 1);
        $summary = $cart->summarize($this->catalog());

        self::assertSame([9, 77], $summary['removed']);
        self::assertSame(431, $summary['subtotal_cents']);
        self::assertSame([4 => 1], $cart->items());
    }

    public function testCartIsStoredInTheGivenSessionArray(): void
    {
        $this->cart()->add(4, 2);
        self::assertSame([4 => 2], $this->session['cart']);
    }
}
