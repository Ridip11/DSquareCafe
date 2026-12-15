<?php
declare(strict_types=1);

namespace DSquare\Tests\Integration;

use DSquare\Migrator;

final class MigrationTest extends DatabaseTestCase
{
    public function testOriginalCatalogIsPreserved(): void
    {
        $cats = array_column($this->db->runQuery('SELECT CATEGORY_DESCRIPTION FROM product_category ORDER BY CATEGORY_ID'), 'CATEGORY_DESCRIPTION');
        self::assertSame(['Beverages', 'Desserts', 'Specials', 'Local Favourites'], $cats);
        self::assertSame(18, $this->rowCount('products'));
        // Original ids 1-12 keep their original names/prices
        $row = $this->db->runQueryOne('SELECT PRODUCT_NAME, PRODUCT_PRICE, PRODUCT_CATEGORY FROM products WHERE PRODUCT_ID = 10');
        self::assertSame(['PRODUCT_NAME' => 'Easy to Go', 'PRODUCT_PRICE' => '12.35', 'PRODUCT_CATEGORY' => 3], $row);
    }

    public function testRunningTheInstallerAgainChangesNothing(): void
    {
        $before = $this->rowCount('products');
        $applied = (new Migrator($this->admin, dirname(__DIR__, 2) . '/database/migrations'))->migrate();
        self::assertSame([], $applied);
        self::assertSame($before, $this->rowCount('products'));
    }

    public function testRefusesDestructiveMigrations(): void
    {
        $dir = sys_get_temp_dir() . '/dsq-migrations-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/999_bad.sql', "-- harmless comment\nDROP TABLE orders;");
        try {
            $this->expectException(\RuntimeException::class);
            (new Migrator($this->admin, $dir))->migrate();
        } finally {
            unlink($dir . '/999_bad.sql');
            rmdir($dir);
            self::assertSame(18, $this->rowCount('products'));
        }
    }

    public function testUpgradesADatabaseCreatedByTheOriginal2023Script(): void
    {
        // Load the untouched legacy DB.sql (renamed to the test DB) exactly as in 2023...
        $sql = str_replace('`dsquare`', '`' . self::DB . '`', (string) file_get_contents(dirname(__DIR__, 2) . '/legacy/assets/backend/DB.sql'));
        $this->admin->multi_query($sql);
        do {
            if ($r = $this->admin->store_result()) {
                $r->free();
            }
        } while ($this->admin->more_results() && $this->admin->next_result());
        $this->admin->select_db(self::DB);
        $this->admin->query("INSERT INTO orders (CUSTOMER, ORDER_SHIPPING_ADDRESS, ORDER_STATUS) VALUES ('Legacy Demo', 'Old Address', 'PAID')");

        // ...then run the 2026 installer on top of it.
        (new Migrator($this->admin, dirname(__DIR__, 2) . '/database/migrations'))->migrate();
        $db = $this->db;
        self::assertSame(18, (int) $db->runQueryOne('SELECT COUNT(*) AS N FROM products')['N'], 'no duplicate products');
        self::assertSame(4, (int) $db->runQueryOne('SELECT COUNT(*) AS N FROM product_category')['N'], 'no duplicate categories');
        self::assertSame('Legacy Demo', $db->runQueryOne('SELECT CUSTOMER FROM orders')['CUSTOMER'], 'existing orders survive');
    }

    public function testOrderItemsNowHasAPrimaryKey(): void
    {
        $this->db->execute("INSERT INTO orders (CUSTOMER, ORDER_SHIPPING_ADDRESS) VALUES ('Demo', 'Somewhere')");
        $this->db->execute('INSERT INTO order_items VALUES (1, 1, 1, 9.55, 9.55)');
        $this->expectException(\mysqli_sql_exception::class);
        $this->db->execute('INSERT INTO order_items VALUES (1, 1, 1, 9.55, 9.55)');
    }

    public function testCheckConstraintsRejectBadQuantities(): void
    {
        $this->db->execute("INSERT INTO orders (CUSTOMER, ORDER_SHIPPING_ADDRESS) VALUES ('Demo', 'Somewhere')");
        $this->expectException(\mysqli_sql_exception::class);
        $this->db->execute('INSERT INTO order_items VALUES (1, 1, 0, 9.55, 0)');
    }
}
