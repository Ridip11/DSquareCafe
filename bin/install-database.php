<?php
/**
 * NEW IN 2026 RESTORATION. Non-destructive database installer.
 *
 *   php bin/install-database.php            create DB + app user (asks for the MySQL admin password), then migrate
 *   php bin/install-database.php --migrate-only   only apply pending migrations, using the admin account
 *
 * Safe to run more than once: it never drops anything, never changes an
 * existing user's password, and applies each migration only once.
 * Reads DB_NAME / DB_USER / DB_PASS from .env. Admin account: DB_ADMIN_USER
 * (default root) and DB_ADMIN_PASS (prompted when not set).
 * The original, destructive DB.sql is kept for reference only in
 * legacy/assets/backend/DB.sql and is never executed by this script.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/autoload.php';

use DSquare\Migrator;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require dirname(__DIR__) . '/config/config.php';
$db = $config['db'];
$migrateOnly = in_array('--migrate-only', $argv, true);

foreach (['name' => $db['name'], 'user' => $db['user']] as $label => $value) {
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $value)) {
        fwrite(STDERR, "DB_" . strtoupper($label) . " may only contain letters, digits and underscores.\n");
        exit(1);
    }
}
if (!$migrateOnly && $db['password'] === '') {
    fwrite(STDERR, "Set DB_PASS in .env first (the password the website will use).\n");
    exit(1);
}

$adminUser = getenv('DB_ADMIN_USER') ?: 'root';
$adminPass = getenv('DB_ADMIN_PASS');
if ($adminPass === false) {
    $adminPass = prompt_hidden("MySQL password for '$adminUser' (press Enter if none): ");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $admin = new mysqli($db['host'], $adminUser, $adminPass, '', $db['port'], $db['socket'] ?: null);
} catch (mysqli_sql_exception $e) {
    fwrite(STDERR, "Could not connect to MySQL as '$adminUser': {$e->getMessage()}\n");
    exit(1);
}
$admin->set_charset('utf8mb4');

$name = $db['name'];
$admin->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Database `$name` is present.\n";

if (!$migrateOnly) {
    $user = $db['user'];
    $pass = $admin->real_escape_string($db['password']);
    foreach (['localhost', '127.0.0.1'] as $host) {
        $exists = $admin->query("SELECT 1 FROM mysql.user WHERE User = '" . $admin->real_escape_string($user) . "' AND Host = '$host'")->num_rows > 0;
        if (!$exists) {
            $admin->query("CREATE USER '$user'@'$host' IDENTIFIED BY '$pass'");
            echo "Created MySQL user '$user'@'$host'.\n";
        } else {
            echo "MySQL user '$user'@'$host' already exists (password left unchanged).\n";
        }
        // Least privilege: the website can read and write rows, but not change the schema.
        $admin->query("GRANT SELECT, INSERT, UPDATE, DELETE ON `$name`.* TO '$user'@'$host'");
    }
}

$admin->select_db($name);
$migrator = new Migrator($admin, dirname(__DIR__) . '/database/migrations');
$applied = $migrator->migrate(static fn (string $m) => print("$m\n"));
echo $applied === [] ? "Nothing to do: all migrations were already applied.\n" : 'Applied ' . count($applied) . " migration(s).\n";
echo "Next: php bin/create-admin.php <username> --role=MANAGER\n";

function prompt_hidden(string $prompt): string
{
    echo $prompt;
    $tty = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        echo "\n";
    }
    return $value;
}
