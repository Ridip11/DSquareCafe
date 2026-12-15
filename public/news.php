<?php
/**
 * BLOGS ("News" in Capstone II)
 * Original: legacy/news.php (Capstone II): "Get the Latest" / "What is
 * happening" headings with no content yet.
 * 2026: filled from the new blog_posts table using the poster's Blog
 * section layout (image left, text right, "Learn More").
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\Validator;

$slug = Validator::text($_GET['post'] ?? '', 120);
$post = $slug !== '' ? $content->post($slug) : null;
if ($slug !== '' && $post === null) {
    http_response_code(404);
    render('error', ['title' => 'Post Not Found', 'message' => 'That blog post does not exist.']);
    exit;
}
$posts = $post === null ? $content->latestPosts(20) : [];

$title  = $post['POST_TITLE'] ?? 'Blogs';
$active = 'blogs';
require dirname(__DIR__) . '/templates/header.php';
?>
<?php if ($post !== null): ?>
<article class="section page-top blog-article">
    <a class="back-link" href="<?= e(url('news.php')) ?>">&#8249; All Posts</a>
    <h1 class="section-title"><?= e($post['POST_TITLE']) ?></h1>
    <p class="post-date"><?= e(date('F j, Y', strtotime((string) $post['PUBLISHED_AT']))) ?></p>
    <img class="blog-hero" src="<?= e(product_img($post['POST_IMG'])) ?>" alt="<?= e($post['POST_TITLE']) ?>" width="900" height="600">
    <?php foreach (preg_split("/\n{2,}/", (string) $post['POST_BODY']) ?: [] as $para): ?>
        <p><?= nl2br(e($para)) ?></p>
    <?php endforeach; ?>
    <?php if (!empty($post['PRODUCT_ID'])): ?>
        <p><a class="btn-dark" href="<?= e(url('product.php?product_id=' . (int) $post['PRODUCT_ID'])) ?>">Order Now</a></p>
    <?php endif; ?>
</article>
<?php else: ?>
<section class="tiny-tron page-top">
    <div class="tron-content">
        <h1>Get The Latest</h1>
        <p>What is happening in our kitchen.</p>
    </div>
</section>
<section class="section doodle-bg">
    <div class="blog-list">
        <?php foreach ($posts as $p): ?>
        <article class="blog-slide">
            <img src="<?= e(product_img($p['POST_IMG'])) ?>" alt="<?= e($p['POST_TITLE']) ?>" loading="lazy" width="490" height="390">
            <div class="blog-text">
                <h2><?= e($p['POST_TITLE']) ?></h2>
                <p><?= e($p['POST_SUMMARY']) ?></p>
                <a class="learn-more" href="<?= e(url('news.php?post=' . rawurlencode($p['POST_SLUG']))) ?>">Learn More</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/templates/footer.php';
