<?php
/**
 * REPAIRED FROM ORIGINAL: the catalog queries that were inline in
 * legacy/index.php, menu.php and product.php (Capstone II), now prepared
 * statements. Same tables, same joins, same "similar delicacies" idea.
 */
declare(strict_types=1);

namespace DSquare;

final class ProductRepository
{
    private const COLUMNS = 'p.PRODUCT_ID, p.PRODUCT_CATEGORY, p.PRODUCT_NAME, p.PRODUCT_IMG, p.PRODUCT_DESCRIPTION,
        p.PRODUCT_NUTRITION, p.PRODUCT_PRICE, p.PRODCUT_STATUS, c.CATEGORY_DESCRIPTION';

    public function __construct(private DBController $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function categories(): array
    {
        return $this->db->runQuery('SELECT CATEGORY_ID, CATEGORY_DESCRIPTION FROM product_category ORDER BY CATEGORY_ID ASC');
    }

    /** Original: SELECT * FROM products WHERE PRODUCT_CATEGORY = 3 ORDER BY PRODUCT_ID ASC @return list<array<string,mixed>> */
    public function byCategory(int $categoryId): array
    {
        return $this->db->runQuery(
            'SELECT ' . self::COLUMNS . ' FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE p.PRODUCT_CATEGORY = ? AND p.PRODCUT_STATUS = \'ACTIVE\' ORDER BY p.PRODUCT_ID ASC',
            'i',
            [$categoryId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function byCategoryName(string $name): array
    {
        return $this->db->runQuery(
            'SELECT ' . self::COLUMNS . ' FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE c.CATEGORY_DESCRIPTION = ? AND p.PRODCUT_STATUS = \'ACTIVE\' ORDER BY p.PRODUCT_ID ASC',
            's',
            [$name]
        );
    }

    /** Was: WHERE PRODUCT_ID ='" . $_GET['product_id'] . "'"  (SQL injection). */
    public function find(int $productId): ?array
    {
        return $this->db->runQueryOne(
            'SELECT ' . self::COLUMNS . ' FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE p.PRODUCT_ID = ? AND p.PRODCUT_STATUS = \'ACTIVE\'',
            'i',
            [$productId]
        );
    }

    /** "Similar Delicacies": same category, excluding the product itself. @return list<array<string,mixed>> */
    public function similar(int $categoryId, int $excludeId, int $limit = 4): array
    {
        return $this->db->runQuery(
            'SELECT ' . self::COLUMNS . ' FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE p.PRODUCT_CATEGORY = ? AND p.PRODUCT_ID <> ? AND p.PRODCUT_STATUS = \'ACTIVE\'
             ORDER BY p.PRODUCT_ID ASC LIMIT ?',
            'iii',
            [$categoryId, $excludeId, $limit]
        );
    }

    /** Search box in the poster's header. @return list<array<string,mixed>> */
    public function search(string $term): array
    {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        return $this->db->runQuery(
            'SELECT ' . self::COLUMNS . ' FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE p.PRODCUT_STATUS = \'ACTIVE\' AND (p.PRODUCT_NAME LIKE ? OR p.PRODUCT_DESCRIPTION LIKE ? OR c.CATEGORY_DESCRIPTION LIKE ?)
             ORDER BY p.PRODUCT_NAME ASC LIMIT 30',
            'sss',
            [$like, $like, $like]
        );
    }

    /**
     * Active products for the given ids, keyed by id (used by the cart and checkout).
     * @param list<int> $ids
     * @return array<int,array<string,mixed>>
     */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $i) => $i > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->runQuery(
            'SELECT ' . self::COLUMNS . " FROM products p JOIN product_category c ON c.CATEGORY_ID = p.PRODUCT_CATEGORY
             WHERE p.PRODUCT_ID IN ($placeholders)",
            str_repeat('i', count($ids)),
            $ids
        );
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['PRODUCT_ID']] = $row;
        }
        return $byId;
    }
}
