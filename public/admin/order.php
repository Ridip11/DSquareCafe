<?php
/** ORDER MANAGEMENT: detail and status changes (NEW IN 2026 RESTORATION). */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/admin.php';

use DSquare\AdminAuth;
use DSquare\OrderService;
use DSquare\Validator;

$user = require_staff('orders.view');
$id = Validator::positiveInt($_GET['id'] ?? ($_POST['id'] ?? null));
$order = $id === null ? null : $orders->find($id);
if ($order === null) {
    http_response_code(404);
    render('admin-error', ['title' => 'Order not found', 'message' => 'There is no order with that number.', 'user' => $user]);
    exit;
}

if (is_post()) {
    require_valid_post();
    $user = require_staff('orders.update');
    $new = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if ($new === 'CANCELLED' && !AdminAuth::roleCan($user['role'], 'orders.cancel')) {
        http_response_code(403);
        render('admin-error', ['title' => 'Not allowed', 'message' => 'Only a manager can cancel orders.', 'user' => $user]);
        exit;
    }
    if (in_array($new, OrderService::STATUSES, true) && $orders->updateStatus($id, $new)) {
        flash('success', "Order #$id is now " . status_label($new) . '.');
    } else {
        flash('error', 'That status change is not allowed.');
    }
    redirect('admin/order.php?id=' . $id);
}

$next = array_values(array_filter(
    OrderService::TRANSITIONS[$order['ORDER_STATUS']] ?? [],
    static fn (string $s) => $s !== 'CANCELLED' || AdminAuth::roleCan($user['role'], 'orders.cancel')
));

$title = 'Order #' . $id;
require dirname(__DIR__, 2) . '/templates/admin-header.php';
?>
<p><a href="<?= e(url('admin/index.php')) ?>">&#8249; All orders</a></p>
<h1>Order #<?= (int) $order['ORDER_NUM'] ?> <span class="status status-<?= e(strtolower(str_replace(' ', '-', (string) $order['ORDER_STATUS']))) ?>"><?= e(status_label($order['ORDER_STATUS'])) ?></span></h1>
<div class="admin-columns">
    <section class="admin-card">
        <h2>Customer</h2>
        <dl class="order-meta">
            <div><dt>Name</dt><dd><?= e($order['CUSTOMER']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($order['CUSTOMER_EMAIL'] ?? '') ?></dd></div>
            <div><dt>Phone</dt><dd><?= e($order['CUSTOMER_PHONE'] ?? '') ?></dd></div>
            <div><dt>Address</dt><dd><?= e($order['ORDER_SHIPPING_ADDRESS']) ?></dd></div>
            <div><dt>Delivery date</dt><dd><?= e(substr((string) ($order['ORDER_REQUIRED_DATE'] ?? ''), 0, 10)) ?></dd></div>
            <div><dt>Placed</dt><dd><?= e($order['ORDER_DATE']) ?></dd></div>
            <?php if (!empty($order['ORDER_SHIPPING_DATE'])): ?><div><dt>Delivered</dt><dd><?= e($order['ORDER_SHIPPING_DATE']) ?></dd></div><?php endif; ?>
            <?php if (!empty($order['ORDER_NOTES'])): ?><div><dt>Notes</dt><dd><?= nl2br(e($order['ORDER_NOTES'])) ?></dd></div><?php endif; ?>
        </dl>
    </section>
    <section class="admin-card">
        <h2>Change status</h2>
        <?php if ($next === []): ?>
            <p>This order is closed.</p>
        <?php else: ?>
            <form method="post" action="<?= e(url('admin/order.php?id=' . (int) $order['ORDER_NUM'])) ?>" class="status-form">
                <?= $csrf->field() ?>
                <?php foreach ($next as $s): ?>
                    <button type="submit" name="status" value="<?= e($s) ?>" class="btn-dark<?= $s === 'CANCELLED' ? ' btn-danger' : '' ?>">Mark as <?= e(status_label($s)) ?></button>
                <?php endforeach; ?>
            </form>
        <?php endif; ?>
    </section>
</div>
<section class="admin-card">
    <h2>Items</h2>
    <table class="admin-table">
        <thead><tr><th scope="col">Product</th><th scope="col">Qty</th><th scope="col">Unit price</th><th scope="col">Total</th></tr></thead>
        <tbody>
        <?php foreach ($order['items'] as $item): ?>
            <tr><td><?= e($item['PRODUCT_NAME']) ?></td><td><?= (int) $item['QUANTITY'] ?></td><td><?= e(price($item['UNIT_PRICE'])) ?></td><td><?= e(price($item['TOTAL_PRICE'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th scope="row" colspan="3">Order total</th><td><?= e(price($order['ORDER_TOTAL'])) ?></td></tr></tfoot>
    </table>
</section>
<?php require dirname(__DIR__, 2) . '/templates/admin-footer.php';
