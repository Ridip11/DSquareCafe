<?php
/**
 * RECONSTRUCTED FROM POSTER: the rounded grey "Menu Items" card (Capstone I),
 * filled from the ORIGINAL Capstone II products table.
 * @var array<string,mixed> $p
 */
?>
<article class="menu-card">
    <a href="<?= e(url('product.php?product_id=' . (int) $p['PRODUCT_ID'])) ?>" class="menu-card-img">
        <img src="<?= e(product_img($p['PRODUCT_IMG'] ?? null)) ?>" alt="<?= e($p['PRODUCT_NAME']) ?>" loading="lazy" width="300" height="260">
    </a>
    <h3><?= e($p['PRODUCT_NAME']) ?></h3>
    <p class="menu-card-desc"><?= e($p['PRODUCT_DESCRIPTION'] ?? '') ?></p>
    <p class="menu-card-price"><?= e(price($p['PRODUCT_PRICE'])) ?></p>
    <a class="btn-dark" href="<?= e(url('product.php?product_id=' . (int) $p['PRODUCT_ID'])) ?>">Order Now</a>
</article>
