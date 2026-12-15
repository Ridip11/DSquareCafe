<?php
/**
 * SHOPPING CART
 * Original: legacy/cart.php (Capstone II): table layout, "You have no
 * products added in your Shopping Cart", Update / Empty Cart / Checkout
 * buttons. The 2023 file read product_id and quantity but never stored
 * them, and the table echoed empty strings.
 * COMPLETED IN 2026: session cart (src/Cart.php), working buttons,
 * prices recalculated from the database on every view, CSRF tokens,
 * and Remove as a POST button instead of a link.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\Cart;
use DSquare\Validator;

if (is_post()) {
    require_valid_post();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $id  = Validator::positiveInt($_POST['product_id'] ?? null);
        $qty = Validator::positiveInt($_POST['quantity'] ?? null, Cart::MAX_QUANTITY);
        $product = $id === null ? null : $products->find($id);
        if ($product === null || $qty === null) {
            flash('error', 'Please choose a quantity between 1 and ' . Cart::MAX_QUANTITY . '.');
            redirect($id === null ? 'menu.php' : 'product.php?product_id=' . $id);
        }
        if (!$cart->add($id, $qty)) {
            flash('error', 'Your cart is full (' . Cart::MAX_LINES . ' different items).');
        } else {
            flash('success', $product['PRODUCT_NAME'] . ' was added to your cart.');
        }
        redirect('cart.php');
    }

    if (isset($_POST['remove'])) {
        $id = Validator::positiveInt($_POST['remove']);
        if ($id !== null) {
            $cart->remove($id);
            flash('success', 'Item removed.');
        }
        redirect('cart.php');
    }

    if (isset($_POST['emptyCart'])) {
        $cart->clear();
        flash('success', 'Your cart is empty.');
        redirect('cart.php');
    }

    // "Update" and "Checkout" both save the quantities first.
    if (isset($_POST['update']) || isset($_POST['checkout'])) {
        foreach ($cart->items() as $id => $_) {
            $raw = $_POST['quantity-' . $id] ?? null;
            if ($raw === '0') {
                $cart->remove($id);
                continue;
            }
            $qty = Validator::positiveInt($raw, 999);
            if ($qty !== null) {
                $cart->set($id, $qty);
            }
        }
        redirect(isset($_POST['checkout']) && !$cart->isEmpty() ? 'checkout.php' : 'cart.php');
    }
    redirect('cart.php');
}

$summary = $cart->summarize($products->findMany(array_keys($cart->items())));
if ($summary['removed'] !== []) {
    flash('error', 'Some items are no longer on the menu and were removed from your cart.');
}

$title  = 'Your Cart';
$active = 'cart';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="tiny-tron page-top">
    <div class="tron-content"><h1>Your Shopping Cart</h1></div>
</section>

<section class="product-container">
    <div class="cart content-wrapper">
        <form action="<?= e(url('cart.php')) ?>" method="post">
            <?= $csrf->field() ?>
            <table>
                <thead>
                    <tr>
                        <th colspan="2" scope="col">Product</th>
                        <th scope="col">Price</th>
                        <th scope="col">Quantity</th>
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($summary['lines'] === []): ?>
                    <tr><td colspan="5" class="cart-empty">You have no products added in your Shopping Cart</td></tr>
                <?php else: foreach ($summary['lines'] as $line): $p = $line['product']; $pid = (int) $p['PRODUCT_ID']; ?>
                    <tr>
                        <td class="cart-img" data-label="">
                            <a href="<?= e(url('product.php?product_id=' . $pid)) ?>">
                                <img src="<?= e(product_img($p['PRODUCT_IMG'])) ?>" width="64" height="64" alt="">
                            </a>
                        </td>
                        <td data-label="Product">
                            <a href="<?= e(url('product.php?product_id=' . $pid)) ?>"><?= e($p['PRODUCT_NAME']) ?></a><br>
                            <button type="submit" name="remove" value="<?= $pid ?>" class="cart-remove">Remove</button>
                        </td>
                        <td class="cart-price" data-label="Price"><?= e(money($line['unit_cents'])) ?></td>
                        <td class="cart-quantity" data-label="Quantity">
                            <label class="visually-hidden" for="qty-<?= $pid ?>">Quantity of <?= e($p['PRODUCT_NAME']) ?></label>
                            <input type="number" id="qty-<?= $pid ?>" name="quantity-<?= $pid ?>" value="<?= (int) $line['quantity'] ?>"
                                   min="0" max="<?= Cart::MAX_QUANTITY ?>" required inputmode="numeric"
                                   data-unit-cents="<?= (int) $line['unit_cents'] ?>">
                        </td>
                        <td class="cart-price line-total" data-label="Total"><?= e(money($line['line_cents'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <div class="cart-subtotal">
                <span class="cart-text">Subtotal <span class="cart-price" data-subtotal><?= e(money($summary['subtotal_cents'])) ?></span></span>
                <span class="note">(Delivery is free in Bhaktapur. No payment is taken on this demo site.)</span>
            </div>
            <div class="cart-buttons">
                <input type="submit" name="update" value="Update">
                <input type="submit" name="emptyCart" value="Empty Cart">
                <input type="submit" name="checkout" value="Checkout"<?= $summary['lines'] === [] ? ' disabled' : '' ?>>
            </div>
        </form>
    </div>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
