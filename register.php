<?php
// public/register.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// CSRF token helper
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = null;

// sticky inputs
$input = [
    'code' => '',
    'username' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic CSRF check
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Yêu cầu không hợp lệ.';
    } else {
        $input['code'] = isset($_POST['code']) ? trim($_POST['code']) : '';
        $input['username'] = isset($_POST['username']) ? trim($_POST['username']) : '';
        $input['email'] = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $password2 = isset($_POST['password2']) ? $_POST['password2'] : '';

        // validation
        if ($input['code'] === '') $errors[] = 'Mã (code) không được để trống.';
        if ($input['username'] === '') $errors[] = 'Tên đăng nhập không được để trống.';
        if ($input['email'] === '' || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
        if ($password === '') $errors[] = 'Mật khẩu không được để trống.';
        if ($password !== $password2) $errors[] = 'Mật khẩu xác nhận không khớp.';
        if (strlen($password) < 6) $errors[] = 'Mật khẩu phải có tối thiểu 6 ký tự.';

        // unique checks
        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE code = ? OR username = ? OR email = ? LIMIT 1");
            if (!$stmt) {
                error_log('Prepare error check user unique: ' . $conn->error);
                $errors[] = 'Lỗi hệ thống.';
            } else {
                $stmt->bind_param('sss', $input['code'], $input['username'], $input['email']);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res && $res->num_rows > 0) {
                    $row = $res->fetch_assoc();
                    $errors[] = 'Mã, tên đăng nhập hoặc email đã tồn tại.';
                }
                $stmt->close();
            }
        }

        // insert
        if (empty($errors)) {
            // get role_id for student
            $roleStmt = $conn->prepare("SELECT id FROM roles WHERE code = 'student' LIMIT 1");
            $roleId = null;
            if ($roleStmt) {
                $roleStmt->execute();
                $r = $roleStmt->get_result()->fetch_assoc();
                $roleId = $r ? (int)$r['id'] : null;
                $roleStmt->close();
            }

            if ($roleId === null) {
                error_log('Missing student role in roles table.');
                $errors[] = 'Lỗi hệ thống: role chưa cấu hình.';
            } else {
                $pwHash = password_hash($password, PASSWORD_DEFAULT);
                $avatar = 'assets/uploads/avatar/default.png';
                $is_locked = 0;
                $ins = $conn->prepare("INSERT INTO users (code, username, password_hash, email, avatar, role_id, is_locked) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if (!$ins) {
                    error_log('Prepare error insert user: ' . $conn->error);
                    $errors[] = 'Lỗi hệ thống khi tạo tài khoản.';
                } else {
                    $ins->bind_param('sssssii', $input['code'], $input['username'], $pwHash, $input['email'], $avatar, $roleId, $is_locked);
                    if (!$ins->execute()) {
                        error_log('Execute error insert user: ' . $ins->error);
                        $errors[] = 'Không thể tạo tài khoản. Vui lòng thử lại.';
                    } else {
                        $success = 'Đăng ký thành công. Bạn có thể đăng nhập ngay.';
                        // clear sticky except code maybe
                        $input['code'] = '';
                        $input['username'] = '';
                        $input['email'] = '';
                    }
                    $ins->close();
                }
            }
        }
    }
}

?>

<link rel="stylesheet" href="assets/css/register.css">

<div class="container register-page">
    <div class="register-card">
        
        <div class="register-card-logo">
            <img src="assets/uploads/system/logo.png" alt="Logo NTU Feedback" class="register-card-logo-img">
        </div>

        <h2 class="register-card-title">Đăng ký tài khoản</h2>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert auth-alert-error">
                <ul class="auth-alert-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?=htmlspecialchars($err)?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="auth-alert auth-alert-success">
                <?=htmlspecialchars($success)?>
            </div>
        <?php endif; ?>

        <form method="post" class="register-form">
            <input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>">
            
            <div class="register-form-group">
                <label class="register-form-label">Mã số</label>
                <input type="text" name="code" class="register-form-input" value="<?=htmlspecialchars($input['code'])?>" required placeholder="Ví dụ: 6313xxxx">
            </div>

            <div class="register-form-group">
                <label class="register-form-label">Tên đăng nhập</label>
                <input type="text" name="username" class="register-form-input" value="<?=htmlspecialchars($input['username'])?>" required placeholder="Viết liền không dấu">
            </div>

            <div class="register-form-group">
                <label class="register-form-label">Email</label>
                <input type="email" name="email" class="register-form-input" value="<?=htmlspecialchars($input['email'])?>" required placeholder="example@ntu.edu.vn">
            </div>

            <div class="register-form-group">
                <label class="register-form-label">Mật khẩu</label>
                <div class="password-input-wrapper">
                    <input type="password" name="password" class="register-form-input password-input" required minlength="6">
                    
                    <button type="button" class="password-toggle-btn" aria-label="Hiện mật khẩu">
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

            <div class="register-form-group">
                <label class="register-form-label">Xác nhận mật khẩu</label>
                <div class="password-input-wrapper">
                    <input type="password" name="password2" class="register-form-input password-input" required minlength="6">
                    
                    <button type="button" class="password-toggle-btn" aria-label="Hiện mật khẩu">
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

            <div class="register-form-actions">
                <button type="submit" class="btn-primary register-form-btn-full">Đăng ký</button>
            </div>

            <div class="register-form-footer">
                Đã có tài khoản?<a href="login.php" class="register-form-link">Đăng nhập</a>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/register.js"></script>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>
