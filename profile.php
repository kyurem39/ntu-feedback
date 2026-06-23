<?php
// public/profile.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// Bắt buộc đăng nhập
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$viewerId   = (int)$_SESSION['user']['id'];
$viewerRole = (int)($_SESSION['user']['role_id'] ?? 1);
$targetId   = isset($_GET['id']) && (int)$_GET['id'] > 0 ? (int)$_GET['id'] : $viewerId;
$isOwnProfile = ($viewerId === $targetId);

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$messages = ['success' => [], 'error' => []];
$activeTab = 'infoTab';

// XỬ LÝ FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {
    $action = $_POST['action'] ?? '';

    // Kiểm tra CSRF
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $csrf) {
        $messages['error'][] = 'Lỗi bảo mật (CSRF).';
    } else {
        // Cập nhật thông tin
        if ($action === 'update_info') {
            $activeTab = 'infoTab'; // Giữ ở tab Thông tin
  
            $fullname = trim($_POST['username']); 
            $email = trim($_POST['email']);
            $receiveEmail = isset($_POST['receive_email']) ? 1 : 0;
            $hideHistory  = isset($_POST['hide_history']) ? 1 : 0;

            $qCurrent = $conn->prepare("SELECT username, email, receive_email, hide_history FROM users WHERE id = ?");
            $qCurrent->bind_param('i', $targetId);
            $qCurrent->execute();
            $curData = $qCurrent->get_result()->fetch_assoc();
            $qCurrent->close();

            if (empty($fullname) || empty($email)) {
                $messages['error'][] = 'Tên và Email không được để trống.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $messages['error'][] = 'Email không hợp lệ.';
            } elseif (
                $fullname === $curData['username'] && 
                $email === $curData['email'] && 
                $receiveEmail == $curData['receive_email'] &&
                $hideHistory == $curData['hide_history']
            ) {
                $messages['error'][] = 'Thông tin không có thay đổi.';
            } else {
                $check = $conn->prepare("SELECT id, email, username FROM users WHERE (email = ? OR username = ?) AND id != ?");
                $check->bind_param('ssi', $email, $fullname, $targetId);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                     $messages['error'][] = 'Email hoặc Tên đăng nhập đã tồn tại.';
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, receive_email = ?, hide_history = ? WHERE id = ?");
                    $stmt->bind_param('ssiii', $fullname, $email, $receiveEmail, $hideHistory, $targetId);
                    if ($stmt->execute()) {
                        $messages['success'][] = 'Cập nhật thông tin thành công.';
                        $_SESSION['user']['username'] = $fullname;
                        $_SESSION['user']['email'] = $email;
                    }
                }
            }
        }
        
        // Đổi mật khẩu
        elseif ($action === 'change_password') {
            $activeTab = 'passTab'; // Chuyển sang tab Mật khẩu

            $oldPass = $_POST['old_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            $q = $conn->query("SELECT password_hash FROM users WHERE id = $targetId");
            $userRow = $q->fetch_assoc();

            if (!password_verify($oldPass, $userRow['password_hash'])) {
                $messages['error'][] = 'Mật khẩu hiện tại không chính xác.';
            } elseif (strlen($newPass) < 6) {
                $messages['error'][] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            } elseif ($newPass !== $confirmPass) {
                $messages['error'][] = 'Mật khẩu xác nhận không khớp.';
            } else {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->bind_param('si', $newHash, $targetId);
                if ($stmt->execute()) {
                    $messages['success'][] = 'Đổi mật khẩu thành công.';
                }
            }
        }
    
        // Đổi Avatar
        elseif ($action === 'update_avatar') {
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $fileName = $_FILES['avatar']['name'];
                $fileSize = $_FILES['avatar']['size'];
                $fileTmp = $_FILES['avatar']['tmp_name'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed)) {
                    $messages['error'][] = 'Chỉ chấp nhận file ảnh (JPG, PNG, WEBP).';
                } elseif ($fileSize > 2 * 1024 * 1024) {
                    $messages['error'][] = 'Dung lượng ảnh không được quá 2MB.';
                } else {
                    $newFileName = 'avatar_' . $targetId . '_' . time() . '.' . $ext;
                    $uploadPath = 'assets/uploads/avatar/' . $newFileName;
                    if (!file_exists('assets/uploads/avatar')) mkdir('assets/uploads/avatar', 0777, true);

                    if (move_uploaded_file($fileTmp, $uploadPath)) {
                        $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                        $stmt->bind_param('si', $uploadPath, $targetId);
                        if ($stmt->execute()) {
                            $messages['success'][] = 'Cập nhật ảnh đại diện thành công.';
                            $_SESSION['user']['avatar'] = $uploadPath;
                        }
                    } else {
                        $messages['error'][] = 'Không thể lưu file ảnh.';
                    }
                }
            }
        }
    }
}

// LẤY DỮ LIỆU NGƯỜI DÙNG
$uQuery = $conn->prepare("SELECT * FROM users WHERE id = ?");
$uQuery->bind_param('i', $targetId);
$uQuery->execute();
$userData = $uQuery->get_result()->fetch_assoc();

// Quyền xem lịch sử
$canViewHistory = false;
if ($isOwnProfile) {
    $canViewHistory = true;
} elseif ((int)$userData['hide_history'] === 0) {
    $canViewHistory = true;
}

// Lấy lịch sử
$history = [];
if ($canViewHistory) {
    $hQuery = $conn->query("SELECT r.*, s.name as status_name, s.code as status_code 
                            FROM reports r LEFT JOIN statuses s ON r.current_status_id = s.id 
                            WHERE r.user_id = $targetId ORDER BY r.created_at DESC");
    $history = $hQuery->fetch_all(MYSQLI_ASSOC);
}
?>

<link rel="stylesheet" href="assets/css/profile.css">

<div class="container profile-page">
    
    <div class="profile-sidebar">
        <div class="history-header">
                <h2>Hồ sơ</h2>
            </div>
        <div class="profile-card">
            <div class="avatar-section">
                <div class="avatar-wrapper">
                    <img src="<?= !empty($userData['avatar']) ? $userData['avatar'] : 'assets/uploads/avatar/default.png' ?>" alt="Avatar" class="profile-avatar">
                    <?php if ($isOwnProfile): ?>
                        <form method="post" enctype="multipart/form-data" id="avatarForm">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="action" value="update_avatar">
                            <label for="avatarInput" class="avatar-upload-btn" title="Đổi ảnh đại diện">
                                <svg class="avatar-upload-btn-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                </svg>
                            </label>
                            <input type="file" name="avatar" id="avatarInput" accept="image/*" hidden>
                        </form>
                    <?php endif; ?>
                </div>
                <h3 class="profile-name"><?= htmlspecialchars($userData['username']) ?></h3>
                <p class="profile-role">
                    <?php 
                        if ($userData['role_id'] == 4) echo 'Quản trị viên';
                        elseif ($userData['role_id'] == 3) echo 'Cán bộ quản lý';
                        else echo 'Sinh viên';
                    ?>
                </p>
            </div>
        </div>

        <?php if (!empty($messages['error'])): ?>
            <div class="alert alert-error">
                <?php foreach($messages['error'] as $msg) echo "<div>$msg</div>"; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($messages['success'])): ?>
            <div class="alert alert-success">
                <?php foreach($messages['success'] as $msg) echo "<div>$msg</div>"; ?>
            </div>
        <?php endif; ?>

        <div class="profile-card">
            
            <?php if ($isOwnProfile): ?>
                <div class="tabs-control">
                    <button class="tab-btn <?= $activeTab === 'infoTab' ? 'active' : '' ?>" onclick="openTab(event, 'infoTab')">Thông tin</button>
                    <button class="tab-btn <?= $activeTab === 'passTab' ? 'active' : '' ?>" onclick="openTab(event, 'passTab')">Mật khẩu</button>
                </div>
            <?php else: ?>
                <div class="tabs-control">
                    <button class="tab-btn active" style="cursor: default;">Thông tin cá nhân</button>
                </div>
            <?php endif; ?>


            <div id="infoTab" class="tab-content <?= $activeTab === 'infoTab' ? 'active' : '' ?>">
                
                <?php if ($isOwnProfile): ?>
                    <form method="post" class="profile-form">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="action" value="update_info">
                        
                        <div class="form-group">
                            <label>Mã tài khoản</label>
                            <input type="text" value="<?= htmlspecialchars($userData['code']) ?>" disabled class="input-disabled">
                        </div>
                        <div class="form-group">
                            <label>Tên đăng nhập</label>
                            <input type="text" name="username" value="<?= htmlspecialchars($userData['username']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($userData['email']) ?>" required>
                        </div>
                        
                        <div class="checkbox-group-wrapper">
                            <div class="form-group-checkbox">
                                <input type="checkbox" name="receive_email" id="receive_email" value="1" <?= (int)$userData['receive_email'] === 1 ? 'checked' : '' ?>>
                                <label for="receive_email">Nhận thông báo qua Email</label>
                            </div>
                            <div class="form-group-checkbox">
                                <input type="checkbox" name="hide_history" id="hide_history" value="1" <?= (int)$userData['hide_history'] === 1 ? 'checked' : '' ?>>
                                <label for="hide_history">Ẩn lịch sử phản ánh với người khác</label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary btn-full">Lưu thay đổi</button>
                    </form>

                <?php else: ?>
                    <div class="profile-view-list">
                        <div class="view-item">
                            <span class="view-label">Mã tài khoản</span>
                            <span class="view-value"><?= htmlspecialchars($userData['code']) ?></span>
                        </div>
                        
                        <div class="view-item">
                            <span class="view-label">Tên đăng nhập</span>
                            <span class="view-value"><?= htmlspecialchars($userData['username']) ?></span>
                        </div>
                        
                        <div class="view-item">
                            <span class="view-label">Email</span>
                            <?php if (!empty($userData['email'])): ?>
                                <a href="mailto:<?= htmlspecialchars($userData['email']) ?>" class="view-value view-link">
                                    <?= htmlspecialchars($userData['email']) ?>
                                </a>
                            <?php else: ?>
                                <span class="view-value" style="color:gray;">(Chưa cập nhật)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <?php if ($isOwnProfile): ?>
                <div id="passTab" class="tab-content <?= $activeTab === 'passTab' ? 'active' : '' ?>">
                    <form method="post" class="profile-form">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label>Mật khẩu hiện tại</label>
                            <input type="password" name="old_password" required>
                        </div>
                        <div class="form-group">
                            <label>Mật khẩu mới</label>
                            <input type="password" name="new_password" required placeholder="Tối thiểu 6 ký tự">
                        </div>
                        <div class="form-group">
                            <label>Nhập lại mật khẩu mới</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn-secondary btn-full">Đổi mật khẩu</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile-main">
        <div class="history-header">
            <h2>Lịch sử phản ánh</h2>
            <span class="badge-count"><?= count($history) ?></span>
        </div>

        <?php if ($canViewHistory): ?>
            
            <div class="history-list-wrapper">
                <?php if (empty($history)): ?>
                    <div class="empty-state">
                        <p>Chưa có phản ánh nào.</p>
                         <?php if ($isOwnProfile): ?><a href="report_create.php" class="btn-primary">Gửi phản ánh</a><?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Mã</th>
                                    <th>Tiêu đề</th>
                                    <th>Ngày gửi</th>
                                    <th>Trạng thái</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $rpt): ?>
                                    <tr>
                                        <td><strong>#<?= htmlspecialchars($rpt['report_code']) ?></strong></td>
                                        <td><div class="cell-title"><?= htmlspecialchars($rpt['title']) ?></div></td>
                                        <td><?= date('d/m/Y', strtotime($rpt['created_at'])) ?></td>
                                        <td>
                                            <?php
                                                $sCode = $rpt['status_code'];
                                                $color = 'gray';
                                                if($sCode=='new') $color='royalblue';
                                                if($sCode=='approved') $color='orange';
                                                if($sCode=='processing') $color='dodgerblue';
                                                if($sCode=='resolved') $color='limegreen';
                                                if($sCode=='rejected') $color='crimson';
                                            ?>
                                            <span class="status-badge" style="background:<?=$color?>"><?= htmlspecialchars($rpt['status_name']) ?></span>
                                        </td>
                                        <td><a href="report_view.php?rid=<?= $rpt['id'] ?>" class="btn-view">Xem</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="history-list-wrapper empty-state">
                <div style="font-size: 48px; margin-bottom: 10px;">🔒</div>
                <h3>Thông tin riêng tư</h3>
                <p>Người dùng đã ẩn lịch sử hoạt động.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/profile.js"></script>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>