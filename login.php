<?php
require_once __DIR__ . '/config/config.php';
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . url('admin/index.php'));
    exit;
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0);
    $lastAttempt = (int) ($_SESSION['admin_login_last_attempt'] ?? 0);
    if (time() - $lastAttempt >= 900) {
        $attempts = 0;
    }
    if ($attempts >= 8 && time() - $lastAttempt < 900) {
        $error = 'Too many sign-in attempts. Wait 15 minutes and try again.';
    } else {
        try {
            $statement = db()->prepare('SELECT id, name, email, password FROM users WHERE email = :email AND role = "admin" LIMIT 1');
            $statement->execute(['email' => strtolower(trim((string) ($_POST['email'] ?? '')))]);
            $admin = $statement->fetch();
            if ($admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_last_attempt']);
                header('Location: ' . url('admin/index.php'));
                exit;
            }
            $_SESSION['admin_login_attempts'] = $attempts + 1;
            $_SESSION['admin_login_last_attempt'] = time();
            $error = 'The email or password is incorrect.';
        } catch (PDOException $databaseError) {
            error_log('Administrator sign-in database error: ' . $databaseError->getMessage());
            $error = 'The administrator database is not ready. Follow the setup instructions and try again.';
        }
    }
}
render_header('Administrator sign in');
?>
<section class="login-wrap">
    <div class="login-card">
        <span class="eyebrow">Secure administration</span>
        <h1>Administrator sign in.</h1>
        <p>Manage certificate records, templates, and administrator accounts.</p>
        <?php if ($error !== null): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('login.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field"><label for="email">Administrator email</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="username"></div>
            <div class="field" style="margin-top:14px"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
            <button class="button button-primary form-submit" type="submit">Sign in securely</button>
        </form>
        <a class="button button-outline form-submit" href="<?= e(url('reset-password.php')) ?>">Reset password</a>
    </div>
</section>
<?php render_footer(); ?>
