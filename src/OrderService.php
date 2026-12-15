<?php
/**
 * NEW IN 2026 RESTORATION (legacy/place_order.php was an empty file).
 *
 * Writes into the ORIGINAL Capstone II tables `orders` and `order_items`.
 * All prices are read from the database inside the transaction: nothing
 * price-related is ever taken from the browser.
 */
declare(strict_types=1);

namespace DSquare;

final class OrderService
{
    public const STATUSES = ['WAITING PAYMENT', 'PAID', 'SHIPPED', 'CANCELLED'];

    /** Allowed status changes (from => [to...]). */
    public const TRANSITIONS = [
        'WAITING PAYMENT' => ['PAID', 'CANCELLED'],
        'PAID'            => ['SHIPPED', 'CANCELLED'],
        'SHIPPED'         => [],
        'CANCELLED'       => [],
    ];

    public function __construct(private DBController $db)
    {
    }

    /**
     * @param array<int,int> $items product_id => quantity (from the session cart)
     * @param array{name:string,email:string,phone:string,address:string,date:string,notes:string} $customer validated input
     * @return array{order_num:int, reference:string, total_cents:int}
     */
    public function placeOrder(array $items, array $customer): array
    {
        if ($items === []) {
            throw new OrderException('Your cart is empty.');
        }
        foreach ($items as $id => $qty) {
            if (!is_int($id) || $id < 1 || !is_int($qty) || $qty < 1 || $qty > Cart::MAX_QUANTITY) {
                throw new OrderException('Your cart contains an invalid item. Please review it and try again.');
            }
        }

        return $this->db->transaction(function (DBController $db) use ($items, $customer): array {
            $ids = array_keys($items);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            // Lock the product rows so a price change cannot slip in mid-checkout.
            $rows = $db->runQuery(
                "SELECT PRODUCT_ID, PRODUCT_NAME, PRODUCT_PRICE, PRODCUT_STATUS FROM products WHERE PRODUCT_ID IN ($placeholders) FOR UPDATE",
                str_repeat('i', count($ids)),
                $ids
            );
            $products = [];
            foreach ($rows as $row) {
                $products[(int) $row['PRODUCT_ID']] = $row;
            }

            $lines = [];
            $total = 0;
            foreach ($items as $id => $qty) {
                $p = $products[$id] ?? null;
                if ($p === null || $p['PRODCUT_STATUS'] !== 'ACTIVE') {
                    throw new OrderException('Some items in your cart are no longer available. Please review your cart.');
                }
                $unit = Money::toCents((string) $p['PRODUCT_PRICE']);
                $lineTotal = $unit * $qty;
                $total += $lineTotal;
                $lines[] = [$id, $qty, $unit, $lineTotal];
            }

            $reference = self::newReference();
            $orderNum = $db->insert(
                "INSERT INTO orders (ORDER_REFERENCE, CUSTOMER, CUSTOMER_EMAIL, CUSTOMER_PHONE, ORDER_SHIPPING_ADDRESS,
                                     ORDER_NOTES, ORDER_REQUIRED_DATE, ORDER_STATUS, ORDER_TOTAL)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'WAITING PAYMENT', ?)",
                'ssssssss',
                [
                    $reference,
                    $customer['name'],
                    $customer['email'],
                    $customer['phone'],
                    $customer['address'],
                    $customer['notes'] === '' ? null : $customer['notes'],
                    $customer['date'] . ' 12:00:00',
                    Money::toDecimal($total),
                ]
            );

            foreach ($lines as [$id, $qty, $unit, $lineTotal]) {
                $db->execute(
                    'INSERT INTO order_items (ORDER_NUM, PRODUCT, QUANTITY, UNIT_PRICE, TOTAL_PRICE) VALUES (?, ?, ?, ?, ?)',
                    'iiiss',
                    [$orderNum, $id, $qty, Money::toDecimal($unit), Money::toDecimal($lineTotal)]
                );
            }

            return ['order_num' => $orderNum, 'reference' => $reference, 'total_cents' => $total];
        });
    }

    /** @return array<string,mixed>|null order row with an 'items' key */
    public function findByReference(string $reference): ?array
    {
        if (!preg_match('/^[A-Z2-9]{12}$/', $reference)) {
            return null;
        }
        $order = $this->db->runQueryOne('SELECT * FROM orders WHERE ORDER_REFERENCE = ?', 's', [$reference]);
        return $order === null ? null : $this->withItems($order);
    }

    /** @return array<string,mixed>|null */
    public function find(int $orderNum): ?array
    {
        $order = $this->db->runQueryOne('SELECT * FROM orders WHERE ORDER_NUM = ?', 'i', [$orderNum]);
        return $order === null ? null : $this->withItems($order);
    }

    /** @return list<array<string,mixed>> */
    public function list(?string $status = null, int $limit = 100): array
    {
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            return $this->db->runQuery(
                'SELECT * FROM orders WHERE ORDER_STATUS = ? ORDER BY ORDER_DATE DESC, ORDER_NUM DESC LIMIT ?',
                'si',
                [$status, $limit]
            );
        }
        return $this->db->runQuery('SELECT * FROM orders ORDER BY ORDER_DATE DESC, ORDER_NUM DESC LIMIT ?', 'i', [$limit]);
    }

    /** @return array<string,int> */
    public function countsByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->runQuery('SELECT ORDER_STATUS, COUNT(*) AS N FROM orders GROUP BY ORDER_STATUS') as $row) {
            if ($row['ORDER_STATUS'] !== null) {
                $counts[$row['ORDER_STATUS']] = (int) $row['N'];
            }
        }
        return $counts;
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** Changes the status if the transition is allowed. Returns false otherwise. */
    public function updateStatus(int $orderNum, string $newStatus): bool
    {
        return $this->db->transaction(function (DBController $db) use ($orderNum, $newStatus): bool {
            $row = $db->runQueryOne('SELECT ORDER_STATUS FROM orders WHERE ORDER_NUM = ? FOR UPDATE', 'i', [$orderNum]);
            if ($row === null || !self::canTransition((string) $row['ORDER_STATUS'], $newStatus)) {
                return false;
            }
            $sql = $newStatus === 'SHIPPED'
                ? 'UPDATE orders SET ORDER_STATUS = ?, ORDER_SHIPPING_DATE = CURRENT_TIMESTAMP WHERE ORDER_NUM = ?'
                : 'UPDATE orders SET ORDER_STATUS = ? WHERE ORDER_NUM = ?';
            $db->execute($sql, 'si', [$newStatus, $orderNum]);
            return true;
        });
    }

    /** 12 characters, no look-alikes (0/O, 1/I). Unguessable, so it can appear in a URL. */
    public static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    /** @param array<string,mixed> $order @return array<string,mixed> */
    private function withItems(array $order): array
    {
        $order['items'] = $this->db->runQuery(
            'SELECT oi.PRODUCT, oi.QUANTITY, oi.UNIT_PRICE, oi.TOTAL_PRICE, p.PRODUCT_NAME, p.PRODUCT_IMG
             FROM order_items oi JOIN products p ON p.PRODUCT_ID = oi.PRODUCT
             WHERE oi.ORDER_NUM = ? ORDER BY p.PRODUCT_NAME',
            'i',
            [(int) $order['ORDER_NUM']]
        );
        return $order;
    }
}
