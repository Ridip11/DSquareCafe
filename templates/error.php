<?php /** NEW IN 2026 RESTORATION. @var string $title @var string $message */
$active = '';
if (!function_exists('asset')) { return; }
require __DIR__ . '/header.php'; ?>
<section class="tiny-tron">
    <div class="tron-content">
        <h1><?= e($title ?? 'Sorry!') ?></h1>
        <p><?= e($message ?? '') ?></p>
        <a class="btn-dark" href="<?= e(url('index.php')) ?>">Back to Home</a>
    </div>
</section>
<?php require __DIR__ . '/footer.php';
