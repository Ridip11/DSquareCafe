<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use DSquare\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testConvertsDecimalStringsToCents(): void
    {
        self::assertSame(955, Money::toCents('9.55'));
        self::assertSame(2500, Money::toCents('25.00'));
        self::assertSame(430, Money::toCents('4.3'));
        self::assertSame(7, Money::toCents('0.07'));
    }

    public function testRoundTrip(): void
    {
        self::assertSame('12.35', Money::toDecimal(Money::toCents('12.35')));
        self::assertSame('0.05', Money::toDecimal(5));
    }

    public function testFormatsLikeTheOriginalPages(): void
    {
        self::assertSame('$ 9.55', Money::format(955));
        self::assertSame('$ 1,234.50', Money::format(123450));
    }

    public function testRejectsGarbage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::toCents('-1.00');
    }
}
