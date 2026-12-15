<?php
declare(strict_types=1);

namespace DSquare\Tests\Http;

use DSquare\AdminAuth;
use DSquare\OrderService;

final class StaffAreaTest extends WebTestCase
{
    private const PASSWORD = 'demo-password-for-tests';
    private static bool $seeded = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!self::$seeded) {
            AdminAuth::createUser($this->db(), 'http.manager', self::PASSWORD, 'MANAGER');
            AdminAuth::createUser($this->db(), 'http.staff', self::PASSWORD, 'STAFF');
            self::$seeded = true;
        }
    }

    private function login(string $user): void
    {
        $page = $this->get('admin/login.php');
        $r = $this->post('admin/login.php', ['csrf_token' => $this->token($page['body']), 'username' => $user, 'password' => self::PASSWORD]);
        self::assertSame(303, $r['status'], 'login redirects');
        self::assertStringEndsWith('admin/index.php', $r['headers']['location']);
    }

    private function demoOrder(): int
    {
        return (new OrderService($this->db()))->placeOrder([3 => 2], [
            'name' => 'Bikash Demo', 'email' => 'bikash@example.test', 'phone' => '+977 1-5550199',
            'address' => 'Taumadhi Square 2, Bhaktapur', 'date' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'), 'notes' => '',
        ])['order_num'];
    }

    public function testAdminPagesRequireLogin(): void
    {
        foreach (['admin/index.php', 'admin/order.php?id=1', 'admin/reviews.php'] as $path) {
            $r = $this->get($path);
            self::assertSame(303, $r['status'], $path);
            self::assertStringEndsWith('admin/login.php', $r['headers']['location']);
        }
    }

    public function testLoginNeedsCsrfToken(): void
    {
        $this->get('admin/login.php');
        $r = $this->post('admin/login.php', ['username' => 'http.manager', 'password' => self::PASSWORD]);
        self::assertSame(403, $r['status']);
    }

    public function testSessionIdChangesOnLogin(): void
    {
        $this->get('admin/login.php');
        $before = $this->cookies['DSQUARESESSID'] ?? '';
        $this->login('http.staff');
        self::assertNotSame($before, $this->cookies['DSQUARESESSID']);
    }

    public function testStaffCanUpdateButNotCancelOrModerate(): void
    {
        $num = $this->demoOrder();
        $this->login('http.staff');

        $page = $this->get('admin/order.php?id=' . $num);
        self::assertSame(200, $page['status']);
        self::assertStringContainsString('Bikash Demo', $page['body']);
        self::assertStringNotContainsString('Mark as Cancelled', $page['body']);

        $token = $this->token($page['body']);
        self::assertSame(403, $this->post('admin/order.php?id=' . $num, ['csrf_token' => $token, 'status' => 'CANCELLED'])['status']);
        self::assertSame(303, $this->post('admin/order.php?id=' . $num, ['csrf_token' => $token, 'status' => 'PAID'])['status']);
        self::assertSame('PAID', $this->db()->runQueryOne('SELECT ORDER_STATUS FROM orders WHERE ORDER_NUM = ?', 'i', [$num])['ORDER_STATUS']);

        self::assertSame(403, $this->get('admin/reviews.php')['status']);
    }

    public function testManagerCanCancelAndModerate(): void
    {
        $num = $this->demoOrder();
        $this->login('http.manager');
        $page = $this->get('admin/order.php?id=' . $num);
        $r = $this->post('admin/order.php?id=' . $num, ['csrf_token' => $this->token($page['body']), 'status' => 'CANCELLED']);
        self::assertSame(303, $r['status']);
        self::assertSame('CANCELLED', $this->db()->runQueryOne('SELECT ORDER_STATUS FROM orders WHERE ORDER_NUM = ?', 'i', [$num])['ORDER_STATUS']);
        self::assertSame(200, $this->get('admin/reviews.php')['status']);
    }

    public function testStatusChangeWithoutCsrfIsRefused(): void
    {
        $num = $this->demoOrder();
        $this->login('http.manager');
        self::assertSame(403, $this->post('admin/order.php?id=' . $num, ['status' => 'PAID'])['status']);
        self::assertSame('WAITING PAYMENT', $this->db()->runQueryOne('SELECT ORDER_STATUS FROM orders WHERE ORDER_NUM = ?', 'i', [$num])['ORDER_STATUS']);
    }

    public function testLogoutIsPostOnly(): void
    {
        $this->login('http.manager');
        self::assertSame(405, $this->get('admin/logout.php')['status']);
        $page = $this->get('admin/index.php');
        $r = $this->post('admin/logout.php', ['csrf_token' => $this->token($page['body'])]);
        self::assertSame(303, $r['status']);
        self::assertSame(303, $this->get('admin/index.php')['status']);
    }

    public function testWrongPasswordShowsGenericMessage(): void
    {
        $page = $this->get('admin/login.php');
        $r = $this->post('admin/login.php', ['csrf_token' => $this->token($page['body']), 'username' => 'http.manager', 'password' => 'wrong']);
        self::assertSame(200, $r['status']);
        self::assertStringContainsString('Wrong username or password.', $r['body']);
    }
}
