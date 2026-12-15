<?php
/**
 * PRODUCT PAGE
 * Original: legacy/product.php (Capstone II): product details via a JOIN,
 * an Add to Cart form posting to cart.php, and "Similar Delicacies".
 * Repaired in 2026: the product_id is validated and bound as a parameter
 * (the original concatenated $_GET['product_id'] into SQL), output is
 * escaped, unknown ids return 404, the form carries a CSRF token, and the
 * product no longer appears in its own "similar" list.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\Cart;
use DSquare\Validator;

$id = Validator::positiveInt($_GET['product_id'] ?? null);
$product = $id === null ? null : $products->find($id);

if ($product === null) {
    http_response_code(404);
    render('error', ['title' => 'Not On The Menu', 'message' => 'We could not find that item. It may have been removed from the menu.']);
    exit;
}
$similar = $products->similar((int) $product['PRODUCT_CATEGORY'], (int) $product['PRODUCT_ID']);
$anchor  = str_replace(' ', '-', (string) $product['CATEGORY_DESCRIPTION']);

$title  = (string) $product['PRODUCT_NAME'];
$active = 'product';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="product-container page-top">
    <div class="product-desc">
        <div class="left-column">
            <img src="<?= e(product_img($product['PRODUCT_IMG'])) ?>" alt="<?= e($product['PRODUCT_NAME']) ?>" width="540" height="620">
        </div>
        <div class="right-column">
            <div class="product-description">
                <h1><?= e($product['PRODUCT_NAME']) ?></h1>
                <a class="category-link" href="<?= e(url('menu.php#' . rawurlencode($anchor))) ?>"><?= e($product['CATEGORY_DESCRIPTION']) ?></a>
            </div>
            <div class="product-price">
                <p><?= e($product['PRODUCT_DESCRIPTION'] ?? '') ?></p>
                <?php if (!empty($product['PRODUCT_NUTRITION'])): ?>
                    <p class="nutrition"><strong>Nutrition:</strong> <?= e($product['PRODUCT_NUTRITION']) ?></p>
                <?php endif; ?>
                <span class="price-tag"><?= e(price($product['PRODUCT_PRICE'])) ?></span>
                <form action="<?= e(url('cart.php')) ?>" method="post" class="add-form">
                    <?= $csrf->field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['PRODUCT_ID'] ?>">
                    <label for="quantity">Quantity</label>
                    <div class="qty-stepper" data-stepper>
                        <button type="button" data-step="-1" aria-label="One less">&minus;</button>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= Cart::MAX_QUANTITY ?>" required inputmode="numeric">
                        <button type="button" data-step="1" aria-label="One more">+</button>
                    </div>
                    <button type="submit" class="btn-dark add-button">Add To Cart</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php if ($similar !== []): ?>
<section class="section menu-similar" aria-labelledby="similar-title">
    <h2 class="section-title" id="similar-title">Similar Delicacies</h2>
    <div class="similar-grid">
        <?php foreach ($similar as $s): ?>
        <a class="similar-item" href="<?= e(url('product.php?product_id=' . (int) $s['PRODUCT_ID'])) ?>">
            <img src="<?= e(product_img($s['PRODUCT_IMG'])) ?>" alt="" class="grid-img-similar" loading="lazy" width="260" height="200">
            <h3><?= e($s['PRODUCT_NAME']) ?></h3>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/templates/footer.php';
