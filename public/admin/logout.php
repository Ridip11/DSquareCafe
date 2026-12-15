<?php
/** NEW IN 2026 RESTORATION. Sign out (POST + CSRF only, so a link on another site cannot sign staff out). */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/admin.php';

require_valid_post();
$auth->logout();
$csrf->rotate();
flash('success', 'You are signed out.');
redirect('admin/login.php');
