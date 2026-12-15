<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use DSquare\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private \DateTimeImmutable $today;

    protected function setUp(): void
    {
        $this->today = new \DateTimeImmutable('2026-12-15');
    }

    /** Fictional customer used across the tests. @return array<string,string> */
    private function valid(): array
    {
        return [
            'name' => 'Asha Test-Customer',
            'email' => 'asha@example.test',
            'phone' => '+977 1-5550100',
            'address' => 'Durbar Square Lane 7, Bhaktapur',
            'date' => '2026-12-18',
            'notes' => "Less spicy please.\nRing the bell.",
        ];
    }

    #[DataProvider('ids')]
    public function testPositiveInt(mixed $input, ?int $expected): void
    {
        self::assertSame($expected, Validator::positiveInt($input));
    }

    /** @return array<string,array{mixed,?int}> */
    public static function ids(): array
    {
        return [
            'plain'           => ['12', 12],
            'int'             => [7, 7],
            'spaces'          => [' 3 ', 3],
            'zero'            => ['0', null],
            'negative'        => ['-1', null],
            'sql injection'   => ["1' OR '1'='1", null],
            'union'           => ['1 UNION SELECT 1', null],
            'float'           => ['1.5', null],
            'hex'             => ['0x10', null],
            'array'           => [['1'], null],
            'null'            => [null, null],
            'leading zero'    => ['012', null],
            'huge'            => ['99999999999', null],
        ];
    }

    public function testPositiveIntRespectsMax(): void
    {
        self::assertSame(50, Validator::positiveInt('50', 50));
        self::assertNull(Validator::positiveInt('51', 50));
    }

    public function testTextStripsControlCharactersAndTrims(): void
    {
        self::assertSame('Hello World', Validator::text("  Hello\x00\n  World ", 50));
        self::assertSame('abc', Validator::text('abcdef', 3));
        self::assertSame('', Validator::text(['x'], 10));
    }

    public function testValidCheckoutPasses(): void
    {
        $r = Validator::checkout($this->valid(), $this->today);
        self::assertSame([], $r['errors']);
        self::assertSame("Less spicy please.\nRing the bell.", $r['data']['notes']);
    }

    /** @return array<string,array{string,string,string}> */
    public static function badCheckout(): array
    {
        return [
            'empty name'      => ['name', '', 'name'],
            'script in name'  => ['name', '<script>alert(1)</script>', 'name'],
            'bad email'       => ['email', 'not-an-email', 'email'],
            'short phone'     => ['phone', '123', 'phone'],
            'letters phone'   => ['phone', 'call me maybe', 'phone'],
            'short address'   => ['address', 'x', 'address'],
            'past date'       => ['date', '2026-12-14', 'date'],
            'too far'         => ['date', '2027-02-01', 'date'],
            'bad date'        => ['date', '2026-02-30', 'date'],
            'wrong format'    => ['date', '18/12/2026', 'date'],
        ];
    }

    #[DataProvider('badCheckout')]
    public function testInvalidCheckoutFields(string $field, string $value, string $errorKey): void
    {
        $input = $this->valid();
        $input[$field] = $value;
        $r = Validator::checkout($input, $this->today);
        self::assertArrayHasKey($errorKey, $r['errors']);
    }

    public function testCheckoutIgnoresNonStringInput(): void
    {
        $r = Validator::checkout(['name' => ['array'], 'email' => 5], $this->today);
        self::assertArrayHasKey('name', $r['errors']);
        self::assertArrayHasKey('email', $r['errors']);
    }

    public function testTodayIsAllowed(): void
    {
        $input = $this->valid();
        $input['date'] = '2026-12-15';
        self::assertSame([], Validator::checkout($input, $this->today)['errors']);
    }

    public function testReviewValidation(): void
    {
        $ok = Validator::review(['name' => 'Bikash Demo', 'text' => 'Lovely sel roti!', 'rating' => '5']);
        self::assertSame([], $ok['errors']);
        self::assertSame(5, $ok['data']['rating']);

        $bad = Validator::review(['name' => '', 'text' => '', 'rating' => '9']);
        self::assertArrayHasKey('name', $bad['errors']);
        self::assertArrayHasKey('text', $bad['errors']);
        self::assertArrayHasKey('rating', $bad['errors']);
    }
}
