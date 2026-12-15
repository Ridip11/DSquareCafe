<?php
/**
 * NEW IN 2026 RESTORATION. Adds FICTIONAL demo orders and a pending review
 * so the staff area has something to show. All names, emails (.test domain)
 * and phone numbers (555 range) are made up.
 *
 *   php bin/seed-demo.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/autoload.php';

use DSquare\ContentRepository;
use DSquare\DBController;
use DSquare\OrderService;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$config = require dirname(__DIR__) . '/config/config.php';
$db = new DBController($config['db']);
$orders = new OrderService($db);
$id = static fn (string $name): int => (int) ($db->runQueryOne('SELECT PRODUCT_ID FROM products WHERE PRODUCT_NAME = ?', 's', [$name])['PRODUCT_ID'] ?? 0);
$day = static fn (int $d): string => (new DateTimeImmutable("today +$d days"))->format('Y-m-d');

$demo = [
    [['Mo:mo (Dumplings)' => 2, 'Tea' => 2], ['Asha Demo-Customer', 'asha@example.test', '+977 1-5550101', 'Durbar Square Lane 7, Bhaktapur', $day(1), 'Extra achar please.'], ['PAID']],
    [['Sel Roti' => 4, 'Coffee' => 1], ['Bikash Sample', 'bikash@example.test', '+977 1-5550102', 'Taumadhi Square 2, Bhaktapur', $day(2), ''], []],
    [['Cakes' => 1, 'Fresh Juice' => 2], ['Maya Fictional', 'maya@example.test', '+977 1-5550103', 'Dattatreya Road 15, Bhaktapur', $day(0), 'Birthday candle if possible.'], ['PAID', 'SHIPPED']],
    [['Samosa' => 6], ['Rohan Placeholder', 'rohan@example.test', '+977 1-5550104', 'Suryamadhi 4, Bhaktapur', $day(3), ''], ['CANCELLED']],
];

foreach ($demo as [$items, $c, $statuses]) {
    $cart = [];
    foreach ($items as $name => $qty) {
        $cart[$id($name)] = $qty;
    }
    $o = $orders->placeOrder($cart, array_combine(['name', 'email', 'phone', 'address', 'date', 'notes'], $c));
    foreach ($statuses as $s) {
        $orders->updateStatus($o['order_num'], $s);
    }
    echo "Demo order #{$o['order_num']} ({$o['reference']}) for {$c[0]}\n";
}
(new ContentRepository($db))->submitReview(['name' => 'Sita Example', 'location' => 'Kathmandu', 'text' => 'The bara tasted just like home!', 'rating' => 5]);
echo "Added one pending review for moderation.\n";
