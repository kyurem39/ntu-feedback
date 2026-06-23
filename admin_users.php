<?php
// public/admin_users.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

// CHECK QUYỀN ADMIN
if (!isset($_SESSION['user']) || (int)$_SESSION['user']['role_id'] !== 4) {
    header('Location: login.php');
    exit;
}

$msg = '';
$msg_type = '';

// XỬ LÝ FORM (Update & Lock)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    // Cập nhật thông tin
    if ($action === 'update_user') {
        $role_id = (int)$_POST['role_id'];
        $stmt = $conn->prepare("UPDATE users SET role_id = ? WHERE id = ?");
        $stmt->bind_param('ii', $role_id, $user_id); // Chỉ còn 2 tham số

        if ($stmt->execute()) {
            $msg = "Cập nhật phân quyền thành công.";
            $msg_type = "success";
        } else {
            $msg = "Lỗi: " . $conn->error;
            $msg_type = "error";
        }
        $stmt->close();
    }
    // Khóa/Mở khóa tài khoản
    elseif ($action === 'toggle_lock') {
        // Đảo ngược trạng thái is_locked
        $stmt = $conn->prepare("UPDATE users SET is_locked = NOT is_locked WHERE id = ?");
        $stmt->bind_param('i', $user_id);
        if ($stmt->execute()) {
            $msg = "Đã thay đổi trạng thái khóa tài khoản.";
            $msg_type = "success";
        }
        $stmt->close();
    }
}

// LẤY DỮ LIỆU BỘ LỌC
$role_filter = $_GET['role'] ?? '';
$search = trim($_GET['q'] ?? '');

// TRUY VẤN SQL
$sql = "SELECT u.*, r.name as role_name, r.code as role_code
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE 1=1";

if ($role_filter) {
    $sql .= " AND u.role_id = " . (int)$role_filter;
}
if ($search) {
    $esc_search = $conn->real_escape_string($search);
    $sql .= " AND (u.username LIKE '%$esc_search%' OR u.email LIKE '%$esc_search%' OR u.code LIKE '%$esc_search%')";
}

$sql .= " ORDER BY u.id DESC";
$users = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Lấy danh sách Roles cho dropdown
$roles = $conn->query("SELECT * FROM roles")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin.css">

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/includes/admin-nav.php'; ?>

    <main class="admin-main">
        <div class="dashboard-header-bar">
            <h2 class="page-title">Quản lý Người dùng</h2>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <section class="admin-toolbar">
            <form action="" method="GET" class="toolbar-form">
                <div class="search-group">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tên, mã sinh viên, email..." class="toolbar-input">
                </div>

                <div class="filter-group">
                    <select name="role" class="toolbar-select">
                        <option value="">-- Tất cả vai trò --</option>
                        <?php foreach($roles as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= $role_filter == $r['id'] ? 'selected' : '' ?>><?= $r['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="action-group">
                    <button type="submit" class="btn-primary btn-search">Tìm kiếm</button>
                    <?php if($search || $role_filter): ?>
                        <a href="admin_users.php" class="btn-clear" title="Xóa lọc">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã số</th>
                        <th>Thông tin tài khoản</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="6" class="text-center">Không tìm thấy người dùng nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($u['code'] ?? 'N/A') ?></code></td>
                            <td>
                                <div class="user-info-cell">
                                    <img src="<?= htmlspecialchars($u['avatar'] ?? 'assets/uploads/avatar/default.png') ?>" alt="Avt" class="avatar-small">
                                    <div class="user-text">
                                        <div class="user-name"><?= htmlspecialchars($u['username']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <span class="role-badge role-<?= strtolower($u['role_code']) ?>">
                                    <?= htmlspecialchars($u['role_name']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($u['is_locked']): ?>
                                    <span class="badge status-locked">Đã khóa</span>
                                <?php else: ?>
                                    <span class="badge status-active">Hoạt động</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button class="btn-icon-edit" onclick='openEditUserModal(<?= json_encode($u) ?>)' title="Sửa thông tin">
                                    ✏️
                                </button>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Bạn có chắc muốn <?= $u['is_locked'] ? 'MỞ KHÓA' : 'KHÓA' ?> tài khoản này?')">
                                    <input type="hidden" name="action" value="toggle_lock">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn-icon-lock <?= $u['is_locked'] ? 'unlock' : 'lock' ?>" title="<?= $u['is_locked'] ? 'Mở khóa' : 'Khóa tài khoản' ?>">
                                        <?= $u['is_locked'] ? '🔓' : '🔒' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<div id="editUserModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <h3>Phân quyền người dùng</h3>
        <form method="post">
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" id="modal_user_id">
            
            <div class="form-group">
                <label>Tài khoản</label>
                <input type="text" id="modal_username" class="form-input" disabled>
            </div>

            <div class="form-group">
                <label>Vai trò hệ thống</label>
                <select name="role_id" id="modal_role_id" class="form-input" required>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/admin_users.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>