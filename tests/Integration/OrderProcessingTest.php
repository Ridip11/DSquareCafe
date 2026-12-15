<?php
declare(strict_types=1);

namespace DSquare\Tests\Integration;

use DSquare\OrderException;
use DSquare\OrderService;

final class OrderProcessingTest extends DatabaseTestCase
{
    public function testPlacesAnOrderWithServerSidePrices(): void
    {
        $juice = $this->productId('Fresh Juice');   // 9.55
        $momo = $this->productId('Mo:mo (Dumplings)'); // 8.50
        $result = (new OrderService($this->db))->placeOrder([$juice => 3, $momo => 2], $this->customer());

        self::assertSame(4565, $result['total_cents']); // 28.65 + 17.00
        $order = (new OrderService($this->db))->findByReference($result['reference']);
        self::assertSame('WAITING PAYMENT', $order['ORDER_STATUS']);
        self::assertSame('45.65', $order['ORDER_TOTAL']);
        self::assertSame('Asha Test-Customer', $order['CUSTOMER']);
        self::assertCount(2, $order['items']);
        $byName = array_column($order['items'], null, 'PRODUCT_NAME');
        self::assertSame('9.55', $byName['Fresh Juice']['UNIT_PRICE']);
        self::assertSame('28.65', $byName['Fresh Juice']['TOTAL_PRICE']);
    }

    public function testCurrentDatabasePriceWinsOverAnythingElse(): void
    {
        $tea = $this->productId('Tea');
        $this->db->execute('UPDATE products SET PRODUCT_PRICE = 1.00 WHERE PRODUCT_ID = ?', 'i', [$tea]);
        $result = (new OrderService($this->db))->placeOrder([$tea => 2], $this->customer());
        self::assertSame(200, $result['total_cents']);
    }

    public function testRollsBackCompletelyWhenAnItemIsUnavailable(): void
    {
        $tea = $this->productId('Tea');
        $wine = $this->productId('Wine');
        $this->db->execute("UPDATE products SET PRODCUT_STATUS = 'DISCONTINUED' WHERE PRODUCT_ID = ?", 'i', [$wine]);
        try {
            (new OrderService($this->db))->placeOrder([$tea => 1, $wine => 1], $this->customer());
            self::fail('Expected OrderException');
        } catch (OrderException) {
            self::assertSame(0, $this->rowCount('orders'));
            self::assertSame(0, $this->rowCount('order_items'));
        }
    }

    public function testRollsBackWhenAnInsertFailsHalfway(): void
    {
        $tea = $this->productId('Tea');
        // Force the second statement inside the transaction to fail.
        $this->admin->query('ALTER TABLE order_items ADD CONSTRAINT test_fail_chk CHECK (QUANTITY < 0)');
        try {
            (new OrderService($this->db))->placeOrder([$tea => 1], $this->customer());
            self::fail('Expected a database error');
        } catch (\mysqli_sql_exception) {
            self::assertSame(0, $this->rowCount('orders'), 'the orders row must be rolled back too');
        }
    }

    public function testRejectsEmptyAndInvalidCarts(): void
    {
        $service = new OrderService($this->db);
        foreach ([[], [1 => 0], [1 => 51], [0 => 1], [99999 => 1]] as $items) {
            try {
                $service->placeOrder($items, $this->customer());
                self::fail('Expected OrderException for ' . json_encode($items));
            } catch (OrderException) {
                self::assertSame(0, $this->rowCount('orders'));
            }
        }
    }

    public function testStatusWorkflow(): void
    {
        $service = new OrderService($this->db);
        $num = $service->placeOrder([$this->productId('Tea') => 1], $this->customer())['order_num'];

        self::assertFalse($service->updateStatus($num, 'SHIPPED'), 'must be paid first');
        self::assertTrue($service->updateStatus($num, 'PAID'));
        self::assertTrue($service->updateStatus($num, 'SHIPPED'));
        self::assertNotNull($service->find($num)['ORDER_SHIPPING_DATE']);
        self::assertFalse($service->updateStatus($num, 'CANCELLED'), 'delivered orders are closed');
        self::assertFalse($service->updateStatus(424242, 'PAID'));
        self::assertSame(['WAITING PAYMENT' => 0, 'PAID' => 0, 'SHIPPED' => 1, 'CANCELLED' => 0], $service->countsByStatus());
    }

    public function testReferenceLookupRejectsMalformedInput(): void
    {
        $service = new OrderService($this->db);
        self::assertNull($service->findByReference("' OR 1=1 --"));
        self::assertNull($service->findByReference('ABCDEFGHJKLM'));
    }
}
