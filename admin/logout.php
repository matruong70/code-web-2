<?php
require __DIR__ . '/_boot.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    a_csrf_check();
    if (a_user()) a_log('logout', 'admin_users');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']); }
    session_destroy();
}
header('Location: login.php');
