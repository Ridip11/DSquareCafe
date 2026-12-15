<?php
/**
 * NEW IN 2026 RESTORATION.
 *
 * Unit tests need nothing. Integration and HTTP tests need a MySQL/MariaDB
 * server and an account that may create databases. Set:
 *   DSQ_TEST_DB_HOST (default 127.0.0.1), DSQ_TEST_DB_PORT (3306),
 *   DSQ_TEST_DB_ADMIN_USER (root), DSQ_TEST_DB_ADMIN_PASS ('')
 * The tests create and drop their own database named dsquare_test.
 * They never touch the real `dsquare` database.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
