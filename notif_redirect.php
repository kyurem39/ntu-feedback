<?php
// public/notif_redirect.php
session_start();
require_once __DIR__ . '/db/connect.php';

if (isset($_SESSION['user']) && isset($_GET['id']) && isset($_GET['rid'])) {
    $nid = (int)$_GET['id'];
    $rid = (int)$_GET['rid'];
    $uid = $_SESSION['user']['id'];

    // Đánh dấu đã đọc
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $nid AND user_id = $uid");
    
    // Kiểm tra quyền để chuyển hướng đúng
    $role = $_SESSION['user']['role_id'] ?? 0;
    $url = "report_view.php?rid=$rid";
    header("Location: " . $url);
    exit;
}

// Fallback
header("Location: notifications.php");
exit;