<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$authPath = file_exists(__DIR__ . '/../inc/auth.php') ? __DIR__ . '/../inc/auth.php' : 'inc/auth.php';
include_once $authPath;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $homeUrl = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'validate_logout.php') ? '../home' : 'home';
    header('location:' . $homeUrl);
    exit();
}
csrf_require();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
$loginUrl = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'validate_logout.php') ? '../login' : 'login';
header('location:' . $loginUrl);
exit();
