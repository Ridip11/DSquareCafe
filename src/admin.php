<?php
/** NEW IN 2026 RESTORATION. Loaded by every page in public/admin/. */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

/**
 * Authorization check. Sends unauthenticated visitors to the login page and
 * answers 403 when the signed-in role lacks the permission.
 * @return array{id:int,username:string,role:string}
 */
function require_staff(string $permission): array
{
    global $auth;
    $user = $auth->user();
    if ($user === null) {
        flash('error', 'Please sign in.');
        redirect('admin/login.php');
    }
    if (!\DSquare\AdminAuth::roleCan($user['role'], $permission)) {
        http_response_code(403);
        render('admin-error', ['title' => 'Not allowed', 'message' => 'Your account does not have permission for this page.', 'user' => $user]);
        exit;
    }
    return $user;
}
