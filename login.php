<?php
// public/login.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$errors = [];
$input = ['identifier' => ''];

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Yêu cầu không hợp lệ (Lỗi CSRF).';
    } else {
        $input['identifier'] = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($input['identifier'] === '' || $password === '') {
            $errors[] = 'Vui lòng nhập đầy đủ thông tin.';
        } else {
            $stmt = $conn->prepare("SELECT id, code, username, password_hash, email, avatar, role_id, is_locked FROM users WHERE code = ? OR email = ? OR username = ? LIMIT 1");
            if (!$stmt) {
                error_log('Prepare login error: ' . $conn->error);
                $errors[] = 'Lỗi hệ thống.';
            } else {
                $stmt->bind_param('sss', $input['identifier'], $input['identifier'], $input['identifier']);
                $stmt->execute();
                $res = $stmt->get_result();

                if (!$res || $res->num_rows === 0) {
                    $errors[] = 'Thông tin đăng nhập không chính xác.';
                } else {
                    $user = $res->fetch_assoc();
                    
                    if ((int)$user['is_locked'] === 1) {
                        $errors[] = 'Tài khoản đã bị khoá. Vui lòng liên hệ quản trị viên.';
                    } elseif (!password_verify($password, $user['password_hash'])) {
                        $errors[] = 'Thông tin đăng nhập không chính xác.';
                    } else {
                        $_SESSION['user'] = [
                            'id' => (int)$user['id'],
                            'code' => $user['code'],
                            'username' => $user['username'],
                            'email' => $user['email'],
                            'avatar' => $user['avatar'],
                            'role_id' => (int)$user['role_id']
                        ];
                        $_SESSION['user_id'] = (int)$user['id']; 

                        session_regenerate_id(true);

                        $dest = 'index.php';
                        if (!empty($_GET['next'])) {
                            $d = $_GET['next'];
                            if (strpos($d, '/') !== 0 && strpos($d, 'http') === false) {
                                $dest = $d;
                            }
                        }
                        header('Location: ' . $dest);
                        exit;
                    }
                }
                $stmt->close();
            }
        }
    }
}
?>

<link rel="stylesheet" href="assets/css/login.css">

<div class="container login-page">
    <div class="login-card">
        
        <div class="login-card-logo">
            <img src="assets/uploads/system/logo.png" alt="Logo NTU Feedback" class="login-card-logo-img">
        </div>

        <h2 class="login-card-title">Đăng nhập</h2>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert auth-alert-error">
                <ul class="auth-alert-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?=htmlspecialchars($err)?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="login-form">
            <input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>">
            
            <div class="login-form-group">
                <div class="login-form-label-wrapper">
                    <label class="login-form-label">Mã / Email / Tên đăng nhập</label>
                </div>
                <input type="text" name="identifier" class="login-form-input" value="<?=htmlspecialchars($input['identifier'])?>" required autofocus>
            </div>

            <div class="login-form-group">
                <div class="login-form-label-wrapper">
                    <label class="login-form-label" for="password">Mật khẩu</label>
                    <a href="forgot_password.php" class="login-form-link-sm">Quên mật khẩu?</a>
                </div>
                
                <div class="password-input-wrapper">
                    <input type="password" name="password" id="password" class="login-form-input password-input" required>
                    
                    <button type="button" class="password-toggle-btn" id="togglePassword" aria-label="Hiện mật khẩu">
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
                <label class="remember-me-label">
                    <input type="checkbox" name="remember_me" value="1" class="remember-me-checkbox">
                    <span class="remember-me-text">Ghi nhớ đăng nhập</span>
                </label>
            </div>

            <div class="login-form-actions">
                <button type="submit" class="btn-primary login-form-btn login-form-btn--full">Đăng nhập</button>
            </div>

            <div class="login-form-footer">
                Chưa có tài khoản?<a href="register.php" class="login-form-link">Đăng ký</a>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/login.js"></script>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>