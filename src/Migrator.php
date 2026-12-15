<?php
/**
 * NEW IN 2026 RESTORATION. Non-destructive, run-once SQL migrations.
 *
 * Each file in database/migrations is applied once, in name order, and
 * recorded in `schema_migrations`. Files containing destructive statements
 * (DROP DATABASE, DROP TABLE, TRUNCATE) are refused.
 */
declare(strict_types=1);

namespace DSquare;

use mysqli;

final class Migrator
{
    private const DESTRUCTIVE = '/\b(DROP\s+(DATABASE|SCHEMA|TABLE)|TRUNCATE)\b/i';

    public function __construct(private mysqli $conn, private string $directory)
    {
    }

    /** @return list<string> file names not yet applied */
    public function pending(): array
    {
        $this->ensureTable();
        $applied = array_column($this->conn->query('SELECT `VERSION` FROM `schema_migrations`')->fetch_all(MYSQLI_ASSOC), 'VERSION');
        $files = array_map('basename', glob($this->directory . '/*.sql') ?: []);
        sort($files, SORT_STRING);
        return array_values(array_diff($files, $applied));
    }

    /** Applies pending migrations. @return list<string> applied file names */
    public function migrate(?callable $log = null): array
    {
        $done = [];
        foreach ($this->pending() as $file) {
            $sql = (string) file_get_contents($this->directory . '/' . $file);
            if (preg_match(self::DESTRUCTIVE, self::stripComments($sql))) {
                throw new \RuntimeException("Refusing to run $file: it contains a destructive statement.");
            }
            $log && $log("Applying $file");
            $this->runScript($sql);
            $stmt = $this->conn->prepare('INSERT INTO `schema_migrations` (`VERSION`) VALUES (?)');
            $stmt->bind_param('s', $file);
            $stmt->execute();
            $done[] = $file;
        }
        return $done;
    }

    private function ensureTable(): void
    {
        $this->conn->query(
            'CREATE TABLE IF NOT EXISTS `schema_migrations` (
                `VERSION` VARCHAR(190) NOT NULL PRIMARY KEY,
                `APPLIED_AT` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=INNODB DEFAULT CHARSET=utf8mb4'
        );
    }

    private function runScript(string $sql): void
    {
        $this->conn->multi_query($sql);
        do {
            if ($result = $this->conn->store_result()) {
                $result->free();
            }
        } while ($this->conn->more_results() && $this->conn->next_result());
    }

    public static function stripComments(string $sql): string
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $sql = preg_replace('/--\s.*$/m', '', $sql) ?? $sql;
        return preg_replace('#/\*.*?\*/#s', '', $sql) ?? $sql;
    }
}
