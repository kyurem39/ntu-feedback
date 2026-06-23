<?php
// public/report_create.php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user'])) {
    $next = isset($_SERVER['REQUEST_URI']) ? urlencode($_SERVER['REQUEST_URI']) : '';
    header('Location: login.php' . ($next !== '' ? '?next=' . $next : ''));
    exit;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// helper: generate report code
function generate_report_code(mysqli $conn) {
    // Set timezone to Vietnam
    date_default_timezone_set('Asia/Ho_Chi_Minh');

    // RP + YYYYMMDDHHMMSS + random 3 số
    $code = 'RP' . date('YmdHis');
    // optionally ensure unique (loop a few times)
    $stmt = $conn->prepare("SELECT 1 FROM reports WHERE report_code = ? LIMIT 1");
    if ($stmt) {
        $tries = 0;
        while ($tries < 5) {
            $stmt->bind_param('s', $code);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows === 0) {
                $stmt->close();
                return $code;
            }
            $code = 'RP' . date('YmdHis') . rand(100, 999);
            $tries++;
        }
        $stmt->close();
    }
    // fallback
    return $code . rand(1000, 9999);
}

// initial values
$errors = [];
$success = null;
$input = [
    'report_code' => generate_report_code($conn),
    'title' => '',
    'content' => ''
];

// handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // simple CSRF can be added if you have token system
    $input['report_code'] = isset($_POST['report_code']) ? trim($_POST['report_code']) : generate_report_code($conn);
    $input['title'] = isset($_POST['title']) ? trim($_POST['title']) : '';
    $input['content'] = isset($_POST['content']) ? trim($_POST['content']) : '';

    // validation
    if ($input['title'] === '') $errors[] = 'Tiêu đề không được để trống.';
    if ($input['content'] === '') $errors[] = 'Nội dung phản ánh không được để trống.';

    // attachments handling config
    $uploadDir = __DIR__ . '/assets/uploads/reports/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $allowedExt = ['jpg','jpeg','png','gif','pdf','doc','docx','xls','xlsx'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB per file

    // check uploaded files (if any)
    $uploadedFiles = [];
    if (!empty($_FILES['attachments']) && is_array($_FILES['attachments']['name'])) {
        for ($i = 0; $i < count($_FILES['attachments']['name']); $i++) {
            $name = $_FILES['attachments']['name'][$i];
            $tmp  = $_FILES['attachments']['tmp_name'][$i];
            $size = $_FILES['attachments']['size'][$i];
            $err  = $_FILES['attachments']['error'][$i];

            if ($err === UPLOAD_ERR_NO_FILE) continue; // skip empty

            if ($err !== UPLOAD_ERR_OK) {
                $errors[] = "Lỗi upload file: {$name}.";
                continue;
            }
            if ($size > $maxFileSize) {
                $errors[] = "File {$name} vượt quá kích thước cho phép (5MB).";
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                $errors[] = "Định dạng file không được chấp nhận: {$name}.";
                continue;
            }

            // move: create unique filename
            $safeName = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', pathinfo($name, PATHINFO_FILENAME));
            $newFilename = $input['report_code'] . '_' . $safeName . '_' . time() . '.' . $ext;
            $dest = $uploadDir . $newFilename;
            if (!move_uploaded_file($tmp, $dest)) {
                $errors[] = "Không thể lưu file {$name}.";
                continue;
            }
            // store relative path for DB (relative to public/)
            $uploadedFiles[] = [
                'file_path' => 'assets/uploads/reports/' . $newFilename,
                'file_type' => mime_content_type($dest),
                'file_size' => filesize($dest)
            ];
        }
    }

    // if no errors, insert into DB
    if (empty($errors)) {
        // nếu chọn ẩn danh -> user_id = NULL
        if (!empty($_POST['anonymous'])) {
            $user_id = null;
        } else {
            $user_id = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
        }

        $insertSql = "INSERT INTO reports (report_code, user_id, category_id, priority_id, current_status_id, title, content) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertSql);
        if ($stmt === false) {
            error_log('Prepare error insert report: ' . $conn->error);
            $errors[] = 'Lỗi hệ thống, không thể lưu phản ánh.';
        } else {
            // default status = 'new' -> find id
            $statusId = null;
            $sSt = $conn->prepare("SELECT id FROM statuses WHERE code = 'new' LIMIT 1");
            if ($sSt) {
                $sSt->execute();
                $sr = $sSt->get_result()->fetch_assoc();
                $statusId = $sr ? (int)$sr['id'] : null;
                $sSt->close();
            }
            // bind params (user_id may be null)
            if ($user_id === null) {
                // bind with NULL as NULLABLE int (use null param), but bind_param doesn't accept null specially; pass null by reference
                $stmt->bind_param('siiisss', $input['report_code'], $user_id, $input['category_id'], $input['priority_id'], $statusId, $input['title'], $input['content']);
            } else {
                $stmt->bind_param('siiisss', $input['report_code'], $user_id, $input['category_id'], $input['priority_id'], $statusId, $input['title'], $input['content']);
            }

            if (!$stmt->execute()) {
                error_log('Execute error insert report: ' . $stmt->error);
                $errors[] = 'Lỗi lưu phản ánh. Vui lòng thử lại.';
                $stmt->close();
            } else {
                $reportId = $stmt->insert_id;
                $stmt->close();

                // insert attachments if any
                if (!empty($uploadedFiles)) {
                    $attStmt = $conn->prepare("INSERT INTO report_attachments (report_id, uploaded_by, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)");
                    if ($attStmt) {
                        foreach ($uploadedFiles as $f) {
                            $uploadedBy = $user_id;
                            $attStmt->bind_param('iissi', $reportId, $uploadedBy, $f['file_path'], $f['file_type'], $f['file_size']);
                            if (!$attStmt->execute()) {
                                error_log('Attach insert error: ' . $attStmt->error);
                                // continue inserting others
                            }
                        }
                        $attStmt->close();
                    } else {
                        error_log('Prepare error insert attachments: ' . $conn->error);
                    }
                }

                // add initial report_status history
                if ($statusId !== null) {
                    $hist = $conn->prepare("INSERT INTO report_status (report_id, status_id, changed_by, note) VALUES (?, ?, ?, ?)");
                    if ($hist) {
                        $note = 'Tạo phản ánh';
                        $changedBy = $user_id;
                        $hist->bind_param('iiis', $reportId, $statusId, $changedBy, $note);
                        $hist->execute();
                        $hist->close();
                    }
                }

                $success = 'Phản ánh đã được gửi thành công.';
                // reset form values
                $input['report_code'] = generate_report_code($conn);
                $input['title'] = '';
                $input['content'] = '';
            }
        }
    }
}
?>
<link rel="stylesheet" href="assets/css/report_create.css">

<div class="container">
    <h2>Gửi phản ánh / kiến nghị</h2>

    <?php if (!empty($errors)): ?>
        <div class="card" style="background:#ffecec;border:1px solid #f5c6cb;padding:12px;border-radius:6px;margin-bottom:12px;">
            <ul style="margin:0;padding-left:18px;color:#a70000;">
                <?php foreach ($errors as $err): ?><li><?=htmlspecialchars($err)?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success !== null): ?>
        <div class="card" style="background:#e8f7e8;border:1px solid #b7e0b7;padding:12px;border-radius:6px;margin-bottom:12px;color:#0b7a0b;">
            <?=htmlspecialchars($success)?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="report-form">
        <div class="form-row">
            <label> Mã phản ánh
                <input type="text" name="report_code" value="<?=htmlspecialchars($input['report_code'])?>" readonly disabled>
            </label>

            <label> Tiêu đề
                <input type="text" name="title" value="<?=htmlspecialchars($input['title'])?>" required>
            </label>
        </div>

        <div class="form-row">
            <label> Mô tả chi tiết
                <textarea name="content" rows="6" required><?=htmlspecialchars($input['content'])?></textarea>
            </label>
        </div>

        <div class="form-row">
            <label> Đính kèm
                <div class="note">Tối đa 10 file, mỗi file ≤ 5MB.</div>
                <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx">
                <div class="file-input-wrapper">
                    <div id="fileError" class="file-error" role="alert" style="display:none;"></div>
                    <div id="fileList" class="file-list" aria-live="polite"></div>
                </div>
            </label>
        </div>

        <div class="form-row">
            <div class="anon-toggle">
                <input type="checkbox" name="anonymous" value="1">
                <label>Gửi ẩn danh
                    <div class="note">Chọn để không hiển thị tên người gửi trong phản ánh.<br/>Lưu ý: Bạn sẽ không nhận được thông báo liên quan đến phản ánh.</div>
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary">Gửi phản ánh</button>
            <button type="button" class="btn-secondary" onclick="history.back()">Hủy</button>
        </div>
    </form>
</div>
<script src="assets/js/report_file_preview.js"></script>

<?php
$conn->close();

require_once __DIR__ . '/includes/footer.php';
?>