<?php
// public/admin_settings.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

// CHECK QUYỀN ADMIN
if (!isset($_SESSION['user']) || (int)$_SESSION['user']['role_id'] !== 4) {
    header('Location: login.php');
    exit;
}

$currentUser = $_SESSION['user'];
$msg = '';
$msgType = '';

// XỬ LÝ FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $action = $_POST['action'] ?? '';
    
    // DELETE
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $table = '';
        if ($type === 'category') $table = 'categories';
        elseif ($type === 'priority') $table = 'priorities';
        elseif ($type === 'status') $table = 'statuses';

        if ($table) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $msg = 'Đã xóa dữ liệu thành công!';
                $msgType = 'success';
            } else {
                $msg = 'Lỗi xóa: ' . $conn->error;
                $msgType = 'error';
            }
            $stmt->close();
        }
    }

    // UPDATE
    elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);

        $table = '';
        if ($type === 'category') $table = 'categories';
        elseif ($type === 'priority') $table = 'priorities';
        elseif ($type === 'status') $table = 'statuses';

        if ($table) {
            $stmt = $conn->prepare("UPDATE $table SET name = ? WHERE id = ?");
            $stmt->bind_param('si', $name, $id);
            
            if ($stmt->execute()) {
                $msg = 'Cập nhật thành công!';
                $msgType = 'success';
            } else {
                $msg = 'Lỗi cập nhật: ' . $conn->error;
                $msgType = 'error';
            }
            $stmt->close();
        }
    }
    
    // ADD (Category)
    elseif ($action === 'add' && $type === 'category') {
        $code = trim($_POST['code']);
        $name = trim($_POST['name']);
        
        // Check trùng code
        $check = $conn->query("SELECT id FROM categories WHERE code = '$code'");
        if ($check->num_rows > 0) {
            $msg = 'Mã chuyên mục đã tồn tại!';
            $msgType = 'error';
        } else {
            // Không còn description
            $stmt = $conn->prepare("INSERT INTO categories (code, name) VALUES (?, ?)");
            $stmt->bind_param('ss', $code, $name);
            if ($stmt->execute()) {
                $msg = 'Thêm chuyên mục thành công!';
                $msgType = 'success';
            } else {
                $msg = 'Lỗi thêm mới: ' . $conn->error;
                $msgType = 'error';
            }
        }
    }
}

// LẤY DỮ LIỆU
$categories = $conn->query("SELECT * FROM categories ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$priorities = $conn->query("SELECT * FROM priorities ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$statuses   = $conn->query("SELECT * FROM statuses ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin.css">

<div class="admin-wrapper">
    
    <?php require_once __DIR__ . '/includes/admin-nav.php'; ?>

    <main class="admin-main">
        <div class="dashboard-header-bar">
            <h2 class="page-title">Cấu hình danh mục hệ thống</h2>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div class="settings-tabs">
            <button class="tab-btn active" onclick="openTab(event, 'tab-categories')">Chuyên mục</button>
            <button class="tab-btn" onclick="openTab(event, 'tab-priorities')">Độ ưu tiên</button>
            <button class="tab-btn" onclick="openTab(event, 'tab-statuses')">Trạng thái</button>
        </div>

        <div id="tab-categories" class="tab-content active">
            <div class="table-actions">
                <button class="btn-primary" onclick="openAddModal('category')">+ Thêm mới</button>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Mã</th>
                            <th>Tên hiển thị</th>
                            <th style="width: 120px;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= $cat['id'] ?></td>
                            <td><code><?= htmlspecialchars($cat['code']) ?></code></td>
                            <td><?= htmlspecialchars($cat['name']) ?></td>
                            <td>
                                <button class="btn-icon-edit" title="Sửa"
                                    onclick='openEditModal("category", <?= json_encode($cat) ?>)'>
                                    ✏️
                                </button>
                                <button class="btn-icon-delete" title="Xóa"
                                    onclick="confirmDelete('category', <?= $cat['id'] ?>)">
                                    🗑️
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-priorities" class="tab-content">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Mã</th>
                            <th>Tên hiển thị</th>
                            <th style="width: 120px;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($priorities as $p): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td><code><?= htmlspecialchars($p['code']) ?></code></td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td>
                                <button class="btn-icon-edit" title="Sửa"
                                    onclick='openEditModal("priority", <?= json_encode($p) ?>)'>
                                    ✏️
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-statuses" class="tab-content">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Mã</th>
                            <th>Tên hiển thị</th>
                            <th style="width: 120px;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statuses as $s): ?>
                        <tr>
                            <td><?= $s['id'] ?></td>
                            <td><code><?= htmlspecialchars($s['code']) ?></code></td>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td>
                                <button class="btn-icon-edit" title="Sửa"
                                    onclick='openEditModal("status", <?= json_encode($s) ?>)'>
                                    ✏️
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3 id="modalTitle">Chỉnh sửa</h3>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="type" id="editType">
            <input type="hidden" name="id" id="editId">
            
            <div class="form-group">
                <label>Mã</label>
                <input type="text" id="editCode" class="form-input" disabled style="background: whitesmoke; color: gray;">
            </div>

            <div class="form-group">
                <label>Tên hiển thị</label>
                <input type="text" name="name" id="editName" class="form-input" required>
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn-primary">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<div id="addModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeAddModal()">&times;</span>
        <h3>Thêm mới Chuyên mục</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="type" value="category">
            
            <div class="form-group">
                <label>Mã</label>
                <input type="text" name="code" class="form-input" required pattern="[a-zA-Z0-9_]+" placeholder="vd: an_ninh">
            </div>

            <div class="form-group">
                <label>Tên hiển thị</label>
                <input type="text" name="name" class="form-input" required placeholder="vd: An ninh trật tự">
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn-primary">Thêm mới</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteForm" method="post" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="type" id="deleteType">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="assets/js/admin_settings.js"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
$conn->close();
?>