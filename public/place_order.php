<?php
/**
 * PLACE ORDER
 * legacy/place_order.php exists in the 2023 project but is EMPTY (0 bytes):
 * order placement was planned and never written. COMPLETED IN 2026.
 *
 * Validates the form, then OrderService::placeOrder() writes `orders` and
 * `order_items` in ONE transaction using prices read from the database.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\OrderException;
use DSquare\Validator;

require_valid_post();

$nonce = $_SESSION['checkout_nonce'] ?? null;
if (!is_string($nonce) || !is_string($_POST['checkout_nonce'] ?? null) || !hash_equals($nonce, $_POST['checkout_nonce'])) {
    flash('error', 'This order form was already submitted or has expired. Please check your cart.');
    redirect('cart.php');
}
unset($_SESSION['checkout_nonce']);

$result = Validator::checkout($_POST, new DateTimeImmutable('today'));
if ($result['errors'] !== []) {
    $_SESSION['checkout_form'] = $result;
    redirect('checkout.php');
}

try {
    $order = $orders->placeOrder($cart->items(), $result['data']);
} catch (OrderException $e) {
    flash('error', $e->getMessage());
    redirect('cart.php');
}

$cart->clear();
session_regenerate_id(true);
$mine = $_SESSION['my_orders'] ?? [];
$mine[] = $order['reference'];
$_SESSION['my_orders'] = array_slice($mine, -10);

redirect('order.php?ref=' . $order['reference']);
