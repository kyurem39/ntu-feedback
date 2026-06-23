<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
global $conn; 

// Nếu $conn vẫn chưa có, thử kết nối lại
if (!isset($conn)) {
    require_once __DIR__ . '/../db/connect.php'; 
}

// KIỂM TRA TRẠNG THÁI TÀI KHOẢN
if (isset($_SESSION['user']['id'])) {
    $currentUserId = (int)$_SESSION['user']['id'];
    
    $stmtCheck = $conn->prepare("SELECT id, is_locked, role_id FROM users WHERE id = ? LIMIT 1");
    $stmtCheck->bind_param('i', $currentUserId);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    $accData = $resCheck->fetch_assoc();
    $stmtCheck->close();

    if (!$accData || (int)$accData['is_locked'] === 1) {
        
        // Hủy phiên làm việc ngay lập tức
        session_unset();
        session_destroy();
        
        // Chuyển hướng về trang đăng nhập
        header('Location: login.php');
        exit;
    }

    // Cập nhật lại Role ID vào Session để đồng bộ nếu Admin vừa thay đổi quyền
    if ((int)$accData['role_id'] !== (int)$_SESSION['user']['role_id']) {
        $_SESSION['user']['role_id'] = (int)$accData['role_id'];
    }
}

$unreadCount = 0;

if (isset($_SESSION['user']) && $conn) {
    $currentUserId = $_SESSION['user']['id'];
    
    // Đếm số thông báo
    $sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0";
    
    // Chuẩn bị statement
    if ($stmtNoti = $conn->prepare($sql)) {
        $stmtNoti->bind_param('i', $currentUserId);
        $stmtNoti->execute();
        $resNoti = $stmtNoti->get_result();
        if ($rowNoti = $resNoti->fetch_assoc()) {
            $unreadCount = (int)$rowNoti['total'];
        }
        $stmtNoti->close();
    } else {
        // Để debug
        // echo "Lỗi SQL: " . $conn->error; 
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>QLPA NTU</title>
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/header.css">
</head>
<body>

<header class="header">
    <div class="header-content">
        <a href="index.php" class="logo">
            <img src="assets/uploads/system/logo.png" alt="Logo" class="logo-img">
            <span>NTU FEEDBACK</span>
        </a>

        <nav class="navbar">
            <ul class="nav-menu">
                <li class="nav-item"><a href="index.php">Trang chủ</a></li>
                <li class="nav-item"><a href="report_list.php">Danh sách phản ánh</a></li>
                <?php if (isset($_SESSION['user'])): ?>
                    <li class="nav-item"><a href="report_create.php">Gửi phản ánh</a></li>
                <?php else: ?>
                    <li class="nav-item"><a href="login.php">Đăng nhập</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="header-actions">
            
            <?php if (isset($_SESSION['user'])): ?>
                <a href="notifications.php" class="notification-icon-wrapper">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <?php if (isset($unreadCount) && $unreadCount > 0): ?>
                        <span class="notification-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="user-menu" id="userMenu">
                    <button type="button" class="avatar-btn" id="avatarBtn">
                        <img src="<?= !empty($_SESSION['user']['avatar']) ? htmlspecialchars($_SESSION['user']['avatar']) : 'assets/uploads/avatar/default.png' ?>" alt="Avatar" class="avatar-img">
                    </button>
                    <ul class="user-dropdown" id="userDropdown" hidden>
                        <li><a href="profile.php">Hồ sơ</a></li>
                        
                        <?php if (isset($_SESSION['user']) && (int)$_SESSION['user']['role_id'] === 4): ?>
                            <li><a href="admin.php">Admin</a></li>
                        <?php endif; ?>
                        
                        <li><a href="logout.php">Đăng xuất</a></li>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="hamburger">
                <div class="bar"></div>
                <div class="bar"></div>
                <div class="bar"></div>
            </div>
        </div>
    </div>
    <script src="assets/js/menu.js"></script>
</header>
<div class="page-wrapper">