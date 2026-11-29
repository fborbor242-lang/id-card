<?php
require_once dirname(__DIR__) . '/config/config.php';
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

$resetPassword = ($argv[1] ?? '') === 'reset';
if ($resetPassword && count($argv) !== 2) {
    fwrite(STDERR, "Usage: php bin/create-admin.php reset\n");
    exit(1);
}

$email = strtolower(trim((string) ($resetPassword ? readline('Administrator email: ') : ($argv[1] ?? readline('Administrator email: ')))));
$name = $resetPassword ? '' : trim((string) ($argv[2] ?? readline('Administrator name: ')));
$password = (string) ($resetPassword ? readline('New password (minimum 12 characters): ') : ($argv[3] ?? readline('Password (minimum 12 characters): ')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || (!$resetPassword && $name === '') || strlen($password) < 12) {
    fwrite(STDERR, $resetPassword
        ? "Provide a valid administrator email and a password of at least 12 characters.\n"
        : "Provide a valid email, a name, and a password of at least 12 characters.\n");
    exit(1);
}

try {
    if ($resetPassword) {
        $statement = db()->prepare('UPDATE users SET password = :password WHERE email = :email AND role = "admin"');
        $statement->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'email' => $email,
        ]);
        if ($statement->rowCount() !== 1) {
            fwrite(STDERR, "No administrator account found with that email.\n");
            exit(1);
        }
        fwrite(STDOUT, "Administrator password reset for {$email}.\n");
    } else {
        $statement = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, "admin")');
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        fwrite(STDOUT, "Administrator account created for {$email}.\n");
    }
} catch (PDOException $error) {
    if ((string) $error->getCode() === '23000') {
        fwrite(STDERR, "An account with that email already exists.\n");
        exit(1);
    }
    throw $error;
}
