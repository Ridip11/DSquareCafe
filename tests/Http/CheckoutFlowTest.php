<?php
declare(strict_types=1);

namespace DSquare\Tests\Http;

final class CheckoutFlowTest extends WebTestCase
{
    /** Fictional customer. @return array<string,string> */
    private function customer(): array
    {
        return [
            'name' => 'Asha Test-Customer',
            'email' => 'asha@example.test',
            'phone' => '+977 1-5550100',
            'address' => 'Durbar Square Lane 7, Bhaktapur',
            'date' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'notes' => 'Demo order from the automated tests.',
            'payment' => 'simulated',
        ];
    }

    private function addToCart(int $productId, int $qty): array
    {
        $token = $this->token($this->get('product.php?product_id=' . $productId)['body']);
        return $this->post('cart.php', ['csrf_token' => $token, 'action' => 'add', 'product_id' => $productId, 'quantity' => $qty]);
    }

    public function testAddToCartWithoutCsrfTokenIsRefused(): void
    {
        $this->get('index.php');
        $r = $this->post('cart.php', ['action' => 'add', 'product_id' => 1, 'quantity' => 1]);
        self::assertSame(403, $r['status']);
        $r = $this->post('cart.php', ['csrf_token' => str_repeat('a', 64), 'action' => 'add', 'product_id' => 1, 'quantity' => 1]);
        self::assertSame(403, $r['status']);
        self::assertStringContainsString('You have no products added', $this->get('cart.php')['body']);
    }

    public function testFullCheckoutStoresTheOrderWithDatabasePrices(): void
    {
        self::assertSame(303, $this->addToCart(1, 3)['status']);   // Fresh Juice 9.55
        self::assertSame(303, $this->addToCart(16, 2)['status']);  // Mo:mo 8.50

        $cart = $this->get('cart.php')['body'];
        self::assertStringContainsString('$ 45.65', $cart);

        $checkout = $this->get('checkout.php')['body'];
        self::assertStringContainsString('Demo checkout', $checkout);
        preg_match('/name="checkout_nonce" value="([a-f0-9]+)"/', $checkout, $m);
        $form = $this->customer() + ['csrf_token' => $this->token($checkout), 'checkout_nonce' => $m[1]];
        // A tampered price field is simply ignored: prices come from the database.
        $form['price'] = '0.01';

        $r = $this->post('place_order.php', $form);
        self::assertSame(303, $r['status']);
        self::assertMatchesRegularExpression('#order\.php\?ref=[A-Z2-9]{12}$#', $r['headers']['location']);

        $confirmation = $this->get(ltrim(parse_url($r['headers']['location'], PHP_URL_PATH) . '?' . parse_url($r['headers']['location'], PHP_URL_QUERY), '/'));
        self::assertSame(200, $confirmation['status']);
        self::assertStringContainsString('$ 45.65', $confirmation['body']);

        $row = $this->db()->runQueryOne("SELECT * FROM orders WHERE CUSTOMER = 'Asha Test-Customer' ORDER BY ORDER_NUM DESC");
        self::assertSame('45.65', $row['ORDER_TOTAL']);
        self::assertSame('WAITING PAYMENT', $row['ORDER_STATUS']);

        // Replaying the same form does not create a second order.
        $replay = $this->post('place_order.php', $form);
        self::assertSame(303, $replay['status']);
        self::assertStringEndsWith('cart.php', $replay['headers']['location']);
        self::assertSame(1, (int) $this->db()->runQueryOne("SELECT COUNT(*) AS N FROM orders WHERE CUSTOMER = 'Asha Test-Customer'")['N']);

        // The cart is empty afterwards.
        self::assertStringContainsString('You have no products added', $this->get('cart.php')['body']);
    }

    public function testInvalidCheckoutIsSentBackWithErrors(): void
    {
        $this->addToCart(3, 1);
        $checkout = $this->get('checkout.php')['body'];
        preg_match('/name="checkout_nonce" value="([a-f0-9]+)"/', $checkout, $m);
        $form = ['email' => 'nope', 'csrf_token' => $this->token($checkout), 'checkout_nonce' => $m[1]] + $this->customer();
        $r = $this->post('place_order.php', $form);
        self::assertStringEndsWith('checkout.php', $r['headers']['location']);
        self::assertStringContainsString('Please enter a valid email address.', $this->get('checkout.php')['body']);
    }

    public function testOrdersAreOnlyVisibleToTheSessionThatPlacedThem(): void
    {
        $ref = $this->db()->runQueryOne('SELECT ORDER_REFERENCE FROM orders WHERE ORDER_REFERENCE IS NOT NULL LIMIT 1')['ORDER_REFERENCE'] ?? 'ABCDEFGHJKLM';
        $this->cookies = [];
        self::assertSame(404, $this->get('order.php?ref=' . $ref)['status']);
    }

    public function testCheckoutWithEmptyCartRedirects(): void
    {
        $r = $this->get('checkout.php');
        self::assertSame(303, $r['status']);
        self::assertStringEndsWith('cart.php', $r['headers']['location']);
    }

    public function testQuantityLimitsAreEnforcedServerSide(): void
    {
        $r = $this->addToCart(2, 500);
        self::assertStringContainsString('product.php?product_id=2', $r['headers']['location']);
        self::assertStringContainsString('You have no products added', $this->get('cart.php')['body']);
    }

    public function testGetRequestsCannotPlaceOrders(): void
    {
        self::assertSame(405, $this->get('place_order.php')['status']);
    }
}
