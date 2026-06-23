<?php
// includes/functions.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Đảm bảo đã include PHPMailer
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

// Hàm gửi email chung qua SMTP Gmail
function send_email_smtp($toEmail, $toName, $subject, $bodyContent) {
    $mail = new PHPMailer(true);
    try {

        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        
        // Email và Mật khẩu Ứng dụng ---
        $mail->Username   = 'khanhpe39@gmail.com';
        $mail->Password   = 'wlei cvuy ptql ovlw';
        
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // FIX LỖI TRÊN XAMPP
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        // ----------------------------------------------------------

        $mail->setFrom('khanhpe39@gmail.com', 'NTU Feedback System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyContent;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Ghi lỗi vào file log của XAMPP (apache/logs/error.log) để kiểm tra
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

// Hàm tạo thông báo + Gửi mail (Nếu user bật tính năng nhận mail)
function create_notification($conn, $userId, $reportId, $type, $message) {
    // 1. Lưu thông báo vào DB như bình thường
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, report_id, type, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('iiss', $userId, $reportId, $type, $message);
        $stmt->execute();
        $stmt->close();
    }

    // 2. Kiểm tra xem user có bật nhận email không?
    // Lấy email, tên và cấu hình receive_email
    $qUser = $conn->prepare("SELECT username, email, receive_email FROM users WHERE id = ?");
    $qUser->bind_param('i', $userId);
    $qUser->execute();
    $res = $qUser->get_result();

    if ($res && $user = $res->fetch_assoc()) {
        // Chỉ gửi nếu: Có email VÀ receive_email = 1
        if (!empty($user['email']) && (int)$user['receive_email'] === 1) {
            
            // Tạo nội dung email
            $link = "http://localhost/qlpa/report_view.php?rid=" . $reportId;
            $subject = "[NTU Feedback] Bạn có thông báo mới";
            
            $body = "
                <h3>Xin chào {$user['username']},</h3>
                <p>Bạn nhận được một thông báo mới từ hệ thống:</p>
                <div style='background: #f5f5f5; padding: 15px; border-left: 4px solid #005bbb; margin: 10px 0;'>
                    {$message}
                </div>
                <p>Xem chi tiết tại: <a href='$link'>$link</a></p>
            ";

            // Gửi mail (Chạy ngầm, không làm chết trang nếu lỗi)
            send_email_smtp($user['email'], $user['username'], $subject, $body);
        }
    }
    $qUser->close();
}
?>