<?php
/**
 * ORDER MANAGEMENT: list (NEW IN 2026 RESTORATION)
 * Reads the ORIGINAL Capstone II `orders` table.
 */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/admin.php';

use DSquare\OrderService;

$user = require_staff('orders.view');
$status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], OrderService::STATUSES, true) ? $_GET['status'] : null;
$list = $orders->list($status);
$counts = $orders->countsByStatus();

$title = 'Orders';
require dirname(__DIR__, 2) . '/templates/admin-header.php';
?>
<h1>Orders</h1>
<nav class="status-filter" aria-label="Filter by status">
    <a href="<?= e(url('admin/index.php')) ?>"<?= $status === null ? ' class="active"' : '' ?>>All (<?= array_sum($counts) ?>)</a>
    <?php foreach (OrderService::STATUSES as $s): ?>
        <a href="<?= e(url('admin/index.php?status=' . rawurlencode($s))) ?>"<?= $status === $s ? ' class="active"' : '' ?>><?= e(status_label($s)) ?> (<?= (int) $counts[$s] ?>)</a>
    <?php endforeach; ?>
</nav>
<?php if ($list === []): ?>
    <p class="admin-card">No orders yet.</p>
<?php else: ?>
<div class="table-wrap">
<table class="admin-table">
    <thead><tr><th scope="col">#</th><th scope="col">Reference</th><th scope="col">Placed</th><th scope="col">Customer</th><th scope="col">Delivery date</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
    <tbody>
    <?php foreach ($list as $o): ?>
        <tr>
            <td><a href="<?= e(url('admin/order.php?id=' . (int) $o['ORDER_NUM'])) ?>"><?= (int) $o['ORDER_NUM'] ?></a></td>
            <td><code><?= e($o['ORDER_REFERENCE'] ?? '-') ?></code></td>
            <td><?= e(substr((string) $o['ORDER_DATE'], 0, 16)) ?></td>
            <td><?= e($o['CUSTOMER']) ?></td>
            <td><?= e(substr((string) ($o['ORDER_REQUIRED_DATE'] ?? ''), 0, 10)) ?></td>
            <td><?= e(price($o['ORDER_TOTAL'])) ?></td>
            <td><span class="status status-<?= e(strtolower(str_replace(' ', '-', (string) $o['ORDER_STATUS']))) ?>"><?= e(status_label($o['ORDER_STATUS'])) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/templates/admin-footer.php';
