<?php
/**
 * NEW IN 2026 RESTORATION. Loaded at the top of every page in public/.
 * Replaces the original per-page:
 *     require_once 'assets/backend/db_connect.php';
 *     $db_connect = new DBController();
 */
declare(strict_types=1);

require __DIR__ . '/autoload.php';
require __DIR__ . '/functions.php';

use DSquare\AdminAuth;
use DSquare\Cart;
use DSquare\ContentRepository;
use DSquare\Csrf;
use DSquare\DBController;
use DSquare\OrderService;
use DSquare\ProductRepository;

$config = require dirname(__DIR__) . '/config/config.php';

error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');

// Base URL so the site also works from a sub-folder (e.g. http://localhost/dsquare-cafe/public).
$script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$BASE_URL = rtrim(preg_replace('#(/admin)?/[^/]*$#', '', $script) ?? '', '/');

// --- Security headers --------------------------------------------------
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// --- Session -----------------------------------------------------------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', (string) AdminAuth::ABSOLUTE_TIMEOUT);
session_name('DSQUARESESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => ($BASE_URL === '' ? '/' : $BASE_URL . '/'),
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// --- Errors: friendly page, details only in the log ----------------------
set_exception_handler(static function (Throwable $e) use ($config): void {
    error_log('[dsquare] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $message = 'Something went wrong on our side. Please try again in a moment.';
    if ($e instanceof mysqli_sql_exception && in_array($e->getCode(), [1044, 1045, 1049, 2002, 2005], true)) {
        $message = 'The website cannot reach its database. If you are setting it up, see INSTALL.md.';
    }
    if ($config['debug']) {
        $message .= ' [' . $e::class . ': ' . $e->getMessage() . ']';
    }
    render('error', ['title' => 'Sorry!', 'message' => $message]);
});

// --- Services ------------------------------------------------------------
$db_connect = new DBController($config['db']);   // same variable name as the 2023 pages
$products   = new ProductRepository($db_connect);
$content    = new ContentRepository($db_connect);
$orders     = new OrderService($db_connect);
$cart       = new Cart($_SESSION);
$csrf       = new Csrf($_SESSION);
$auth       = new AdminAuth($db_connect, $_SESSION);
$cafe       = $config['cafe'];
