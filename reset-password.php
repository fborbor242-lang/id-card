<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$error = null;
$email = '';
$requestMethod = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($requestMethod === 'POST') {
    require_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0);
    $lastAttempt = (int) ($_SESSION['admin_login_last_attempt'] ?? 0);
    if (time() - $lastAttempt >= 900) {
        $attempts = 0;
    }

    if ($attempts >= 8 && time() - $lastAttempt < 900) {
        $error = 'Too many attempts. Wait 15 minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid administrator email.';
    } elseif ($currentPassword === '') {
        $error = 'Enter your current password.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a new password with at least 12 characters.';
    } elseif (!hash_equals($password, $confirmation)) {
        $error = 'The new password confirmation does not match.';
    } else {
        try {
            $statement = db()->prepare('SELECT id, password FROM users WHERE email = :email AND role = "admin" LIMIT 1');
            $statement->execute(['email' => $email]);
            $admin = $statement->fetch();

            if ($admin && password_verify($currentPassword, $admin['password'])) {
                $statement = db()->prepare('UPDATE users SET password = :password WHERE id = :id AND role = "admin"');
                $statement->execute([
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'id' => $admin['id'],
                ]);
                if ($statement->rowCount() === 1) {
                    session_regenerate_id(true);
                    unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_last_attempt']);
                    flash('success', 'Your password has been changed. You can now sign in.');
                    header('Location: ' . url('login.php'));
                    exit;
                }
                $error = 'The password could not be updated. Please try again.';
            } else {
                $_SESSION['admin_login_attempts'] = $attempts + 1;
                $_SESSION['admin_login_last_attempt'] = time();
                $error = 'The email or current password is incorrect.';
            }
        } catch (PDOException $databaseError) {
            error_log('Administrator password change database error: ' . $databaseError->getMessage());
            $error = 'Password change is temporarily unavailable. Please try again later.';
        }
    }
}

render_header('Change administrator password');
?>
<section class="login-wrap">
    <div class="login-card">
        <span class="eyebrow">Secure administration</span>
        <h1>Change password.</h1>
        <p>Enter your administrator email and current password, then choose a new password.</p>
        <?php if ($error !== null): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('reset-password.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field"><label for="email">Administrator email</label><input id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" required autocomplete="username"></div>
            <div class="field" style="margin-top:14px"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
            <div class="field" style="margin-top:14px"><label for="password">New password</label><input id="password" name="password" type="password" minlength="12" required autocomplete="new-password"></div>
            <div class="field" style="margin-top:14px"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password"></div>
            <button class="button button-primary form-submit" type="submit">Change password</button>
        </form>
        <p class="helper-copy"><a href="<?= e(url('login.php')) ?>">Back to administrator sign in</a></p>
    </div>
</section>
<?php render_footer(); ?>
