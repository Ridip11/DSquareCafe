<?php
declare(strict_types=1);

namespace DSquare\Tests\Unit;

use DSquare\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    public function testTokenIsStableWithinASession(): void
    {
        $session = [];
        $csrf = new Csrf($session);
        $token = $csrf->token();
        self::assertSame(64, strlen($token));
        self::assertSame($token, $csrf->token());
    }

    public function testVerifyAcceptsOnlyTheSessionToken(): void
    {
        $session = [];
        $csrf = new Csrf($session);
        $token = $csrf->token();
        self::assertTrue($csrf->verify($token));
        self::assertFalse($csrf->verify('wrong'));
        self::assertFalse($csrf->verify(''));
        self::assertFalse($csrf->verify(null));
        self::assertFalse($csrf->verify([$token]));
    }

    public function testNoTokenInSessionMeansNothingVerifies(): void
    {
        $session = [];
        $csrf = new Csrf($session);
        self::assertFalse($csrf->verify(''));
        self::assertFalse($csrf->verify('anything'));
    }

    public function testTokensDifferBetweenSessions(): void
    {
        $a = [];
        $b = [];
        self::assertNotSame((new Csrf($a))->token(), (new Csrf($b))->token());
        self::assertFalse((new Csrf($b))->verify((new Csrf($a))->token()));
    }

    public function testRotateInvalidatesTheOldToken(): void
    {
        $session = [];
        $csrf = new Csrf($session);
        $old = $csrf->token();
        $csrf->rotate();
        self::assertFalse($csrf->verify($old));
        self::assertTrue($csrf->verify($csrf->token()));
    }

    public function testFieldIsEscapedHiddenInput(): void
    {
        $session = [];
        $field = (new Csrf($session))->field();
        self::assertStringStartsWith('<input type="hidden" name="csrf_token" value="', $field);
    }
}
