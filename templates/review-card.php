<?php
/** RECONSTRUCTED FROM POSTER: "Customers Review" card. Avatar photo replaced by initials. @var array<string,mixed> $r */
?>
<article class="review-card">
    <p class="review-text">&ldquo;<?= e($r['REVIEW_TEXT']) ?>&rdquo;</p>
    <p class="review-stars" aria-label="<?= (int) $r['RATING'] ?> out of 5 stars"><?= e(stars((int) $r['RATING'])) ?></p>
    <div class="review-author">
        <span class="avatar" aria-hidden="true"><?= e(initials((string) $r['CUSTOMER_NAME'])) ?></span>
        <div>
            <h3><?= e($r['CUSTOMER_NAME']) ?></h3>
            <?php if (!empty($r['CUSTOMER_LOCATION'])): ?><span><?= e($r['CUSTOMER_LOCATION']) ?></span><?php endif; ?>
        </div>
    </div>
</article>
