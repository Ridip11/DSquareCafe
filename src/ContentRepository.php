<?php
/** NEW IN 2026 RESTORATION. Blog posts and customer reviews (poster sections, Capstone I). */
declare(strict_types=1);

namespace DSquare;

final class ContentRepository
{
    public function __construct(private DBController $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function latestPosts(int $limit = 3): array
    {
        return $this->db->runQuery(
            'SELECT POST_ID, POST_SLUG, POST_TITLE, POST_SUMMARY, POST_IMG, PRODUCT_ID, PUBLISHED_AT
             FROM blog_posts WHERE PUBLISHED_AT <= CURRENT_TIMESTAMP ORDER BY PUBLISHED_AT DESC LIMIT ?',
            'i',
            [$limit]
        );
    }

    public function post(string $slug): ?array
    {
        return $this->db->runQueryOne(
            'SELECT * FROM blog_posts WHERE POST_SLUG = ? AND PUBLISHED_AT <= CURRENT_TIMESTAMP',
            's',
            [$slug]
        );
    }

    /** @return list<array<string,mixed>> */
    public function approvedReviews(int $limit = 12): array
    {
        return $this->db->runQuery(
            "SELECT REVIEW_ID, CUSTOMER_NAME, CUSTOMER_LOCATION, REVIEW_TEXT, RATING, CREATED_AT
             FROM reviews WHERE REVIEW_STATUS = 'APPROVED' ORDER BY CREATED_AT DESC, REVIEW_ID ASC LIMIT ?",
            'i',
            [$limit]
        );
    }

    /** New reviews always start as PENDING until a manager approves them. @param array{name:string,location:string,text:string,rating:int} $r */
    public function submitReview(array $r): int
    {
        return $this->db->insert(
            "INSERT INTO reviews (CUSTOMER_NAME, CUSTOMER_LOCATION, REVIEW_TEXT, RATING, REVIEW_STATUS) VALUES (?, ?, ?, ?, 'PENDING')",
            'sssi',
            [$r['name'], $r['location'] === '' ? null : $r['location'], $r['text'], $r['rating']]
        );
    }

    /** @return list<array<string,mixed>> */
    public function reviewsByStatus(string $status): array
    {
        return $this->db->runQuery(
            'SELECT * FROM reviews WHERE REVIEW_STATUS = ? ORDER BY CREATED_AT DESC LIMIT 200',
            's',
            [$status]
        );
    }

    public function moderateReview(int $reviewId, string $status): bool
    {
        if (!in_array($status, ['APPROVED', 'REJECTED', 'PENDING'], true)) {
            throw new \InvalidArgumentException('Unknown review status.');
        }
        return $this->db->execute('UPDATE reviews SET REVIEW_STATUS = ? WHERE REVIEW_ID = ?', 'si', [$status, $reviewId]) > 0;
    }
}
