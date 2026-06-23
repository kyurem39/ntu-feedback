<?php
// public/forgot_password.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/PHPMailer/Exception.php';
require_once __DIR__ . '/includes/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/includes/PHPMailer/SMTP.php';

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = '';
$emailInput = '';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Lỗi bảo mật CSRF.';
    } else {
        $emailInput = isset($_POST['email']) ? trim($_POST['email']) : '';

        if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        } else {
            // Kiểm tra Email có tồn tại
            $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $emailInput);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $user = $res->fetch_assoc();
                
                // Tạo Token & Thời gian hết hạn (1 tiếng)
                $token = bin2hex(random_bytes(32)); 

                // tính giờ dựa trên giờ server DB
                $upd = $conn->prepare("UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");

                $upd->bind_param('si', $token, $user['id']);
                
                if ($upd->execute()) {
                    // Load SMTP configuration
                    if (file_exists(__DIR__ . '/includes/mail_config.php')) {
                        require_once __DIR__ . '/includes/mail_config.php';
                    } else {
                        $mail_username = 'your-email@gmail.com';
                        $mail_password = 'your-app-password';
                    }

                    // Gửi Email qua SMTP Gmail
                    $mail = new PHPMailer(true);

                    try {
                        // CẤU HÌNH SERVER GMAIL
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = $mail_username;
                        $mail->Password   = $mail_password;
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;
                        $mail->CharSet    = 'UTF-8';

                        // Người gửi & Người nhận
                        $mail->setFrom($mail_username, 'NTU Feedback System'); 
                        $mail->addAddress($emailInput, $user['username']);

                        // Nội dung
                        $resetLink = "http://localhost/qlpa/reset_password.php?token=" . $token . "&email=" . urlencode($emailInput);
                        
                        $mail->isHTML(true);
                        $mail->Subject = '[NTU Feedback] Khôi phục mật khẩu';
                        $mail->Body    = "
                            <h3>Xin chào {$user['username']},</h3>
                            <p>Bạn đã yêu cầu đặt lại mật khẩu cho tài khoản tại NTU Feedback.</p>
                            <p>Vui lòng nhấn vào link dưới đây để đặt mật khẩu mới (Link hết hạn sau 1 giờ):</p>
                            <p><a href='$resetLink' style='background: #005bbb; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Đặt lại mật khẩu</a></p>
                            <p>Hoặc copy link này: $resetLink</p>
                            <p>Nếu bạn không yêu cầu, vui lòng bỏ qua email này.</p>
                        ";

                        $mail->send();
                        $success = 'Đã gửi hướng dẫn khôi phục đến <b>' . htmlspecialchars($emailInput) . '</b>. Hãy kiểm tra hộp thư.';
                        $emailInput = ''; // Clear form
                    } catch (Exception $e) {
                        $errors[] = "Không thể gửi mail. Lỗi: {$mail->ErrorInfo}";
                    }
                } else {
                    $errors[] = 'Lỗi hệ thống khi tạo token.';
                }
                $upd->close();
            } else {
                // Email không tồn tại -> Thông báo chung hoặc lỗi tùy bạn
                $errors[] = 'Email này chưa được đăng ký.';
            }
            $stmt->close();
        }
    }
}
?>

<link rel="stylesheet" href="assets/css/login.css">

<div class="container login-page">
    <div class="login-card">
        <div class="login-card-logo">
            <img src="assets/uploads/system/logo.png" alt="Logo" class="login-card-logo-img">
        </div>

        <h2 class="login-card-title">Quên mật khẩu</h2>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert auth-alert-error" style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?=htmlspecialchars($err)?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="auth-alert auth-alert-success" style="background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="post" class="login-form">
            <input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>">
            
            <div class="login-form-group">
                <div class="login-form-label-wrapper">
                    <label class="login-form-label" for="email">Email</label>
                </div>
                <input type="email" name="email" class="login-form-input" value="<?=htmlspecialchars($emailInput)?>" required placeholder="Nhập email đã đăng ký...">
            </div>

            <div class="login-form-actions">
                <button type="submit" class="btn-primary login-form-btn" style="width: 100%;">Gửi link khôi phục</button>
            </div>

            <div class="login-form-footer">
                <a href="login.php" class="login-form-link">Quay lại Đăng nhập</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>