<?php
/**
 * ORDER CONFIRMATION (NEW IN 2026 RESTORATION)
 * Only the browser session that placed an order can see it (authorization
 * check), so customer details are never exposed by guessing a URL.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$ref = is_string($_GET['ref'] ?? null) ? strtoupper($_GET['ref']) : '';
$mine = $_SESSION['my_orders'] ?? [];
$order = in_array($ref, $mine, true) ? $orders->findByReference($ref) : null;

if ($order === null) {
    http_response_code(404);
    render('error', ['title' => 'Order Not Found', 'message' => 'We could not find that order in this browser session.']);
    exit;
}

$title  = 'Thank You';
$active = '';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="tiny-tron page-top">
    <div class="tron-content">
        <h1>Thank You!</h1>
        <p>Your order reference is <strong class="order-ref"><?= e($order['ORDER_REFERENCE']) ?></strong></p>
    </div>
</section>
<div class="demo-banner" role="note"><strong>Demo order.</strong> Nothing was charged and nothing will be delivered.</div>
<section class="confirmation">
    <dl class="order-meta">
        <div><dt>Status</dt><dd><?= e(status_label($order['ORDER_STATUS'])) ?></dd></div>
        <div><dt>Name</dt><dd><?= e($order['CUSTOMER']) ?></dd></div>
        <div><dt>Deliver to</dt><dd><?= e($order['ORDER_SHIPPING_ADDRESS']) ?></dd></div>
        <div><dt>Delivery date</dt><dd><?= e(substr((string) $order['ORDER_REQUIRED_DATE'], 0, 10)) ?></dd></div>
    </dl>
    <table class="order-table">
        <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Price</th><th scope="col">Total</th></tr></thead>
        <tbody>
        <?php foreach ($order['items'] as $item): ?>
            <tr>
                <td><?= e($item['PRODUCT_NAME']) ?></td>
                <td><?= (int) $item['QUANTITY'] ?></td>
                <td><?= e(price($item['UNIT_PRICE'])) ?></td>
                <td><?= e(price($item['TOTAL_PRICE'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row" colspan="3">Total</th><td><?= e(price($order['ORDER_TOTAL'])) ?></td></tr></tfoot>
    </table>
    <p class="center"><a class="btn-dark" href="<?= e(url('menu.php')) ?>">Back To The Menu</a></p>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
