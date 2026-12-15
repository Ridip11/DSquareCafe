<?php
/** REVIEW MODERATION (NEW IN 2026 RESTORATION). Managers only. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/admin.php';

use DSquare\Validator;

$user = require_staff('reviews.moderate');

if (is_post()) {
    require_valid_post();
    $id = Validator::positiveInt($_POST['review_id'] ?? null);
    $decision = $_POST['decision'] ?? '';
    if ($id !== null && in_array($decision, ['APPROVED', 'REJECTED'], true) && $content->moderateReview($id, $decision)) {
        flash('success', 'Review ' . strtolower($decision) . '.');
    } else {
        flash('error', 'Could not update that review.');
    }
    redirect('admin/reviews.php');
}

$pending = $content->reviewsByStatus('PENDING');
$title = 'Reviews';
require dirname(__DIR__, 2) . '/templates/admin-header.php';
?>
<h1>Reviews waiting for approval</h1>
<?php if ($pending === []): ?>
    <p class="admin-card">Nothing to review.</p>
<?php endif; ?>
<?php foreach ($pending as $r): ?>
<article class="admin-card review-mod">
    <p class="review-text">&ldquo;<?= e($r['REVIEW_TEXT']) ?>&rdquo; <span class="review-stars"><?= e(stars((int) $r['RATING'])) ?></span></p>
    <p><strong><?= e($r['CUSTOMER_NAME']) ?></strong><?= !empty($r['CUSTOMER_LOCATION']) ? ', ' . e($r['CUSTOMER_LOCATION']) : '' ?> &middot; <?= e($r['CREATED_AT']) ?></p>
    <form method="post" action="<?= e(url('admin/reviews.php')) ?>">
        <?= $csrf->field() ?>
        <input type="hidden" name="review_id" value="<?= (int) $r['REVIEW_ID'] ?>">
        <button type="submit" name="decision" value="APPROVED" class="btn-dark btn-small">Approve</button>
        <button type="submit" name="decision" value="REJECTED" class="btn-dark btn-small btn-danger">Reject</button>
    </form>
</article>
<?php endforeach; ?>
<?php require dirname(__DIR__, 2) . '/templates/admin-footer.php';
