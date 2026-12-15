<?php
/**
 * CHECKOUT (NEW IN 2026 RESTORATION)
 * The 2023 cart had a Checkout button with nothing behind it.
 * This is a SIMULATED checkout: no payment details are collected and no
 * payment is processed. Orders are saved as "WAITING PAYMENT".
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if ($cart->isEmpty()) {
    flash('error', 'Your cart is empty.');
    redirect('cart.php');
}
$summary = $cart->summarize($products->findMany(array_keys($cart->items())));
if ($summary['lines'] === []) {
    redirect('cart.php');
}

// One-time token: stops a double click or a page refresh from placing the order twice.
$_SESSION['checkout_nonce'] = bin2hex(random_bytes(16));

$form   = $_SESSION['checkout_form'] ?? ['data' => [], 'errors' => []];
unset($_SESSION['checkout_form']);
$old    = $form['data'];
$errors = $form['errors'];
$today  = (new DateTimeImmutable('today'))->format('Y-m-d');
$latest = (new DateTimeImmutable('today +30 days'))->format('Y-m-d');

$field = static function (string $name, string $label, string $type, string $auto, array $attrs = []) use ($old, $errors): void {
    $id = 'f-' . $name;
    $err = $errors[$name] ?? null;
    echo '<div class="field' . ($err ? ' has-error' : '') . '">';
    echo '<label for="' . e($id) . '">' . e($label) . '</label>';
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    if ($type === 'textarea') {
        echo '<textarea id="' . e($id) . '" name="' . e($name) . '"' . $extra . '>' . e($old[$name] ?? '') . '</textarea>';
    } else {
        echo '<input type="' . e($type) . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($old[$name] ?? '') . '" autocomplete="' . e($auto) . '"'
            . ($err ? ' aria-invalid="true" aria-describedby="' . e($id) . '-err"' : '') . $extra . '>';
    }
    if ($err) {
        echo '<p class="field-error" id="' . e($id) . '-err">' . e($err) . '</p>';
    }
    echo '</div>';
};

$title  = 'Checkout';
$active = 'cart';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="tiny-tron page-top">
    <div class="tron-content"><h1>Checkout</h1></div>
</section>

<div class="demo-banner" role="note">
    <strong>Demo checkout.</strong> This is a student project restored for a portfolio. No payment is taken and no food will be delivered.
    Please use made-up details.
</div>

<section class="checkout">
    <form class="checkout-form" action="<?= e(url('place_order.php')) ?>" method="post" novalidate>
        <?= $csrf->field() ?>
        <input type="hidden" name="checkout_nonce" value="<?= e($_SESSION['checkout_nonce']) ?>">
        <h2>Delivery Details</h2>
        <?php if ($errors !== []): ?>
            <div class="flash flash-error" role="alert">Please fix the highlighted fields.</div>
        <?php endif; ?>
        <?php
        $field('name', 'Full name', 'text', 'name', ['required' => 'required', 'maxlength' => '255']);
        $field('email', 'Email', 'email', 'email', ['required' => 'required', 'maxlength' => '255']);
        $field('phone', 'Phone', 'tel', 'tel', ['required' => 'required', 'maxlength' => '20']);
        $field('address', 'Delivery address (Bhaktapur)', 'text', 'street-address', ['required' => 'required', 'maxlength' => '255']);
        $field('date', 'Delivery date', 'date', 'off', ['required' => 'required', 'min' => $today, 'max' => $latest]);
        $field('notes', 'Notes for the kitchen (optional)', 'textarea', 'off', ['maxlength' => '500', 'rows' => '3']);
        ?>
        <h2 id="payment">Payment</h2>
        <div class="payment-simulated">
            <input type="radio" id="pay-cafe" name="payment" value="simulated" checked>
            <label for="pay-cafe">Pay at the cafe on delivery <em>(simulated, nothing is charged)</em></label>
        </div>
        <button type="submit" class="btn-dark place-order">Place Order</button>
    </form>

    <aside class="order-summary" aria-labelledby="summary-title">
        <h2 id="summary-title">Your Order</h2>
        <ul>
            <?php foreach ($summary['lines'] as $line): ?>
                <li><span><?= (int) $line['quantity'] ?> &times; <?= e($line['product']['PRODUCT_NAME']) ?></span><span><?= e(money($line['line_cents'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <p class="summary-total"><span>Total</span><span><?= e(money($summary['subtotal_cents'])) ?></span></p>
        <a href="<?= e(url('cart.php')) ?>">Edit cart</a>
    </aside>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
