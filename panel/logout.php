<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_user']['log_id'])) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE admin_login_logs SET logout_at = NOW() WHERE id = ?");
        $stmt->execute([(int)$_SESSION['admin_user']['log_id']]);
    } catch (Exception $e) {
        // Ignore logging error on logout
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

$prefix = getBaseUrlPrefix();
header('Location: ' . $prefix . '/panel/login.php');
exit;
