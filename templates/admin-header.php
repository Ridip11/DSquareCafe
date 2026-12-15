<?php /** NEW IN 2026 RESTORATION. @var string $title @var array{username:string,role:string}|null $user */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Staff') ?> | D'Square Cafe Staff</title>
    <link rel="icon" href="<?= e(asset('images/ui/logo-cup.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="admin">
<header class="logo-container admin-header">
    <a class="brand" href="<?= e(url('admin/index.php')) ?>">
        <img src="<?= e(asset('images/ui/logo-cup.svg')) ?>" alt="" width="40" height="40">
        <span>D'Square Cafe <small>Staff</small></span>
    </a>
    <?php if (!empty($user)): ?>
    <nav class="navbar admin-nav" aria-label="Staff">
        <a href="<?= e(url('admin/index.php')) ?>">Orders</a>
        <?php if (\DSquare\AdminAuth::roleCan($user['role'], 'reviews.moderate')): ?>
            <a href="<?= e(url('admin/reviews.php')) ?>">Reviews</a>
        <?php endif; ?>
        <a href="<?= e(url('index.php')) ?>">View site</a>
    </nav>
    <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="admin-user">
        <?= $csrf->field() ?>
        <span><?= e($user['username']) ?> (<?= e(strtolower($user['role'])) ?>)</span>
        <button type="submit" class="btn-dark btn-small">Sign out</button>
    </form>
    <?php endif; ?>
</header>
<main id="main" class="container admin-main">
<?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
