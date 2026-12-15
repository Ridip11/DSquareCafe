<?php
/**
 * REPAIRED FROM ORIGINAL: legacy/assets/backend/db_connect.php
 *
 * The class name and the runQuery()/numRows() method names are kept from
 * the 2023 Capstone II code so the pages read the same way. What changed:
 *  - credentials come from config (environment / .env), not the source code
 *  - every query is a MySQLi prepared statement with bound parameters
 *  - MySQLi throws exceptions instead of failing silently
 *  - utf8mb4 connection charset, transactions, insert/execute helpers
 */
declare(strict_types=1);

namespace DSquare;

use mysqli;
use mysqli_stmt;

final class DBController
{
    private mysqli $conn;

    /** @param array{host:string,port:int,name:string,user:string,password:string,socket:?string} $db */
    public function __construct(array $db)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(
            $db['host'],
            $db['user'],
            $db['password'],
            $db['name'],
            $db['port'],
            $db['socket'] ?: null
        );
        $this->conn->set_charset('utf8mb4');
    }

    /**
     * Run a SELECT and return every row as an associative array.
     * (Original returned null for no rows; this returns [].)
     *
     * @param list<int|float|string|null> $params
     * @return list<array<string,mixed>>
     */
    public function runQuery(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->prepare($sql, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result === false ? [] : $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** @param list<int|float|string|null> $params @return array<string,mixed>|null */
    public function runQueryOne(string $sql, string $types = '', array $params = []): ?array
    {
        return $this->runQuery($sql, $types, $params)[0] ?? null;
    }

    /** @param list<int|float|string|null> $params */
    public function numRows(string $sql, string $types = '', array $params = []): int
    {
        return count($this->runQuery($sql, $types, $params));
    }

    /** INSERT/UPDATE/DELETE. Returns affected rows. @param list<int|float|string|null> $params */
    public function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->prepare($sql, $types, $params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return (int) $affected;
    }

    /** INSERT and return the new AUTO_INCREMENT id. @param list<int|float|string|null> $params */
    public function insert(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->prepare($sql, $types, $params);
        $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    /**
     * Run $work inside a transaction; commit on success, roll back on any exception.
     * @template T
     * @param callable(self):T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $this->conn->begin_transaction();
        try {
            $result = $work($this);
            $this->conn->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /** @param list<int|float|string|null> $params */
    private function prepare(string $sql, string $types, array $params): mysqli_stmt
    {
        if (strlen($types) !== count($params)) {
            throw new \InvalidArgumentException('Parameter types and values do not match.');
        }
        $stmt = $this->conn->prepare($sql);
        if ($params !== []) {
            $stmt->bind_param($types, ...$params);
        }
        return $stmt;
    }
}
