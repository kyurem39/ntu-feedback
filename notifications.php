<?php
// public/notifications.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// Bắt buộc đăng nhập
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user']['id'];
$tab = isset($_GET['tab']) && $_GET['tab'] === 'unread' ? 'unread' : 'all';

// PHÂN TRANG
$page = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$limit = 6; // Số lượng thông báo mỗi trang
$offset = ($page - 1) * $limit;

// XỬ LÝ HÀNH ĐỘNG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $notifId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    // Đánh dấu đã đọc
    if ($action === 'mark_read' && $notifId > 0) {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notifId AND user_id = $userId");
    }
    // Đánh dấu chưa đọc
    elseif ($action === 'mark_unread' && $notifId > 0) {
        $conn->query("UPDATE notifications SET is_read = 0 WHERE id = $notifId AND user_id = $userId");
    }
    // Đánh dấu tất cả đã đọc
    elseif ($action === 'mark_all_read') {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $userId");
    }
    // Xóa một cái
    elseif ($action === 'delete' && $notifId > 0) {
        $conn->query("DELETE FROM notifications WHERE id = $notifId AND user_id = $userId");
    }
    // Xóa tất cả
    elseif ($action === 'delete_all') {
        $conn->query("DELETE FROM notifications WHERE user_id = $userId");
    }

    // Refresh lại trang (giữ nguyên tab và page)
    $redirectUrl = "notifications.php?tab=$tab";
    if ($page > 1) $redirectUrl .= "&page=$page";
    header("Location: " . $redirectUrl);
    exit;
}

// 1. Xây dựng câu WHERE cơ bản
$whereClause = "WHERE n.user_id = $userId";
if ($tab === 'unread') {
    $whereClause .= " AND n.is_read = 0";
}

// 2. Đếm tổng số để tính số trang
$countSql = "SELECT COUNT(*) as total FROM notifications n $whereClause";
$totalResult = $conn->query($countSql)->fetch_assoc();
$totalRecords = $totalResult['total'];
$totalPages = ceil($totalRecords / $limit);

// Nếu trang hiện tại lớn hơn tổng số trang, quay về trang 1
if ($page > $totalPages && $totalPages > 0) {
    header("Location: notifications.php?tab=$tab&page=1");
    exit;
}

// 3. Lấy dữ liệu phân trang
$sql = "SELECT n.*, r.report_code 
        FROM notifications n 
        LEFT JOIN reports r ON n.report_id = r.id 
        $whereClause
        ORDER BY n.created_at DESC
        LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
$notifications = $result->fetch_all(MYSQLI_ASSOC);

// Đếm số lượng chưa đọc (để hiển thị badge trên header)
$countUnread = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE user_id = $userId AND is_read = 0")->fetch_assoc()['c'];
?>

<link rel="stylesheet" href="assets/css/notifications.css">

<div class="container notif-page">
    <div class="notif-header">
        <h2>Thông báo <?php if($countUnread > 0): ?><span class="badge-count"><?= $countUnread ?></span><?php endif; ?></h2>
        
        <div class="notif-actions-global">
            <form method="post" style="display:inline;" onsubmit="return confirm('Đánh dấu tất cả là đã đọc?');">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn-text">Đánh dấu tất cả là đã đọc</button>
            </form>
            <span class="sep">|</span>
            <form method="post" style="display:inline;" onsubmit="return confirm('Xóa tất cả thông báo?');">
                <input type="hidden" name="action" value="delete_all">
                <button type="submit" class="btn-text text-danger">Xóa tất cả</button>
            </form>
        </div>
    </div>

    <div class="notif-tabs">
        <a href="notifications.php?tab=all" class="tab-item <?= $tab === 'all' ? 'active' : '' ?>">Tất cả</a>
        <a href="notifications.php?tab=unread" class="tab-item <?= $tab === 'unread' ? 'active' : '' ?>">Chưa đọc</a>
    </div>

    <div class="notif-list">
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <p>Bạn không có thông báo nào <?= $tab === 'unread' ? 'chưa đọc' : '' ?>.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <?php 
                    // Xác định class cho màu nền icon
                    $classType = 'default';
                    if ($notif['type'] === 'reply') { $classType = 'reply'; }
                    elseif ($notif['type'] === 'status') { $classType = 'status'; } 
                    elseif ($notif['type'] === 'assign') { $classType = 'assign'; }
                ?>
                <div class="notif-item <?= $notif['is_read'] == 0 ? 'unread' : '' ?>">
                    
                    <div class="notif-icon-box <?= $classType ?>">
                        <?php if ($notif['type'] === 'reply'): ?>
                            <svg class="notif-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <?php elseif ($notif['type'] === 'assign'): ?>
                            <svg class="notif-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                        <?php elseif ($notif['type'] === 'status'): ?>
                            <svg class="notif-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <?php else: ?>
                            <svg class="notif-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        <?php endif; ?>
                    </div>
                    
                    <div class="notif-content">
                        <a href="notif_redirect.php?id=<?= $notif['id'] ?>&rid=<?= $notif['report_id'] ?>" class="notif-link">
                            <div class="notif-message"><?= htmlspecialchars($notif['message']) ?></div>
                            <div class="notif-time"><?= date('H:i d/m/Y', strtotime($notif['created_at'])) ?></div>
                        </a>
                    </div>

                    <div class="notif-actions">
                        <?php if ($notif['is_read'] == 0): ?>
                            <form method="post" title="Đánh dấu đã đọc">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                                <button type="submit" class="btn-icon check-icon">
                                    <svg class="action-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" title="Đánh dấu là chưa đọc">
                                <input type="hidden" name="action" value="mark_unread">
                                <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                                <button type="submit" class="btn-icon unread-icon">
                                    <svg class="action-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <form method="post" title="Xóa thông báo" onsubmit="return confirm('Xóa thông báo này?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $notif['id'] ?>">
                            <button type="submit" class="btn-icon trash-icon">
                                <svg class="action-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&laquo; Trước</a>
                    <?php endif; ?>

                    <span>Trang <?= $page ?> / <?= $totalPages ?></span>

                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Sau &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>