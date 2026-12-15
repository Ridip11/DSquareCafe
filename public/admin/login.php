<?php
/** STAFF LOGIN (NEW IN 2026 RESTORATION). Rate limited, CSRF protected, session id regenerated on success. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/admin.php';

if ($auth->user() !== null) {
    redirect('admin/index.php');
}

$error = null;
if (is_post()) {
    require_valid_post();
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $result = $auth->attempt($username, $password, client_ip());
    if ($result === 'ok') {
        $csrf->rotate();
        redirect('admin/index.php');
    }
    $error = $result === 'locked'
        ? 'Too many failed attempts. Please wait 15 minutes and try again.'
        : 'Wrong username or password.';
}

$title = 'Sign in';
$user = null;
require dirname(__DIR__, 2) . '/templates/admin-header.php';
?>
<section class="admin-card login-card">
    <h1>Staff Sign In</h1>
    <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('admin/login.php')) ?>">
        <?= $csrf->field() ?>
        <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" autocomplete="username" required maxlength="60"></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
        <button type="submit" class="btn-dark">Sign In</button>
    </form>
</section>
<?php require dirname(__DIR__, 2) . '/templates/admin-footer.php';
