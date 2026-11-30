<?php
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the sign-out form to end your administrator session.');
}
require_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been signed out.');
header('Location: ' . url('index.php'));
exit;
