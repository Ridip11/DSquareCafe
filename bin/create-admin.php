<?php
/**
 * NEW IN 2026 RESTORATION. Creates a staff account for the order management area.
 *
 *   php bin/create-admin.php <username> [--role=MANAGER|STAFF]
 *
 * The password is asked for interactively (or read from ADMIN_PASSWORD for
 * scripted demo setups) and stored only as a password_hash() hash.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/autoload.php';

use DSquare\AdminAuth;
use DSquare\DBController;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$username = $argv[1] ?? '';
$role = 'STAFF';
foreach (array_slice($argv, 2) as $arg) {
    if (str_starts_with($arg, '--role=')) {
        $role = strtoupper(substr($arg, 7));
    }
}
if ($username === '' || str_starts_with($username, '-')) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <username> [--role=MANAGER|STAFF]\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: null;
if ($password === null) {
    $password = ask('Password (min. 12 characters): ');
    if ($password !== ask('Repeat password: ')) {
        fwrite(STDERR, "Passwords do not match.\n");
        exit(1);
    }
}

$config = require dirname(__DIR__) . '/config/config.php';
try {
    $id = AdminAuth::createUser(new DBController($config['db']), $username, $password, $role);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
} catch (mysqli_sql_exception $e) {
    fwrite(STDERR, ($e->getCode() === 1062 ? "That username already exists." : $e->getMessage()) . "\n");
    exit(1);
}
echo "Created $role account '$username' (id $id). Sign in at /admin/login.php\n";

function ask(string $prompt): string
{
    echo $prompt;
    $tty = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $v = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        echo "\n";
    }
    return $v;
}
