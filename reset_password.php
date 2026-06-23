<?php
// public/reset_password.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// Check token từ URL
$token = isset($_GET['token']) ? $_GET['token'] : '';
$email = isset($_GET['email']) ? $_GET['email'] : '';
$isValidLink = false;
$errorMsg = '';
$successMsg = '';

// Nếu không có token hoặc email trên URL, và cũng không phải đang submit form
if (empty($token) || empty($email)) {
    $errorMsg = 'Liên kết không hợp lệ hoặc thiếu thông tin.';
} else {
    // Kiểm tra trong database xem token có hợp lệ không
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_expiry > NOW() LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('ss', $email, $token);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $isValidLink = true;
        } else {
            $errorMsg = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.';
        }
        $stmt->close();
    } else {
        $errorMsg = 'Lỗi kết nối hệ thống.';
    }
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValidLink) {
    // Tạo CSRF token nếu chưa có
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errorMsg = 'Lỗi xác thực form (CSRF). Vui lòng tải lại trang.';
    } else {
        $pass = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if (strlen($pass) < 6) {
            $errorMsg = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($pass !== $confirm) {
            $errorMsg = 'Mật khẩu xác nhận không khớp.';
        } else {
            // Mọi thứ OK -> Cập nhật vào DB
            $newHash = password_hash($pass, PASSWORD_DEFAULT);
            
            // Cập nhật mật khẩu mới VÀ xóa token
            $update = $conn->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expiry = NULL WHERE email = ? AND reset_token = ?");
            if ($update) {
                $update->bind_param('sss', $newHash, $email, $token);
                if ($update->execute()) {
                    $successMsg = 'Mật khẩu đã được thay đổi thành công!';
                    $isValidLink = false; // Ẩn form đi để hiện thông báo thành công
                } else {
                    $errorMsg = 'Lỗi khi cập nhật mật khẩu. Vui lòng thử lại.';
                }
                $update->close();
            }
        }
    }
}

// Tạo CSRF token cho form
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
?>

<link rel="stylesheet" href="assets/css/login.css">

<div class="container login-page">
    <div class="login-card">
        
        <div class="login-card-logo">
            <img src="assets/uploads/system/logo.png" alt="Logo NTU Feedback" class="login-card-logo-img">
        </div>

        <h2 class="login-card-title">Đặt lại mật khẩu</h2>

        <?php if ($successMsg): ?>
            <div class="auth-alert auth-alert-success" style="background: #e8f5e9; color: #2e7d32; padding: 15px; border-radius: 4px; text-align: center;">
                <p style="margin-bottom: 15px;"><?= $successMsg ?></p>
                <a href="login.php" class="btn-primary login-form-btn" style="display: inline-block; text-decoration: none; padding: 10px 20px;">Đăng nhập ngay</a>
            </div>

        <?php elseif (!$isValidLink && $errorMsg): ?>
            <div class="auth-alert auth-alert-error" style="background: #ffebee; color: #c62828; padding: 15px; border-radius: 4px; text-align: center;">
                <p style="margin-bottom: 15px;"><?= htmlspecialchars($errorMsg) ?></p>
                <a href="forgot_password.php" class="login-form-link">Gửi lại yêu cầu mới</a>
            </div>

        <?php elseif ($isValidLink): ?>
            
            <?php if ($errorMsg): ?>
                <div class="auth-alert auth-alert-error">
                    <?= htmlspecialchars($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="login-form-group">
                    <div class="login-form-label-wrapper">
                        <label class="login-form-label" for="password">Mật khẩu mới</label>
                    </div>
                    <div class="password-input-wrapper">
                        <input type="password" name="password" id="password" class="login-form-input password-input" required autofocus placeholder="Tối thiểu 6 ký tự">
                        <button type="button" class="password-toggle-btn" onclick="togglePass('password', this)" aria-label="Hiện mật khẩu">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07-2.3 2.3"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login-form-group">
                    <div class="login-form-label-wrapper">
                        <label class="login-form-label" for="confirm_password">Xác nhận mật khẩu</label>
                    </div>
                    <div class="password-input-wrapper">
                        <input type="password" name="confirm_password" id="confirm_password" class="login-form-input password-input" required placeholder="Nhập lại chính xác">
                        <button type="button" class="password-toggle-btn" onclick="togglePass('confirm_password', this)" aria-label="Hiện mật khẩu">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07-2.3 2.3"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login-form-actions">
                    <button type="submit" class="btn-primary login-form-btn login-form-btn--full">Lưu mật khẩu</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/register.js"></script>

<?php
if (isset($conn) && $conn) $conn->close();
require_once __DIR__ . '/includes/footer.php';
?>