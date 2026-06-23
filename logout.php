<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Xoá toàn bộ session
$_SESSION = [];
session_unset();
session_destroy();

// Xoá cookie session nếu có
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Nếu có tham số next -> quay lại trang đó
$next = isset($_GET['next']) ? $_GET['next'] : 'index.php';

// Chuyển hướng
header("Location: " . $next);
exit;
?>