<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Your session expired. Please return to the form and try again.');
    }
}

function url(string $path = ''): string
{
    $base = APP_BASE_URL;
    if ($base === '' && isset($_SERVER['SCRIPT_NAME'])) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/.');
        $base = preg_replace('#/admin$#', '', $base) ?? $base;
    }
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function absolute_url(string $path): string
{
    $generatedUrl = url($path);
    if (preg_match('#\Ahttps?://#i', $generatedUrl)) {
        return $generatedUrl;
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/\A(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?\z/i', $host)) {
        throw new RuntimeException('Set APP_BASE_URL to the public site URL before generating verification QR codes.');
    }
    $port = parse_url('http://' . $host, PHP_URL_PORT);
    if ($port !== null && ($port < 1 || $port > 65535)) {
        throw new RuntimeException('Set APP_BASE_URL to the public site URL before generating verification QR codes.');
    }
    $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    return $scheme . '://' . $host . $generatedUrl;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function consume_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}

function require_admin(): void
{
    $adminId = (int) ($_SESSION['admin_id'] ?? 0);
    if ($adminId < 1) {
        flash('error', 'Please sign in to access the administrator dashboard.');
        header('Location: ' . url('login.php'));
        exit;
    }

    $statement = db()->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $adminId]);
    if ($statement->fetchColumn() !== 'admin') {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        session_regenerate_id(true);
        flash('error', 'Your administrator access is no longer available. Please sign in again.');
        header('Location: ' . url('login.php'));
        exit;
    }
}

function upload_image(string $field, string $directory): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return upload_image_file($_FILES[$field], $directory);
}

function upload_image_file(array $file, string $directory): string
{
    if (!in_array($directory, ['logos', 'signatures', 'stamps', 'witnesses'], true)
        || !isset($file['error'], $file['tmp_name'], $file['size'])) {
        throw new RuntimeException('The image upload could not be processed.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('An image could not be uploaded. Please try again.');
    }
    if (!is_uploaded_file($file['tmp_name']) || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Images must be smaller than 2 MB.');
    }

    $image = @getimagesize($file['tmp_name']);
    if ($image === false || !in_array($image['mime'], ['image/png', 'image/jpeg'], true)) {
        throw new RuntimeException('Upload a valid PNG or JPEG image.');
    }
    if ($image[0] < 1 || $image[1] < 1 || $image[0] > 5000 || $image[1] > 5000 || $image[0] * $image[1] > 12000000) {
        throw new RuntimeException('Images must be no larger than 5,000 by 5,000 pixels.');
    }
    if ($image['mime'] === 'image/png' && !extension_loaded('gd')) {
        throw new RuntimeException('PNG images require PHP GD. In XAMPP, enable extension=gd in php.ini and restart Apache.');
    }

    $extension = $image['mime'] === 'image/png' ? 'png' : 'jpg';
    $filename = bin2hex(random_bytes(20)) . '.' . $extension;
    $folder = APP_ROOT . '/uploads/' . $directory;
    if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
        throw new RuntimeException('The image upload folder could not be prepared.');
    }
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $filename)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }

    return 'uploads/' . $directory . '/' . $filename;
}

function safe_upload_data_uri(?string $relativePath): ?string
{
    if ($relativePath === null || !preg_match('#\Auploads/(logos|signatures|stamps|witnesses)/[a-f0-9]{40}\.(png|jpg)\z#', $relativePath)) {
        return null;
    }
    $path = APP_ROOT . '/' . $relativePath;
    if (!is_file($path)) {
        return null;
    }

    $mime = str_ends_with($relativePath, '.png') ? 'image/png' : 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
}

function render_header(string $title, string $active = ''): void
{
    $flash = consume_flash();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#087b92">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
        <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
    </head>
    <body>
    <header class="site-header">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Blaze231 Certificate Generator home">
            <span class="brand-mark">B<span>231</span></span>
            <span class="brand-copy"><strong>Blaze231</strong><small>TECHNOLOGIES</small></span>
        </a>
        <nav class="main-nav" aria-label="Main navigation">
            <a class="<?= $active === 'gallery' ? 'active' : '' ?>" href="<?= e(url('templates.php')) ?>">Templates</a>
            <a href="<?= e(url('verify.php')) ?>">Verify a certificate</a>
            <a class="nav-login" href="<?= e(url('login.php')) ?>">Admin</a>
        </nav>
    </header>
    <main>
    <?php if ($flash !== null): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="site-footer">
        <span>© <?= date('Y') ?> Blaze231 Technologies</span>
        <span>Built by Francis</span>
    </footer>
    </body>
    </html>
    <?php
}
