<?php
/**
 * NEW IN 2026 RESTORATION (legacy/assets/backend/functions.php was an empty file).
 * Small global helpers used by the page templates.
 */
declare(strict_types=1);

use DSquare\Money;

/** Escape for HTML output. The original pages echoed database values unescaped. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** URL relative to the web root (works in a sub-folder, e.g. XAMPP/MAMP htdocs). */
function url(string $path = ''): string
{
    return ($GLOBALS['BASE_URL'] ?? '') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Product image: local path, or a placeholder for rows that still hold an external URL. */
function product_img(?string $path): string
{
    if ($path !== null && preg_match('#^assets/images/[a-z0-9/_-]+\.(jpg|png|svg|webp)$#', $path)) {
        return url($path);
    }
    return asset('images/ui/placeholder.svg');
}

/** DECIMAL string from MySQL -> "$ 9.55" */
function price(string|int|float $decimal): string
{
    return Money::format(Money::toCents((string) $decimal));
}

function money(int $cents): string
{
    return Money::format($cents);
}

function redirect(string $path, int $status = 303): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)), true, $status);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

/** Only REMOTE_ADDR: forwarded headers are client-controlled. */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Stops the request unless it is a POST with a valid CSRF token. */
function require_valid_post(): void
{
    global $csrf;
    if (!is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    if (!$csrf->verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        render('error', ['title' => 'Session expired', 'message' => 'Your form expired or was sent from another site. Please go back, reload the page and try again.']);
        exit;
    }
}

/** Renders templates/<name>.php with the given variables. @param array<string,mixed> $vars */
function render(string $template, array $vars = []): void
{
    global $cart, $cafe, $csrf, $auth;
    extract($vars, EXTR_SKIP);
    require dirname(__DIR__) . '/templates/' . $template . '.php';
}

/** Rating as filled/empty stars for display. */
function stars(int $rating): string
{
    $rating = max(0, min(5, $rating));
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

/** Initials for review avatars (the poster used a photo we cannot reuse). */
function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out === '' ? '?' : $out;
}

function status_label(?string $status): string
{
    return match ($status) {
        'WAITING PAYMENT' => 'Waiting payment',
        'PAID'            => 'Paid',
        'SHIPPED'         => 'Delivered',
        'CANCELLED'       => 'Cancelled',
        default           => 'Unknown',
    };
}
