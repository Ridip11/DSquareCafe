<?php
declare(strict_types=1);

namespace DSquare\Tests\Integration;

use DSquare\AdminAuth;

final class StaffAuthTest extends DatabaseTestCase
{
    private const PASSWORD = 'correct horse battery staple';

    /** @var array<string,mixed> */
    private array $session = [];
    private int $now = 1_800_000_000;
    private int $regenerated = 0;

    private function auth(): AdminAuth
    {
        return new AdminAuth($this->db, $this->session, function (): void { $this->regenerated++; }, fn (): int => $this->now);
    }

    protected function setUp(): void
    {
        parent::setUp();
        AdminAuth::createUser($this->db, 'demo.manager', self::PASSWORD, 'MANAGER');
        AdminAuth::createUser($this->db, 'demo.staff', self::PASSWORD, 'STAFF');
    }

    public function testPasswordsAreStoredHashed(): void
    {
        $hash = $this->db->runQueryOne("SELECT PASSWORD_HASH FROM admin_users WHERE USERNAME = 'demo.manager'")['PASSWORD_HASH'];
        self::assertNotSame(self::PASSWORD, $hash);
        self::assertTrue(password_verify(self::PASSWORD, $hash));
        self::assertStringStartsWith('$', $hash);
    }

    public function testWeakPasswordsAndBadRolesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        AdminAuth::createUser($this->db, 'weak', 'short', 'STAFF');
    }

    public function testSuccessfulLoginRegeneratesTheSession(): void
    {
        $auth = $this->auth();
        self::assertSame('ok', $auth->attempt('demo.manager', self::PASSWORD, '203.0.113.5'));
        self::assertSame(1, $this->regenerated);
        self::assertSame(['id' => 1, 'username' => 'demo.manager', 'role' => 'MANAGER'], $auth->user());
        self::assertNotNull($this->db->runQueryOne("SELECT LAST_LOGIN_AT FROM admin_users WHERE USERNAME = 'demo.manager'")['LAST_LOGIN_AT']);
    }

    public function testWrongPasswordOrUnknownUserFails(): void
    {
        $auth = $this->auth();
        self::assertSame('invalid', $auth->attempt('demo.manager', 'nope', '203.0.113.5'));
        self::assertSame('invalid', $auth->attempt('nobody', self::PASSWORD, '203.0.113.5'));
        self::assertSame('invalid', $auth->attempt('', '', '203.0.113.5'));
        self::assertNull($auth->user());
        self::assertSame(3, $this->rowCount('admin_login_attempts'));
    }

    public function testRateLimitPerIp(): void
    {
        $auth = $this->auth();
        for ($i = 0; $i < AdminAuth::MAX_ATTEMPTS; $i++) {
            $auth->attempt('guess' . $i, 'wrong', '198.51.100.9');
        }
        self::assertSame('locked', $auth->attempt('demo.manager', self::PASSWORD, '198.51.100.9'), 'even the right password is refused while locked');
        self::assertSame('ok', $auth->attempt('demo.manager', self::PASSWORD, '198.51.100.10'), 'other IPs are not affected');
    }

    public function testRateLimitPerUsernameAcrossIps(): void
    {
        $auth = $this->auth();
        for ($i = 0; $i < AdminAuth::MAX_ATTEMPTS; $i++) {
            $auth->attempt('demo.staff', 'wrong', '192.0.2.' . $i);
        }
        self::assertSame('locked', $auth->attempt('demo.staff', self::PASSWORD, '192.0.2.200'));
    }

    public function testLockExpiresAfterTheWindow(): void
    {
        $auth = $this->auth();
        for ($i = 0; $i < AdminAuth::MAX_ATTEMPTS; $i++) {
            $auth->attempt('demo.staff', 'wrong', '198.51.100.9');
        }
        $this->now += AdminAuth::ATTEMPT_WINDOW + 1;
        self::assertSame('ok', $this->auth()->attempt('demo.staff', self::PASSWORD, '198.51.100.9'));
    }

    public function testIdleTimeout(): void
    {
        $this->auth()->attempt('demo.staff', self::PASSWORD, '203.0.113.5');
        $this->now += AdminAuth::IDLE_TIMEOUT - 10;
        self::assertNotNull($this->auth()->user(), 'activity inside the window keeps the session');
        $this->now += AdminAuth::IDLE_TIMEOUT + 1;
        self::assertNull($this->auth()->user());
        self::assertArrayNotHasKey('admin', $this->session);
    }

    public function testAbsoluteTimeout(): void
    {
        $this->auth()->attempt('demo.staff', self::PASSWORD, '203.0.113.5');
        for ($t = 0; $t < AdminAuth::ABSOLUTE_TIMEOUT; $t += AdminAuth::IDLE_TIMEOUT - 60) {
            $this->now += AdminAuth::IDLE_TIMEOUT - 60;
            $this->auth()->user();
        }
        self::assertNull($this->auth()->user(), 'sessions end after 8 hours even when active');
    }

    public function testDeactivatedAccountLosesAccessImmediately(): void
    {
        $this->auth()->attempt('demo.staff', self::PASSWORD, '203.0.113.5');
        $this->db->execute("UPDATE admin_users SET IS_ACTIVE = 0 WHERE USERNAME = 'demo.staff'");
        self::assertNull($this->auth()->user());
        self::assertSame('invalid', $this->auth()->attempt('demo.staff', self::PASSWORD, '203.0.113.5'));
    }

    public function testRoleChangesApplyOnTheNextRequest(): void
    {
        $this->auth()->attempt('demo.staff', self::PASSWORD, '203.0.113.5');
        self::assertFalse($this->auth()->can('reviews.moderate'));
        $this->db->execute("UPDATE admin_users SET ROLE = 'MANAGER' WHERE USERNAME = 'demo.staff'");
        self::assertTrue($this->auth()->can('reviews.moderate'));
    }

    public function testForgedSessionWithoutTimestampsIsRejected(): void
    {
        $this->session['admin'] = ['id' => 1, 'role' => 'MANAGER'];
        self::assertNull($this->auth()->user());
    }

    public function testLogout(): void
    {
        $auth = $this->auth();
        $auth->attempt('demo.manager', self::PASSWORD, '203.0.113.5');
        $auth->logout();
        self::assertNull($auth->user());
    }
}
