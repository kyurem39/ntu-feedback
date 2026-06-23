<?php
// public/report_manage.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

$rid = isset($_GET['rid']) ? (int)$_GET['rid'] : 0;
$userId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;
$role = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : 0;

// Lấy thông tin người đang được phân công gần nhất
$assignQuery = $conn->query("SELECT assigned_to FROM assignments WHERE report_id = $rid ORDER BY assigned_at DESC LIMIT 1");
$assignData = $assignQuery->fetch_assoc();
$assignedId = $assignData ? (int)$assignData['assigned_to'] : 0;

// Admin (4), Staff (3), Chính người đang được phân công (assignedId)
$isAssigned = ($assignedId === $userId);
$isAdminOrStaff = ($role === 4 || $role === 3);
$canUpdateStatus = ($isAdminOrStaff || $isAssigned);

// Cho phép vào nếu là Admin, Staff, người được phân công
if (!$isAdminOrStaff && !$isAssigned) {
    echo '<div class="container"><div class="alert alert-error">Bạn không có quyền truy cập hồ sơ xử lý này.</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Cập nhật phân loại
    if ($action === 'update_info') {
        if (!$isAdminOrStaff) {
             $msg = 'Bạn không có quyền thay đổi phân loại.';
             $msgType = 'error';
        } else {
            $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            $prioId = !empty($_POST['priority_id']) ? (int)$_POST['priority_id'] : null;
            
            $curQuery = $conn->query("SELECT category_id, priority_id FROM reports WHERE id = $rid");
            $current = $curQuery->fetch_assoc();

            if ((int)$current['category_id'] === (int)$catId && (int)$current['priority_id'] === (int)$prioId) {
                $msg = 'Thông tin phân loại không có thay đổi.';
                $msgType = 'info';
            } else {
                $stmt = $conn->prepare("UPDATE reports SET category_id = ?, priority_id = ? WHERE id = ?");
                $stmt->bind_param('iii', $catId, $prioId, $rid);
                if ($stmt->execute()) {
                    $msg = 'Đã cập nhật thông tin phân loại.';
                    $msgType = 'success';
                } else {
                    $msg = 'Lỗi cập nhật: ' . $conn->error;
                    $msgType = 'error';
                }
                $stmt->close();
            }
        }
    }

    // Phân công cán bộ
    elseif ($action === 'assign_staff') {
        if (!$isAdminOrStaff) {
            $msg = 'Bạn không có quyền phân công.';
            $msgType = 'error';
        } else {
            $staffId = !empty($_POST['staff_id']) ? (int)$_POST['staff_id'] : null;
            $adminId = $_SESSION['user']['id'];
            
            if ($staffId) {
                $checkAssign = $conn->query("SELECT assigned_to FROM assignments WHERE report_id = $rid ORDER BY assigned_at DESC LIMIT 1");
                $lastAssign = $checkAssign->fetch_assoc();

                if ($lastAssign && (int)$lastAssign['assigned_to'] === $staffId) {
                    $msg = 'Cán bộ này đang phụ trách rồi.';
                    $msgType = 'info';
                } else {
                    $stmt = $conn->prepare("INSERT INTO assignments (report_id, assigned_to, assigned_by) VALUES (?, ?, ?)");
                    $stmt->bind_param('iii', $rid, $staffId, $adminId);
                    
                    if ($stmt->execute()) {
                        // Cập nhật lại biến $assignedId và $isAssigned
                        $assignedId = $staffId;
                        
                        $qCode = $conn->query("SELECT report_code FROM reports WHERE id = $rid");
                        $rCode = $qCode->fetch_assoc();
                        $codeStr = $rCode ? $rCode['report_code'] : $rid;

                        $msg = 'Đã phân công cán bộ phụ trách.';
                        $msgType = 'success';
                        
                        create_notification($conn, $staffId, $rid, 'assign', 'Bạn được phân công xử lý phản ánh #' . $codeStr);
                        
                        // Auto update status
                        $conn->query("UPDATE reports SET current_status_id = (SELECT id FROM statuses WHERE code='acknowledged' LIMIT 1) WHERE id=$rid AND current_status_id = (SELECT id FROM statuses WHERE code='new' LIMIT 1)");
                    } else {
                        $msg = 'Lỗi phân công: ' . $conn->error;
                        $msgType = 'error';
                    }
                    $stmt->close();
                }
            }
        }
    }

    // Cập nhật trạng thái xử lý
    elseif ($action === 'update_status') {
        if (!$canUpdateStatus) {
            $msg = 'Bạn không có quyền cập nhật trạng thái này (Chỉ dành cho Admin, Cán bộ hoặc Người được phân công).';
            $msgType = 'error';
        } else {
            $statusId = (int)$_POST['status_id'];
            $note = trim($_POST['note']);
            $userId = $_SESSION['user']['id'];

            $curStatQuery = $conn->query("SELECT current_status_id FROM reports WHERE id = $rid");
            $curStat = $curStatQuery->fetch_assoc();

            if ($curStat && (int)$curStat['current_status_id'] === $statusId) {
                $msg = 'Trạng thái mới trùng với trạng thái hiện tại.';
                $msgType = 'info';
            } else {
                $stmt = $conn->prepare("UPDATE reports SET current_status_id = ? WHERE id = ?");
                $stmt->bind_param('ii', $statusId, $rid);
                
                if ($stmt->execute()) {
                    $stmt2 = $conn->prepare("INSERT INTO report_status (report_id, status_id, changed_by, note) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param('iiis', $rid, $statusId, $userId, $note);
                    $stmt2->execute();
                    $stmt2->close();

                    $qInfo = $conn->query("SELECT user_id, report_code FROM reports WHERE id = $rid");
                    $rInfo = $qInfo->fetch_assoc();

                    $msg = 'Đã cập nhật tiến độ xử lý.';
                    $msgType = 'success';
                    $ownerId = $rInfo['user_id'];

                    if ($rInfo && $ownerId) {
                        create_notification($conn, $rInfo['user_id'], $rid, 'status', 'Phản ánh #' . $rInfo['report_code'] . ' của bạn đã cập nhật trạng thái mới.');
                    }
                } else {
                    $msg = 'Lỗi cập nhật trạng thái.';
                    $msgType = 'error';
                }
                $stmt->close();
            }
        }
    }

    // Xóa phản ánh (ADMIN)
    elseif ($action === 'delete_report') {
        if ($role !== 4) {
             $msg = 'Chỉ Quản trị viên mới có quyền xóa phản ánh.';
             $msgType = 'error';
        } else {
            $reason = trim($_POST['reason'] ?? 'Vi phạm quy định');
            
            // Lấy thông tin chủ bài viết để gửi thông báo trước khi xóa
            $qInfo = $conn->query("SELECT user_id, report_code FROM reports WHERE id = $rid");
            $rInfo = $qInfo->fetch_assoc();

            if ($rInfo) {
                // Gửi thông báo cho chủ sở hữu
                $notifMsg = "Phản ánh #{$rInfo['report_code']} của bạn đã bị xóa bởi Quản trị viên. Lý do: $reason";
                create_notification($conn, $rInfo['user_id'], null, 'system', $notifMsg);

                // Xóa Report
                $stmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
                $stmt->bind_param('i', $rid);
                
                if ($stmt->execute()) {
                    // Xóa xong chuyển hướng về trang danh sách
                    echo "<script>alert('Đã xóa phản ánh thành công!'); window.location.href='report_list.php';</script>";
                    exit;
                } else {
                    $msg = 'Lỗi hệ thống khi xóa: ' . $conn->error;
                    $msgType = 'error';
                }
                $stmt->close();
            } else {
                 $msg = 'Không tìm thấy dữ liệu phản ánh để xóa.';
                 $msgType = 'error';
            }
        }
    }
}

// LẤY DỮ LIỆU HIỂN THỊ
$stmt = $conn->prepare("SELECT r.*, u.username AS reporter_name, s.code AS status_code 
                        FROM reports r 
                        LEFT JOIN users u ON r.user_id = u.id 
                        LEFT JOIN statuses s ON r.current_status_id = s.id
                        WHERE r.id = ?");
$stmt->bind_param('i', $rid);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$report) {
    echo '<div class="container"><div class="alert alert-error">Không tìm thấy phản ánh.</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$cats = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);
$prios = $conn->query("SELECT * FROM priorities")->fetch_all(MYSQLI_ASSOC);
$stats = $conn->query("SELECT * FROM statuses")->fetch_all(MYSQLI_ASSOC);
$staffs = $conn->query("SELECT id, username, email FROM users WHERE role_id IN (2, 3, 4)")->fetch_all(MYSQLI_ASSOC);

// Lấy tên người phụ trách (để hiển thị)
$assigneeName = 'Chưa có';
if ($assignedId > 0) {
    $resName = $conn->query("SELECT username FROM users WHERE id = $assignedId")->fetch_assoc();
    if ($resName) $assigneeName = $resName['username'];
}

$history_query = "SELECT rs.*, s.name AS status_name, u.username AS changer_name 
                  FROM report_status rs 
                  JOIN statuses s ON rs.status_id = s.id 
                  LEFT JOIN users u ON rs.changed_by = u.id 
                  WHERE rs.report_id = $rid 
                  ORDER BY rs.changed_at DESC";
$history = $conn->query($history_query)->fetch_all(MYSQLI_ASSOC);
?>

<link rel="stylesheet" href="assets/css/report_manage.css">

<div class="container manage-page">
    
    <div class="manage-header">
        <h2 class="manage-title">Xử lý phản ánh #<?= htmlspecialchars($report['report_code'] ?? $report['id']) ?></h2>
        <a href="report_view.php?rid=<?= $rid ?>" class="btn-secondary">Xem chi tiết phản ánh</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?=$msgType?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="manage-grid">
        
        <div class="manage-col-left">
            <div class="manage-card">
                <h3 class="card-title">Nội dung</h3>
                <div class="info-row"><strong>Tiêu đề:</strong> <?= htmlspecialchars($report['title']) ?></div>
                <div class="info-row"><strong>Người gửi:</strong> <?= htmlspecialchars($report['reporter_name'] ?? 'Ẩn danh') ?></div>
                <div class="info-row"><strong>Ngày gửi:</strong> <?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></div>
                <div class="info-content"><?= nl2br(htmlspecialchars($report['content'])) ?></div>
            </div>
            
            <div class="manage-card">
                <h3 class="card-title">Lịch sử trạng thái</h3>
                <?php if (empty($history)): ?>
                    <p class="empty-text">Chưa có lịch sử.</p>
                <?php else: ?>
                    <div class="status-timeline">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <span class="timeline-date"><?= date('H:i - d/m/Y', strtotime($h['changed_at'])) ?></span>
                                <h4 class="timeline-title"><?= htmlspecialchars($h['status_name']) ?></h4>
                                <div class="timeline-meta">Bởi: <?= htmlspecialchars($h['changer_name'] ?? 'Hệ thống') ?></div>
                                <?php if (!empty($h['note'])): ?><div class="timeline-note"><?= nl2br(htmlspecialchars($h['note'])) ?></div><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="manage-col-right">
            
            <?php if ($isAdminOrStaff): ?>
            <div class="manage-card highlight-card">
                <h3 class="card-title">1. Phân loại</h3>
                <form method="post">
                    <input type="hidden" name="action" value="update_info">
                    <div class="form-group">
                        <label class="form-label">Chuyên mục</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Chưa phân loại --</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $report['category_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Độ ưu tiên</label>
                        <select name="priority_id" class="form-select">
                            <option value="">-- Chưa thiết lập --</option>
                            <?php foreach ($prios as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $report['priority_id'] == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-secondary btn-full">Cập nhật</button>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($isAdminOrStaff): ?>
            <div class="manage-card">
                <h3 class="card-title">2. Phân công xử lý</h3>
                <div class="current-assignee">Đang phụ trách: <strong><?= htmlspecialchars($assigneeName) ?></strong></div>
                <form method="post">
                    <input type="hidden" name="action" value="assign_staff">
                    <div class="form-group">
                        <label class="form-label">Người phụ trách:</label>
                        <select name="staff_id" class="form-select" required>
                            <option value="">-- Chọn cán bộ --</option>
                            <?php foreach ($staffs as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $assignedId == $s['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['username']) ?> (<?= htmlspecialchars($s['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-secondary btn-full">Phân công</button>
                </form>
            </div>
            <?php else: ?>
                <div class="manage-card">
                    <h3 class="card-title">Người phụ trách</h3>
                    <p>Đang giao cho: <strong><?= htmlspecialchars($assigneeName) ?></strong></p>
                </div>
            <?php endif; ?>

            <div class="manage-card status-card">
                <h3 class="card-title">3. Cập nhật tiến độ</h3>
                
                <?php if ($canUpdateStatus): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="update_status">
                        <div class="form-group">
                            <label class="form-label">Trạng thái</label>
                            <select name="status_id" class="form-select status-select" required>
                                <?php foreach ($stats as $st): ?>
                                    <option value="<?= $st['id'] ?>" <?= $report['current_status_id'] == $st['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($st['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ghi chú</label>
                            <textarea name="note" class="form-input" rows="2" placeholder="Ghi chú xử lý..."></textarea>
                        </div>
                        <button type="submit" class="btn-primary btn-full">Cập nhật trạng thái</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" style="margin-bottom:0;">
                        Bạn không có quyền cập nhật trạng thái hồ sơ này.
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($role === 4): ?>
            <div class="manage-card manage-danger">
                <h3 class="card-title danger-title">Xóa phản ánh</h3>

                <p class="danger-desc">
                    Hành động này sẽ xóa vĩnh viễn phản ánh này khỏi hệ thống và gửi thông báo cho người dùng.
                </p>

                <form method="post"
                    onsubmit="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa phản ánh này? Hành động này KHÔNG THỂ hoàn tác!');">

                    <input type="hidden" name="action" value="delete_report">

                    <div class="form-group">
                        <label class="form-label danger-label">Lý do xóa:</label>
                        <input
                            type="text"
                            name="reason"
                            class="form-input danger-input"
                            placeholder="VD: Nội dung vi phạm, Spam..."
                            required
                        >
                    </div>

                    <button type="submit" class="btn-danger btn-full">
                        Xóa phản ánh này
                    </button>
                </form>
            </div>
            <?php endif; ?>


        </div>
    </div>
</div>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>