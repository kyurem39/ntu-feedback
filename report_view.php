<?php
// public/report_view.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

echo '<link rel="stylesheet" href="assets/css/report_view.css">';

// Lấy rid từ GET, nếu không có thì chuyển về danh sách
$rid = isset($_GET['rid']) ? (int)$_GET['rid'] : 0;
if ($rid <= 0) {
    header('Location: report_list.php');
    exit;
}

// Xử lý thêm bình luận
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_comment') {
    // Phải đăng nhập mới được bình luận
    if (!isset($_SESSION['user'])) {
        $errors[] = 'Bạn cần đăng nhập để bình luận.';
    } else {
        $author_id = (int)$_SESSION['user']['id'];
        $raw_comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
        $parent_id = isset($_POST['parent_comment_id']) && (int)$_POST['parent_comment_id'] > 0 ? (int)$_POST['parent_comment_id'] : null;
        
        // Kiểm tra xem có phải bình luận nội bộ không, chỉ staff hoặc admin mới được
        $is_internal = 0;
        if (isset($_POST['is_internal']) && $_POST['is_internal'] === '1') {
            $roleId = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : 0;
            if (in_array($roleId, [2,3,4], true)) {
                $is_internal = 1;
            }
        }

        $hasFiles = !empty($_FILES['comment_attachments']['name'][0]);
        // Phải có nội dung hoặc tệp đính kèm
        if ($raw_comment === '' && !$hasFiles) {
            $errors[] = 'Vui lòng nhập nội dung hoặc đính kèm ít nhất một tệp.';
        }

        if (empty($errors)) {
            $is_reply = $parent_id ? 1 : 0;
            
            // Chuẩn bị query tùy thuộc vào parent_id
            if ($parent_id === null) {
                $ins = $conn->prepare("INSERT INTO comments (report_id, author_id, comment, is_internal, is_reply, parent_comment_id) VALUES (?, ?, ?, ?, ?, NULL)");
                $ins->bind_param('iisis', $rid, $author_id, $raw_comment, $is_internal, $is_reply);
            } else {
                $ins = $conn->prepare("INSERT INTO comments (report_id, author_id, comment, is_internal, is_reply, parent_comment_id) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->bind_param('iisiii', $rid, $author_id, $raw_comment, $is_internal, $is_reply, $parent_id);
            }

            if ($ins->execute()) {
                $newCommentId = $ins->insert_id;
                // Xử lý tệp đính kèm bình luận
                if (!empty($_FILES['comment_attachments']['name'][0])) {

                    $uploadDir = __DIR__ . '/assets/uploads/comments/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $allowedExt = ['jpg','jpeg','png','gif','pdf','doc','docx'];
                    $maxSize = 5 * 1024 * 1024; // 5MB
                    $maxFiles = 5;

                    $files = $_FILES['comment_attachments'];
                    $count = min(count($files['name']), $maxFiles);

                    $stmtAtt = $conn->prepare("INSERT INTO comment_attachments (comment_id, uploaded_by, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)");

                    for ($i = 0; $i < $count; $i++) {

                        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                        if ($files['size'][$i] > $maxSize) continue;

                        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowedExt)) continue;

                        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_',
                            pathinfo($files['name'][$i], PATHINFO_FILENAME)
                        );

                        $newName = 'cmt_' . $newCommentId . '_' . time() . "_$i.$ext";
                        $dest = $uploadDir . $newName;

                        if (!move_uploaded_file($files['tmp_name'][$i], $dest)) continue;

                        $relPath = 'assets/uploads/comments/' . $newName;
                        $mime = mime_content_type($dest);
                        $size = filesize($dest);

                        $stmtAtt->bind_param('iissi', $newCommentId, $author_id, $relPath, $mime, $size);
                        $stmtAtt->execute();
                    }

                    $stmtAtt->close();
                }

                $ins->close();

                // Truy vấn thông tin người tạo bài viết để gửi thông báo
                $qOwner = $conn->prepare("SELECT user_id, report_code FROM reports WHERE id = ? LIMIT 1");
                $qOwner->bind_param('i', $rid);
                $qOwner->execute();
                $resOwner = $qOwner->get_result();
                
                if ($resOwner && $rowOwner = $resOwner->fetch_assoc()) {
                    $ownerId = $rowOwner['user_id'];
                    $rpCode  = $rowOwner['report_code'];

                    // Chỉ gửi thông báo nếu có người nhận hợp lệ và người comment khác người tạo
                    if (!empty($ownerId) && $author_id != $ownerId) {
                        create_notification($conn, $ownerId, $rid, 'reply', 'Có phản hồi mới trong phản ánh #' . $rpCode);
                    }
                }
                $qOwner->close();

                header('Location: report_view.php?rid=' . $rid . '#comment-' . $newCommentId);
                exit;
            } else {
                error_log('Execute insert comment error: ' . $conn->error);
                $errors[] = 'Lỗi lưu bình luận. Vui lòng thử lại.';
            }
        }
    }
}

// Lấy thông tin phản ánh
$sql = "SELECT r.id, r.report_code, r.title, r.content, r.created_at,
               u.id AS reporter_id, u.code AS reporter_code, u.username AS reporter_name, u.email AS reporter_email,
               c.id AS category_id, c.name AS category_name,
               p.id AS priority_id, p.name AS priority_name,
               s.id AS status_id, s.code AS status_code, s.name AS status_name
        FROM reports r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN categories c ON r.category_id = c.id
        LEFT JOIN priorities p ON r.priority_id = p.id
        LEFT JOIN statuses s ON r.current_status_id = s.id
        WHERE r.id = ? LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log('Prepare report fetch error: ' . $conn->error);
    header('Location: report_list.php');
    exit;
}
$stmt->bind_param('i', $rid);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    $stmt->close();
    header('Location: report_list.php');
    exit;
}
$report = $res->fetch_assoc();
$stmt->close();

// Lấy attachments
$attachments = [];
$aq = $conn->prepare("SELECT id, file_path, file_type, file_size, created_at FROM report_attachments WHERE report_id = ? ORDER BY id ASC");
if ($aq) {
    $aq->bind_param('i', $rid);
    $aq->execute();
    $ar = $aq->get_result();
    while ($r = $ar->fetch_assoc()) $attachments[] = $r;
    $aq->close();
}

// Lấy status history
$history = [];
$hq = $conn->prepare("SELECT rs.id, rs.status_id, rs.changed_by, rs.note, rs.changed_at, s.code AS status_code, s.name AS status_name, u.username AS changer_name
                      FROM report_status rs
                      LEFT JOIN statuses s ON rs.status_id = s.id
                      LEFT JOIN users u ON rs.changed_by = u.id
                      WHERE rs.report_id = ?
                      ORDER BY rs.changed_at DESC, rs.id ASC");
if ($hq) {
    $hq->bind_param('i', $rid);
    $hq->execute();
    $hr = $hq->get_result();
    while ($row = $hr->fetch_assoc()) $history[] = $row;
    $hq->close();
}

// Lấy comments (bao gồm thông tin tác giả)
$comments = [];
$cq = $conn->prepare("SELECT c.id, c.comment, c.author_id, c.is_internal, c.is_reply, c.parent_comment_id, c.created_at, u.username, u.avatar
                      FROM comments c
                      LEFT JOIN users u ON c.author_id = u.id
                      WHERE c.report_id = ?
                      ORDER BY c.created_at ASC, c.id ASC");
if ($cq) {
    $cq->bind_param('i', $rid);
    $cq->execute();
    $cr = $cq->get_result();
    while ($row = $cr->fetch_assoc()) $comments[] = $row;
    $cq->close();
}

// Lấy comment attachments
$comment_attachments = [];

$caq = $conn->prepare("
    SELECT ca.id, ca.comment_id, ca.file_path, ca.file_type, ca.file_size
    FROM comment_attachments ca
    WHERE ca.comment_id IN (
        SELECT id FROM comments WHERE report_id = ?
    )
    ORDER BY ca.id ASC
");

if ($caq) {
    $caq->bind_param('i', $rid);
    $caq->execute();
    $cr = $caq->get_result();
    while ($row = $cr->fetch_assoc()) {
        $cid = (int)$row['comment_id'];
        if (!isset($comment_attachments[$cid])) {
            $comment_attachments[$cid] = [];
        }
        $comment_attachments[$cid][] = $row;
    }
    $caq->close();
}

// helper định dạng datetime dd/mm/yyyy hh:mm:ss
function format_datetime_split($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return htmlspecialchars($dt);
    $date = date('d/m/Y', $ts);
    $time = date('H:i:s', $ts);
    return htmlspecialchars($date) . "<br><span class=\"small muted\">" . htmlspecialchars($time) . "</span>";
}

// helper check image ext
function is_image_file($path, $mime = null) {
    $imgMimes = ['image/jpeg','image/png','image/gif','image/webp'];
    if ($mime) return in_array(strtolower($mime), $imgMimes, true);
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg','jpeg','png','gif','webp'], true);
}

// helper: current user role check
function current_user_is_staff_or_admin() {
    if (!isset($_SESSION['user'])) return false;
    $r = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : 0;
    return in_array($r, [2,3,4], true);
}

// organize comments into tree for replies
$comment_tree = [];
$by_id = [];
foreach ($comments as $c) {
    $c['children'] = [];
    $by_id[$c['id']] = $c;
}
foreach ($by_id as $cid => $c) {
    if ($c['parent_comment_id'] && isset($by_id[$c['parent_comment_id']])) {
        $by_id[$c['parent_comment_id']]['children'][] = &$by_id[$cid];
    } else {
        $comment_tree[] = &$by_id[$cid];
    }
}
?>

<div class="container">
    <div class="page-navigation">
        <?php 
        $uRole = isset($_SESSION['user']['role_id']) ? (int)$_SESSION['user']['role_id'] : 0;
        if ($uRole >= 2): 
        ?>
            <a href="report_manage.php?rid=<?= $report['id'] ?>" class="btn-primary btn-manage-action">
                Xử lý phản ánh
            </a>
        <?php endif; ?>

        <button class="btn-secondary btn-back-link" onclick="history.back()">Quay lại</button>
    </div>

    <div class="form-section report-main">
        <h2 class="report-title"><?=htmlspecialchars($report['title'])?></h2>

        <div class="report-grid">
            <div class="report-meta">
                <table>
                    <tr><td class="label">Mã</td><td><?= htmlspecialchars($report['report_code']) ?></td>
                    </tr>
                    <tr>
                        <td class="label">Người gửi</td>
                        <td>
                            <?php if (!empty($report['reporter_id'])): ?>
                                <a href="profile.php?id=<?= $report['reporter_id'] ?>" class="reporter-link" title="Xem hồ sơ cá nhân">
                                    <?= htmlspecialchars($report['reporter_name']) ?> 
                                    (<?= htmlspecialchars($report['reporter_code']) ?>)
                                </a>
                            <?php else: ?>
                                <?= $report['reporter_name'] ? htmlspecialchars($report['reporter_name']) : '<em>Ẩn danh</em>' ?>
                            <?php endif; ?>

                            <?php if (!empty($report['reporter_email'])): ?>
                                <br>
                                <a href="mailto:<?= htmlspecialchars($report['reporter_email']) ?>" class="reporter-email">
                                    <?= htmlspecialchars($report['reporter_email']) ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Chuyên mục</td>
                        <td><?= $report['category_name'] ? htmlspecialchars($report['category_name']) : '<em>Chưa phân loại</em>' ?></td>
                    </tr>
                    <tr>
                        <td class="label">Ưu tiên</td>
                        <td><?= $report['priority_name'] ? htmlspecialchars($report['priority_name']) : '<em>Chưa phân loại</em>' ?></td>
                    </tr>
                    <tr>
                        <td class="label">Trạng thái</td>
                        <td><?= $report['status_name'] ? htmlspecialchars($report['status_name']) : '<em>Không rõ</em>' ?></td>
                    </tr>
                    <tr>
                        <td class="label">Thời gian</td>
                        <td><?= format_datetime_split($report['created_at']) ?></td>
                    </tr>
                </table>
            </div>

            <div class="report-body">
                <div class="card content-card">
                    <h4>Nội dung</h4>
                    <div class="report-content"><?= nl2br(htmlspecialchars($report['content'])) ?></div>
                </div>

                <?php if (!empty($attachments)): ?>
                    <div class="card attachments-card">
                        <h4>Tệp đính kèm (<?= count($attachments) ?>)</h4>
                        <div class="attachments-list">
                            <?php foreach ($attachments as $att):
                                $rawPath = $att['file_path'];
                                $path = htmlspecialchars($rawPath);
                                $mime = $att['file_type'];
                                $isImage = is_image_file($rawPath, $mime);
                                $fileSizeKB = number_format((int)$att['file_size'] / 1024, 1);
                                $fileName = htmlspecialchars(basename($rawPath));
                            ?>
                                <div class="attachment-item">
                                    <?php if ($isImage): ?>
                                        <a href="<?= $path ?>" target="_blank" class="attachment-thumb">
                                            <img src="<?= $path ?>" alt="Ảnh đính kèm">
                                        </a>
                                    <?php else: ?>
                                        <div class="attachment-thumb file-icon" aria-hidden="true">📄</div>
                                    <?php endif; ?>

                                    <div class="attachment-meta">
                                        <div class="attachment-name" title="<?= $fileName ?>">
                                            <a href="<?= $path ?>" target="_blank"><?= $fileName ?></a>
                                        </div>
                                        <div class="attachment-sub">
                                            <?= htmlspecialchars($mime) ?> • <?= $fileSizeKB ?> KB
                                        </div>
                                    </div>

                                    <div class="attachment-actions">
                                        <a href="<?= $path ?>" download class="btn-icon" aria-label="Tải xuống" title="Tải xuống">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="7 10 12 15 17 10"></polyline>
                                                <line x1="12" y1="15" x2="12" y2="3"></line>
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- status history -->
    <div class="form-section history-section">
        
        <?php if (empty($history)): ?>
            <h3>Lịch sử trạng thái</h3>
            <div class="hint">Chưa có lịch sử trạng thái.</div>
        <?php else: 
            // 1. Lấy log mới nhất (Phần tử đầu tiên vì đã sort DESC)
            $latest = $history[0];
            
            // 2. Format thời gian trực tiếp (Không tính toán "bao lâu trước")
            // Ví dụ: 14:30 - 15/12/2025
            $timeDisplay = date('d/m/Y H:i:s', strtotime($latest['changed_at']));
            
            // 3. Nội dung hiển thị: Note (nếu có) hoặc Tên trạng thái
            $lastContent = !empty($latest['note']) ? $latest['note'] : "Chuyển sang " . $latest['status_name'];
        ?>
            <div class="last-update-toggle" id="historyToggleBtn">
                <div class="last-update-info">
                    <span class="update-label">Cập nhật lần cuối:</span>
                    <strong class="update-content"><?= htmlspecialchars($lastContent) ?></strong>
                    
                    <span class="update-time"><?= $timeDisplay ?></span>
                </div>
                
                <div class="update-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </div>
            </div>

            <div class="history-dropdown-content" id="historyDropdown">
                <div class="status-timeline">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <span class="timeline-date">
                                    <?= date('H:i - d/m/Y', strtotime($h['changed_at'])) ?>
                                </span>
                                <h4 class="timeline-title">
                                    <?= htmlspecialchars($h['status_name'] ? $h['status_name'] : $h['status_code']) ?>
                                </h4>
                                <div class="timeline-meta">
                                    Bởi: <?= $h['changer_name'] ? htmlspecialchars($h['changer_name']) : '<em>Hệ thống</em>' ?>
                                </div>
                                <?php if (!empty($h['note'])): ?>
                                    <div class="timeline-note">
                                        <?= nl2br(htmlspecialchars($h['note'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- comments area -->
    <div class="form-section comments-section" id="comments">
        <h3>Bình luận</h3>

        <!-- show errors from posting comment -->
        <?php if (!empty($errors)): ?>
            <div class="report-card error">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $err): ?><li><?=htmlspecialchars($err)?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- comment form -->
        <?php if (isset($_SESSION['user'])): ?>
            <form method="post" enctype="multipart/form-data" class="comment-form" id="commentForm">
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="parent_comment_id" id="parent_comment_id">

                <!-- reply preview -->
                <div id="replyPreview" class="reply-preview" style="display:none;">
                    <div class="reply-preview-header">
                        <span>
                            Đang trả lời <strong id="replyPreviewAuthor"></strong>
                        </span>
                    </div>
                    <div class="reply-preview-body" id="replyPreviewContent"></div>
                </div>

                <textarea name="comment" id="comment" rows="4"
                        placeholder="Viết bình luận..."></textarea>

                <!-- upload attachment -->
                <div class="comment-file">
                    <div class="comment-drop" id="commentDrop">
                        Kéo thả tệp vào đây hoặc nhấp để chọn
                        <input type="file" id="commentFiles"
                            name="comment_attachments[]"
                            multiple
                            accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                    </div>

                    <div id="commentFileList" class="file-list"></div>
                    <div id="commentFileError" class="file-error"></div>
                </div>

                <div class="comment-form-actions">
                    <label class="internal-comment-label">
                        <?php if (current_user_is_staff_or_admin()): ?>
                            <input type="checkbox" name="is_internal" value="1"> Bình luận nội bộ
                        <?php endif; ?>
                    </label>

                    <div class="comment-buttons">
                        <button type="submit" class="btn-primary">Gửi</button>
                        <button type="button" class="btn-secondary" id="cancelReply" style="display:none;">
                            Hủy trả lời
                        </button>
                    </div>
                </div>
            </form>

        <?php else: ?>
            <div class="hint">Bạn cần <a href="login.php?next=report_view.php?rid=<?= $rid ?>">đăng nhập</a> để bình luận.</div>
        <?php endif; ?>

        <!-- comments list (tree) -->
        <div class="comments-list">
            <?php
            // recursive render function
            function render_comment($c, $level = 0, $rid = null, $comment_attachments = []) {
                $is_internal = (int)$c['is_internal'] === 1;
                $author = $c['username'] ? htmlspecialchars($c['username']) : '<em>Ẩn danh</em>';
                $avatar = !empty($c['avatar']) ? htmlspecialchars($c['avatar']) : 'assets/uploads/avatar/default.png';
                $created = htmlspecialchars($c['created_at']);
                $id = (int)$c['id'];
                $hasChildren = !empty($c['children']);
                
                // [MỚI] Tạo đường dẫn đến profile của người dùng này
                $profileUrl = 'profile.php?id=' . $c['author_id'];

                if ($is_internal && !current_user_is_staff_or_admin()) {
                    echo '<div class="comment internal-hidden">[Bình luận nội bộ]</div>';
                    return;
                }
                ?>
                <div id="comment-<?= $id ?>" class="comment-item">
                    <div class="comment-left">
                        <a href="<?= $profileUrl ?>" class="comment-avatar-link">
                            <img src="<?= $avatar ?>" alt="" class="comment-avatar">
                        </a>
                    </div>
                    <div class="comment-right <?= $hasChildren ? 'has-children' : '' ?>">
                       <div class="comment-card">
                            <div class="comment-meta">
                                <strong class="comment-author">
                                    <a href="<?= $profileUrl ?>" class="comment-author-link"><?= $author ?></a>
                                </strong>
                                <span class="comment-time"><?= date('d/m/Y H:i:s', strtotime($created)) ?></span>
                                <?php if ($is_internal): ?><span class="tag internal">Nội bộ</span><?php endif; ?>
                            </div>
                            <div class="comment-body"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
                            <?php
                            $cid = (int)$c['id'];
                            if (!empty($comment_attachments[$cid])): ?>
                                <div class="comment-attachments">
                                    <?php foreach ($comment_attachments[$cid] as $att):
                                        $path = htmlspecialchars($att['file_path']);
                                        $isImage = is_image_file($att['file_path'], $att['file_type']);
                                    ?>
                                        <div class="comment-attachment">
                                            <?php if ($isImage): ?>
                                                <a href="<?= $path ?>" target="_blank" class="comment-attachment-thumb">
                                                    <img src="<?= $path ?>" alt="">
                                                </a>
                                            <?php else: ?>
                                                <div class="comment-attachment-thumb file">📄</div>
                                            <?php endif; ?>

                                            <div class="comment-attachment-meta">
                                                <a href="<?= $path ?>" target="_blank">
                                                    <?= htmlspecialchars(basename($path)) ?>
                                                </a>
                                                <div class="comment-attachment-sub">
                                                    <?= htmlspecialchars($att['file_type']) ?> •
                                                    <?= number_format((int)$att['file_size'] / 1024, 1) ?> KB
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="comment-actions">
                                <?php if (isset($_SESSION['user'])): ?>
                                    <button type="button" class="reply-btn" data-id="<?= $id ?>">
                                        Trả lời
                                    </button>
                                <?php else: ?>
                                    <div>
                                        <a class="reply-btn" href="login.php?next=report_view.php?rid=<?= $rid ?>">Trả lời</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                       </div>

                        <?php
                        if (!empty($c['children'])) {
                            foreach ($c['children'] as $child) {
                                render_comment($child, $level + 1, $rid, $comment_attachments);
                            }
                        }
                        ?>
                    </div>
                </div>
                <?php
            }

            if (empty($comment_tree)) {
                echo '<div class="hint">Chưa có bình luận nào.</div>';
            } else {
                foreach ($comment_tree as $c) {
                    render_comment($c, 0, $rid, $comment_attachments);
                }
            }
            ?>
        </div>
    </div>
</div>

<script src="assets/js/report_view.js"></script>
<script src="assets/js/comment_file_preview.js"></script>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>
