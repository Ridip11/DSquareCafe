<?php
/**
 * MENU ("Product" in the poster's navigation)
 * Original: legacy/menu.php (Capstone II): one DB query per category with
 * anchors #Specials, #Beverages, #Desserts. Those anchors are kept because
 * product.php links back to them.
 * 2026: poster-style cards, the "Local Favourites" category from the poster,
 * the header search box, and the category list that legacy/assets/cart.js
 * started to build (menuItems = ['Specials','Beverages','Desserts']).
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\Validator;

$q = Validator::text($_GET['q'] ?? '', 60);
$results = $q !== '' ? $products->search($q) : null;

// Local Favourites first (poster), then the original Capstone II order.
$order = ['Local Favourites', 'Specials', 'Beverages', 'Desserts'];
$categories = $products->categories();
usort($categories, static function (array $a, array $b) use ($order): int {
    $ia = array_search($a['CATEGORY_DESCRIPTION'], $order, true);
    $ib = array_search($b['CATEGORY_DESCRIPTION'], $order, true);
    return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib);
});

$title  = 'Menu';
$active = 'product';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="section page-top">
    <h1 class="section-title">Menu Items</h1>

    <form class="search-form" id="search" action="<?= e(url('menu.php')) ?>" method="get" role="search">
        <label for="q" class="visually-hidden">Search the menu</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search momo, coffee, cake..." maxlength="60">
        <button type="submit" class="btn-dark">Search</button>
    </form>

    <nav class="category-nav" aria-label="Menu categories">
        <ul class="menu-ul">
            <?php foreach ($categories as $c): ?>
                <li><a class="a-menu" href="#<?= e(str_replace(' ', '-', $c['CATEGORY_DESCRIPTION'])) ?>"><?= e($c['CATEGORY_DESCRIPTION']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
</section>

<?php if ($results !== null): ?>
<section class="section" aria-labelledby="results-title">
    <h2 class="category-title" id="results-title">Results For &ldquo;<?= e($q) ?>&rdquo;</h2>
    <?php if ($results === []): ?>
        <p class="center">Nothing on the menu matches that. <a href="<?= e(url('menu.php')) ?>">Show everything</a></p>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($results as $p) { require dirname(__DIR__) . '/templates/product-card.php'; } ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php foreach ($categories as $c):
    $items = $products->byCategory((int) $c['CATEGORY_ID']);
    if ($items === []) { continue; } ?>
<section class="section divider" id="<?= e(str_replace(' ', '-', $c['CATEGORY_DESCRIPTION'])) ?>">
    <div class="headline"><h2 class="category-title"><?= e($c['CATEGORY_DESCRIPTION']) ?></h2></div>
    <div class="card-grid">
        <?php foreach ($items as $p) { require dirname(__DIR__) . '/templates/product-card.php'; } ?>
    </div>
</section>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/templates/footer.php';
