<?php
declare(strict_types=1);

namespace DSquare\Tests\Integration;

use DSquare\DBController;
use DSquare\Migrator;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Creates a fresh `dsquare_test` database from database/migrations for every
 * test. Skips (does not fail) when no MySQL server is configured.
 */
abstract class DatabaseTestCase extends TestCase
{
    public const DB = 'dsquare_test';

    protected DBController $db;
    protected mysqli $admin;

    /** @return array{host:string,port:int,name:string,user:string,password:string,socket:?string} */
    public static function dbConfig(): array
    {
        return [
            'host'     => getenv('DSQ_TEST_DB_HOST') ?: '127.0.0.1',
            'port'     => (int) (getenv('DSQ_TEST_DB_PORT') ?: 3306),
            'name'     => self::DB,
            'user'     => getenv('DSQ_TEST_DB_ADMIN_USER') ?: 'root',
            'password' => getenv('DSQ_TEST_DB_ADMIN_PASS') ?: '',
            'socket'   => null,
        ];
    }

    public static function connectAdmin(): ?mysqli
    {
        $c = self::dbConfig();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $m = new mysqli($c['host'], $c['user'], $c['password'], '', $c['port']);
            $m->set_charset('utf8mb4');
            return $m;
        } catch (\mysqli_sql_exception) {
            return null;
        }
    }

    public static function freshDatabase(mysqli $admin): void
    {
        $admin->query('DROP DATABASE IF EXISTS `' . self::DB . '`');
        $admin->query('CREATE DATABASE `' . self::DB . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $admin->select_db(self::DB);
        (new Migrator($admin, dirname(__DIR__, 2) . '/database/migrations'))->migrate();
    }

    protected function setUp(): void
    {
        $admin = self::connectAdmin();
        if ($admin === null) {
            self::markTestSkipped('No MySQL test server (set DSQ_TEST_DB_ADMIN_USER / DSQ_TEST_DB_ADMIN_PASS).');
        }
        $this->admin = $admin;
        self::freshDatabase($admin);
        $this->db = new DBController(self::dbConfig());
    }

    protected function tearDown(): void
    {
        if (isset($this->admin)) {
            $this->admin->close();
        }
    }

    /** Fictional customer for tests and demos. @return array{name:string,email:string,phone:string,address:string,date:string,notes:string} */
    protected function customer(): array
    {
        return [
            'name' => 'Asha Test-Customer',
            'email' => 'asha@example.test',
            'phone' => '+977 1-5550100',
            'address' => 'Durbar Square Lane 7, Bhaktapur',
            'date' => (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'notes' => '',
        ];
    }

    protected function productId(string $name): int
    {
        return (int) $this->db->runQueryOne('SELECT PRODUCT_ID FROM products WHERE PRODUCT_NAME = ?', 's', [$name])['PRODUCT_ID'];
    }

    protected function rowCount(string $table): int
    {
        return (int) $this->db->runQueryOne("SELECT COUNT(*) AS N FROM `$table`")['N'];
    }
}
