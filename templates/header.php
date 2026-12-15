<?php
/**
 * RECONSTRUCTED FROM POSTER (Capstone I header) + ORIGINAL nav pages (Capstone II).
 * The 2023 pages repeated this header in every file; it is shared here.
 * @var string $title  @var string $active
 */
$active ??= '';
$nav = [
    'home'    => ['index.php', 'Home'],
    'product' => ['menu.php', 'Product'],
    'blogs'   => ['news.php', 'Blogs'],
    'review'  => ['reviews.php', 'Review'],
    'contact' => ['#contact', 'Contact'],
];
$cartCount = isset($cart) ? $cart->count() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="D'Square Cafe, a bakery cafe in Bhaktapur, Nepal. Local breakfast, cakes, coffee and tea.">
    <title><?= e(($title ?? '') !== '' ? $title . " | D'Square Cafe" : "D'Square Cafe") ?></title>
    <link rel="icon" href="<?= e(asset('images/ui/logo-cup.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/cart.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="logo-container">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(asset('images/ui/logo-cup.svg')) ?>" alt="" width="40" height="40">
        <span>D'Square Cafe</span>
    </a>

    <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Open menu">
    <label for="nav-toggle" class="nav-toggle-label" aria-hidden="true"><span></span></label>

    <nav class="navbar" aria-label="Main">
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= e(str_starts_with($href, '#') ? $href : url($href)) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="header-icons">
        <a href="<?= e(url('menu.php#search')) ?>" class="icon-link" aria-label="Search the menu">
            <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><circle cx="10" cy="10" r="6.5" fill="none" stroke="currentColor" stroke-width="3"/><line x1="15" y1="15" x2="21.5" y2="21.5" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/></svg>
        </a>
        <a href="<?= e(url('cart.php')) ?>" class="icon-link cart-link<?= $active === 'cart' ? ' active' : '' ?>" aria-label="Cart, <?= (int) $cartCount ?> items">
            <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M3 4h2.5l2.2 10.5h10.6L20.5 7H7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/><circle cx="9.5" cy="19" r="1.7" fill="currentColor"/><circle cx="17" cy="19" r="1.7" fill="currentColor"/></svg>
            <?php if ($cartCount > 0): ?><span class="cart-badge"><?= (int) $cartCount ?></span><?php endif; ?>
        </a>
    </div>
</header>

<main id="main" class="container">
<?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
