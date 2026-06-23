<?php
// public/admin_assignments.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

// Kiểm tra quyền Admin (role_id = 4)
if (!isset($_SESSION['user']) || (int)$_SESSION['user']['role_id'] !== 4) {
    header('Location: login.php');
    exit;
}

// Kết nối bảng assignments với reports và các bảng danh mục
$sql = "SELECT a.assigned_at, 
               r.id as report_id, r.report_code, r.title as report_title,
               u_to.username as assignee_name,
               u_by.username as assigner_name,
               c.name as category_name,
               p.name as priority_name
        FROM assignments a
        JOIN reports r ON a.report_id = r.id
        LEFT JOIN users u_to ON a.assigned_to = u_to.id
        LEFT JOIN users u_by ON a.assigned_by = u_by.id
        LEFT JOIN categories c ON r.category_id = c.id
        LEFT JOIN priorities p ON r.priority_id = p.id
        ORDER BY a.assigned_at DESC";

$assignments = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin.css">

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/includes/admin-nav.php'; ?>

    <main class="admin-main">
        <div class="dashboard-header-bar">
            <h2 class="page-title">Giám sát Phân công</h2>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã PA</th>
                        <th>Tiêu đề</th>
                        <th>Người xử lý</th>
                        <th>Người phân công</th>
                        <th>Danh mục</th>
                        <th>Độ ưu tiên</th>
                        <th>Ngày giao</th>
                        <th class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignments)): ?>
                        <tr><td colspan="8" class="text-center">Chưa có dữ liệu phân công.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignments as $row): ?>
                        <tr class="data-row">
                            <td><code><?= htmlspecialchars($row['report_code']) ?></code></td>
                            <td class="table-title-cell"><?= htmlspecialchars($row['report_title']) ?></td>
                            <td><span class="user-tag assignee"><?= htmlspecialchars($row['assignee_name']) ?></span></td>
                            <td><span class="user-tag assigner"><?= htmlspecialchars($row['assigner_name'] ?? 'Hệ thống') ?></span></td>
                            <td><?= htmlspecialchars($row['category_name'] ?? 'Chưa phân loại') ?></td>
                            <td>
                                <span class="badge priority-<?= strtolower($row['priority_name'] == 'Cao' ? 'high' : 'normal') ?>">
                                    <?= htmlspecialchars($row['priority_name'] ?? 'N/A') ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['assigned_at'])) ?></td>
                            <td class="text-center">
                                <a href="report_manage.php?rid=<?= urlencode($row['report_id']) ?>" class="btn-primary" title="Quản lý chi tiết">
                                    Quản lý
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
$conn->close(); 
?>