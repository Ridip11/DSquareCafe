<?php
declare(strict_types=1);

namespace DSquare\Tests\Integration;

use DSquare\ContentRepository;
use DSquare\ProductRepository;

final class CatalogTest extends DatabaseTestCase
{
    public function testFindJoinsCategory(): void
    {
        $p = (new ProductRepository($this->db))->find($this->productId('Samosa'));
        self::assertSame('Local Favourites', $p['CATEGORY_DESCRIPTION']);
        self::assertSame('3.50', $p['PRODUCT_PRICE']);
    }

    public function testSqlInjectionPayloadsReturnNothing(): void
    {
        $repo = new ProductRepository($this->db);
        self::assertSame([], $repo->search("' OR '1'='1"));
        self::assertSame([], $repo->search('%'), 'wildcards are escaped');
        self::assertSame(18, $this->rowCount('products'));
    }

    public function testSearchFindsByNameAndCategory(): void
    {
        $repo = new ProductRepository($this->db);
        self::assertContains('Jhol Momo', array_column($repo->search('momo'), 'PRODUCT_NAME'));
        self::assertCount(4, $repo->search('Beverages'));
    }

    public function testSimilarExcludesTheProductItself(): void
    {
        $repo = new ProductRepository($this->db);
        $id = $this->productId('Pie');
        $similar = $repo->similar(3, $id);
        self::assertNotContains($id, array_map('intval', array_column($similar, 'PRODUCT_ID')));
        self::assertCount(3, $similar);
    }

    public function testDiscontinuedProductsAreHidden(): void
    {
        $id = $this->productId('Wine');
        $this->db->execute("UPDATE products SET PRODCUT_STATUS = 'DISCONTINUED' WHERE PRODUCT_ID = ?", 'i', [$id]);
        $repo = new ProductRepository($this->db);
        self::assertNull($repo->find($id));
        self::assertNotContains('Wine', array_column($repo->byCategory(1), 'PRODUCT_NAME'));
    }

    public function testNewReviewsNeedApproval(): void
    {
        $content = new ContentRepository($this->db);
        $before = count($content->approvedReviews());
        $id = $content->submitReview(['name' => 'Bikash Demo', 'location' => '', 'text' => 'Great bara!', 'rating' => 4]);
        self::assertCount($before, $content->approvedReviews());
        self::assertTrue($content->moderateReview($id, 'APPROVED'));
        self::assertCount($before + 1, $content->approvedReviews());
    }

    public function testReviewRatingIsConstrained(): void
    {
        $this->expectException(\mysqli_sql_exception::class);
        (new ContentRepository($this->db))->submitReview(['name' => 'X', 'location' => '', 'text' => 'Bad', 'rating' => 9]);
    }
}
