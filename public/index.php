<?php
/**
 * HOME PAGE
 * Original: legacy/index.php (Capstone II, 2023): hero + DB-driven "Specials" grid.
 * Restored layout: RECONSTRUCTED FROM THE 2022 RESEARCH POSTER (Capstone I):
 *   hero, "Menu Items" cards, Blog carousel, "Customers Review".
 * Data still comes from the original Capstone II products table.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$menuItems = array_merge($products->byCategoryName('Local Favourites'), $products->byCategoryName('Specials'));
$posts     = $content->latestPosts(3);
$reviews   = array_slice($content->approvedReviews(3), 0, 3);

$title  = '';
$active = 'home';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="hero" id="home">
    <div class="hero-circle">
        <h1>We Believe In Love At First Bite.</h1>
        <p>We Do Not Only Make Your Tea, We Also Make Your Day.</p>
    </div>
</section>

<section class="section" id="menu-items" aria-labelledby="menu-items-title">
    <h2 class="section-title" id="menu-items-title">Menu Items</h2>
    <div class="carousel" data-carousel>
        <button class="carousel-arrow prev" type="button" data-prev aria-label="Previous items">&#8249;</button>
        <div class="carousel-track cards-track" tabindex="0">
            <?php foreach ($menuItems as $p): ?>
                <?php require dirname(__DIR__) . '/templates/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
        <button class="carousel-arrow next" type="button" data-next aria-label="Next items">&#8250;</button>
        <div class="carousel-dots" data-dots></div>
    </div>
    <p class="center"><a class="btn-dark" href="<?= e(url('menu.php')) ?>">See The Full Menu</a></p>
</section>

<?php if ($posts !== []): ?>
<section class="section doodle-bg" id="blog" aria-labelledby="blog-title">
    <h2 class="visually-hidden" id="blog-title">Blog</h2>
    <div class="carousel blog-carousel" data-carousel>
        <button class="carousel-arrow prev" type="button" data-prev aria-label="Previous post">&#8249;</button>
        <div class="carousel-track">
            <?php foreach ($posts as $post): ?>
            <article class="blog-slide">
                <img src="<?= e(product_img($post['POST_IMG'])) ?>" alt="<?= e($post['POST_TITLE']) ?>" loading="lazy" width="490" height="390">
                <div class="blog-text">
                    <h3><?= e($post['POST_TITLE']) ?></h3>
                    <p><?= e($post['POST_SUMMARY']) ?></p>
                    <a class="learn-more" href="<?= e(url('news.php?post=' . rawurlencode($post['POST_SLUG']))) ?>">Learn More</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <button class="carousel-arrow next" type="button" data-next aria-label="Next post">&#8250;</button>
        <div class="carousel-dots" data-dots></div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="review" aria-labelledby="review-title">
    <h2 class="section-title" id="review-title">Customers Review</h2>
    <div class="review-grid">
        <?php foreach ($reviews as $r): ?>
            <?php require dirname(__DIR__) . '/templates/review-card.php'; ?>
        <?php endforeach; ?>
    </div>
    <p class="center"><a class="btn-dark" href="<?= e(url('reviews.php#write')) ?>">Write A Review</a></p>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
