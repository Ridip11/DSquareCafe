<?php
/**
 * CUSTOMER REVIEWS
 * The poster (Capstone I) shows a "Customers Review" section and the
 * objective that customers can review the food/cafe. That page did not
 * survive. RECONSTRUCTED IN 2026 with a database table and a form.
 * New reviews are held for approval by a manager before they appear.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

use DSquare\Validator;

$errors = [];
$old = [];
if (is_post()) {
    require_valid_post();
    $last = (int) ($_SESSION['last_review_at'] ?? 0);
    if (time() - $last < 600) {
        flash('error', 'Thanks! You can send another review in a few minutes.');
        redirect('reviews.php');
    }
    // Honeypot field: real visitors never see or fill it.
    if (($_POST['website'] ?? '') !== '') {
        redirect('reviews.php');
    }
    $result = Validator::review($_POST);
    if ($result['errors'] === []) {
        $content->submitReview($result['data']);
        $_SESSION['last_review_at'] = time();
        flash('success', 'Thank you! Your review will appear once the cafe has read it.');
        redirect('reviews.php');
    }
    $errors = $result['errors'];
    $old = $result['data'];
}

$reviews = $content->approvedReviews(30);
$title  = 'Reviews';
$active = 'review';
require dirname(__DIR__) . '/templates/header.php';
?>
<section class="section page-top">
    <h1 class="section-title">Customers Review</h1>
    <div class="review-grid">
        <?php foreach ($reviews as $r) { require dirname(__DIR__) . '/templates/review-card.php'; } ?>
    </div>
</section>

<section class="section" id="write" aria-labelledby="write-title">
    <h2 class="section-title" id="write-title">Write A Review</h2>
    <form class="review-form" method="post" action="<?= e(url('reviews.php#write')) ?>" novalidate>
        <?= $csrf->field() ?>
        <div class="hp" aria-hidden="true"><label for="website">Leave this empty</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>
        <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
            <label for="r-name">Your name</label>
            <input type="text" id="r-name" name="name" maxlength="80" required value="<?= e($old['name'] ?? '') ?>">
            <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="r-location">Where are you from? (optional)</label>
            <input type="text" id="r-location" name="location" maxlength="80" value="<?= e($old['location'] ?? '') ?>">
        </div>
        <fieldset class="field rating<?= isset($errors['rating']) ? ' has-error' : '' ?>">
            <legend>Rating</legend>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>"<?= (int) ($old['rating'] ?? 0) === $i ? ' checked' : '' ?>>
                <label for="star<?= $i ?>" title="<?= $i ?> stars">&#9733;</label>
            <?php endfor; ?>
            <?php if (isset($errors['rating'])): ?><p class="field-error"><?= e($errors['rating']) ?></p><?php endif; ?>
        </fieldset>
        <div class="field<?= isset($errors['text']) ? ' has-error' : '' ?>">
            <label for="r-text">Your review</label>
            <textarea id="r-text" name="text" rows="4" maxlength="500" required><?= e($old['text'] ?? '') ?></textarea>
            <?php if (isset($errors['text'])): ?><p class="field-error"><?= e($errors['text']) ?></p><?php endif; ?>
        </div>
        <button type="submit" class="btn-dark">Send Review</button>
    </form>
</section>
<?php require dirname(__DIR__) . '/templates/footer.php';
