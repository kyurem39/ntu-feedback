<?php
// public/report_list.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';

// cấu hình pagination
// nhận filter / sort / paging từ GET
$limit = 6;
$page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$filter_status   = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$filter_priority = isset($_GET['priority']) && $_GET['priority'] !== '' ? $_GET['priority'] : null;
$filter_category = isset($_GET['category']) && $_GET['category'] !== '' ? $_GET['category'] : null;
$search = isset($_GET['search']) && trim($_GET['search']) !== '' ? trim($_GET['search']) : null;

// sort params
$allowedSorts = [
    'report_code'       => 'r.report_code',
    'title'             => 'r.title',
    'username'          => 'u.username',
    'category'          => 'c.name',
    'priority'          => "FIELD(p.code, 'high','normal','low')", // custom order
    'status'            => "FIELD(s.code, 'new','acknowledged','in_progress','resolved','rejected')",
    'created_at'        => 'r.created_at'
];

// default sort
$sort = isset($_GET['sort']) && array_key_exists($_GET['sort'], $allowedSorts) ? $_GET['sort'] : 'created_at';
$dir  = isset($_GET['dir']) && in_array(strtolower($_GET['dir']), ['asc','desc']) ? strtolower($_GET['dir']) : 'desc';

$whereClauses = [];
$params = [];
$paramTypes = '';

if ($filter_status !== null) {
    $whereClauses[] = 's.code = ?';
    $params[] = $filter_status;
    $paramTypes .= 's';
}
if ($filter_category === 'uncategorized') {
    $whereClauses[] = 'c.code IS NULL';
} elseif ($filter_category !== null) {
    $whereClauses[] = 'c.code = ?';
    $params[] = $filter_category;
    $paramTypes .= 's';
}
if ($filter_priority === 'uncategorized') {
    $whereClauses[] = 'p.code IS NULL';
} elseif ($filter_priority !== null) {
    $whereClauses[] = 'p.code = ?';
    $params[] = $filter_priority;
    $paramTypes .= 's';
}
if ($search !== null) {
    $whereClauses[] = '(r.title LIKE ? OR r.content LIKE ? OR r.report_code LIKE ? OR u.username LIKE ?)';
    $like = "%{$search}%";
    // push 4 times
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    $paramTypes .= 'ssss';
}

$whereSql = count($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Count total rows (for pagination)
$countSql = "
    SELECT COUNT(*) AS total
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN priorities p ON r.priority_id = p.id
    LEFT JOIN statuses s ON r.current_status_id = s.id
    $whereSql
";
$countStmt = $conn->prepare($countSql);
if ($countStmt === false) {
    error_log('Prepare error (count): ' . $conn->error);
    die('Lỗi truy vấn (count).');
}
if (!empty($params)) {
    // bind params dynamically
    $bindNames = [];
    $bindNames[] = &$paramTypes;
    for ($i = 0; $i < count($params); $i++) {
        $bindNames[] = &$params[$i];
    }
    call_user_func_array([$countStmt, 'bind_param'], $bindNames);
}
$countStmt->execute();
$countRes = $countStmt->get_result()->fetch_assoc();
$totalRows = (int)$countRes['total'];
$totalPages = (int)ceil($totalRows / $limit);
$countStmt->close();

// Build ORDER BY safely using allowedSorts mapping
$orderExpr = $allowedSorts[$sort];
$orderBy = "ORDER BY $orderExpr $dir";

// Main select (attach attachments_count subquery)
$sql = "
    SELECT
      r.id, r.report_code, r.title, r.content, r.created_at,
      u.username AS reporter_username,
      c.code AS category_code, c.name AS category_name,
      p.code AS priority_code, p.name AS priority_name,
      s.code AS status_code, s.name AS status_name
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN priorities p ON r.priority_id = p.id
    LEFT JOIN statuses s ON r.current_status_id = s.id
    $whereSql
    $orderBy
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    error_log('Prepare error (list): ' . $conn->error);
    die('Lỗi truy vấn (list).');
}

// bind parameters: first the where params, then limit, offset
$bindTypes = $paramTypes . 'ii';
$bindValues = $params;
$bindValues[] = $limit;
$bindValues[] = $offset;

$bindParams = [];
$bindParams[] = &$bindTypes;
for ($i = 0; $i < count($bindValues); $i++) {
    $bindParams[] = &$bindValues[$i];
}

call_user_func_array([$stmt, 'bind_param'], $bindParams);

$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_all(MYSQLI_ASSOC);

?>
<link rel="stylesheet" href="assets/css/report_list.css">

<div class="container">
    <h2>Danh sách phản ánh</h2>
    
    <form method="get" action="" class="report-controls">
        
        <?php if (isset($_GET['sort'])): ?>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($_GET['sort']) ?>">
        <?php endif; ?>
        <?php if (isset($_GET['dir'])): ?>
            <input type="hidden" name="dir" value="<?= htmlspecialchars($_GET['dir']) ?>">
        <?php endif; ?>

        <div class="search-form">
            <input type="text" name="search" class="search-bar" placeholder="Tìm kiếm phản ánh..."
                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit" class="btn-primary">Tìm</button>
        </div>

        <div class="filter-form"> 
            <label>
                Chuyên mục:
                <select name="category">
                    <option value="">Tất cả</option>
                    <?php
                    // Reset pointer về đầu nếu biến $cat đã dùng (tùy implementation), 
                    $cat = $conn->query("SELECT code, name FROM categories");
                    while ($c = $cat->fetch_assoc()):
                        $sel = ($filter_category !== null && $filter_category === $c['code']) ? 'selected' : '';
                    ?>
                        <option value="<?=htmlspecialchars($c['code'])?>" <?= $sel ?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endwhile; $cat->free(); ?>
                    <option value="uncategorized" <?= ($filter_category === 'uncategorized') ? 'selected' : '' ?>>Chưa phân loại</option>
                </select>
            </label>

            <label>
                Độ ưu tiên:
                <select name="priority">
                    <option value="">Tất cả</option>
                    <?php
                    $pr = $conn->query("SELECT code, name FROM priorities");
                    while ($r = $pr->fetch_assoc()):
                        $sel = ($filter_priority !== null && $filter_priority === $r['code']) ? 'selected' : '';
                    ?>
                        <option value="<?=htmlspecialchars($r['code'])?>" <?= $sel ?>><?=htmlspecialchars($r['name'])?></option>
                    <?php endwhile; $pr->free(); ?>
                    <option value="uncategorized" <?= ($filter_priority === 'uncategorized') ? 'selected' : '' ?>>Chưa phân loại</option>
                </select>
            </label>

            <label>
                Trạng thái:
                <select name="status">
                    <option value="">Tất cả</option>
                    <?php
                    $st = $conn->query("SELECT code, name FROM statuses");
                    while ($row = $st->fetch_assoc()):
                        $sel = ($filter_status !== null && $filter_status === $row['code']) ? 'selected' : '';
                    ?>
                        <option value="<?=htmlspecialchars($row['code'])?>" <?= $sel ?>><?=htmlspecialchars($row['name'])?></option>
                    <?php endwhile; $st->free(); ?>
                </select>
            </label>

            <div class="filter-actions">
                <button type="submit" class="btn-primary">Lọc</button>
                <button type="button" id="btn-reset" class="btn-secondary">Đặt lại</button>
            </div>
        </div>
    </form>

    <div class="btn-action">
        <a href="report_create.php" class="btn-primary">Gửi phản ánh mới</a>

        <div class="view-switch">
            <button type="button" class="view-btn" data-view="cards" aria-pressed="false" title="Xem dạng thẻ">
                <span class="icon">⊞</span>
            </button>

            <button type="button" class="view-btn" data-view="table" aria-pressed="true" title="Xem dạng bảng">
                <span class="icon">≡</span>
            </button>
        </div>

    </div>

    <?php if ($result->num_rows === 0): ?>
        <div class="card">Không có phản ánh nào phù hợp.</div>
    <?php else: ?>
        <?php
        // helper để xây link sort giữ nguyên filters/search/page
        function build_sort_link($col, $label, $currentSort, $currentDir) {
            // lấy query hiện tại
            $q = $_GET;
            // nếu đang sort cùng cột => đảo chiều, ngược lại mặc định desc cho created_at, asc cho text (ta chọn asc)
            if ($currentSort === $col) {
                $newDir = ($currentDir === 'asc') ? 'desc' : 'asc';
            } else {
                // mặc định cho thời gian là desc, còn lại asc
                $newDir = ($col === 'created_at') ? 'desc' : 'asc';
            }
            $q['sort'] = $col;
            $q['dir']  = $newDir;
            // reset page khi đổi sort
            if (isset($q['page'])) unset($q['page']);
            $href = htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query($q));
            // biểu tượng
            $icon = '';
            if ($currentSort === $col) {
                $icon = $currentDir === 'asc' ? ' ▲' : ' ▼';
            }
            // aria-sort
            $aria = 'none';
            if ($currentSort === $col) $aria = ($currentDir === 'asc') ? 'ascending' : 'descending';

            return [
                'href' => $href,
                'label' => htmlspecialchars($label . $icon),
                'aria' => $aria
            ];
        }

        // header columns definition: key => label
        $cols = [
            'idx' => 'STT',
            'report_code' => 'Mã',
            'title' => 'Tiêu đề',
            'username' => 'Người gửi',
            'category' => 'Chuyên mục',
            'priority' => 'Ưu tiên',
            'status' => 'Trạng thái',
            'created_at' => 'Thời gian',
        ];
        ?>

        <div class="table-wrapper">
            <ul class="reports-card">
                <?php foreach ($data as $row): ?>
                    <li class="report-item">
                        <div class="meta">
                            <strong class="title">
                                <a href="report_view.php?rid=<?=urlencode($row['id'])?>"><?=htmlspecialchars($row['title'])?></a>
                            </strong>
                            <span class="time"><?=htmlspecialchars($row['created_at'])?></span>
                        </div>

                        <div class="tag">
                            <?php if (!empty($row['category_code'])): ?>
                                <span class="badge category"><?=htmlspecialchars($row['category_name'] ?? 'Chưa phân loại')?></span>
                            <?php endif; ?>
                            <?php if (!empty($row['priority_code'])): ?>
                                <span class="badge priority-<?= htmlspecialchars($row['priority_code']) ?>"><?=htmlspecialchars($row['priority_name'] ?? 'Chưa phân loại')?></span>
                            <?php endif; ?>
                            <?php if (!empty($row['status_code'])): ?>
                                <span class="badge status-<?= htmlspecialchars($row['status_code']) ?>"><?=htmlspecialchars($row['status_name'])?></span>
                            <?php endif; ?>
                        </div>

                        <div class="details">
                            <div class="left">
                                <div class="small">Người gửi: <?=htmlspecialchars($row['reporter_username'] ?? 'Ẩn danh')?></div>
                                <div class="small">Mã: <?=htmlspecialchars($row['report_code'] ?? '')?></div>
                            </div>

                            <div class="right">
                                
                            </div>
                        </div>

                        <p class="excerpt"><?=nl2br(htmlspecialchars(mb_strimwidth($row['content'], 0, 300, '...')))?></p>
                    </li>
                <?php endforeach; ?>
            </ul>

            <table class="reports-table" role="table" aria-label="Danh sách phản ánh">
                <thead>
                    <tr>
                        <?php
                        foreach ($cols as $colKey => $colLabel) {
                            // cột idx không sort
                            if ($colKey === 'idx') {
                                echo "<th scope=\"col\" class=\"col-idx\">{$colLabel}</th>";
                                continue;
                            }
                            $sortLink = build_sort_link($colKey, $colLabel, $sort, $dir);
                            echo '<th scope="col" class="col-'.htmlspecialchars($colKey).'">';
                            echo "<a href=\"{$sortLink['href']}\" class=\"sort-link\" aria-sort=\"{$sortLink['aria']}\">{$sortLink['label']}</a>";
                            echo '</th>';
                        }
                        ?>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $i = $offset + 1;
                    if (count($data) === 0):
                    ?>
                        <tr><td colspan="<?=count($cols)?>" class="no-data">Không có phản ánh phù hợp.</td></tr>
                    <?php
                    else:
                        foreach ($data as $row):
                            $href = 'report_view.php?rid=' . urlencode($row['id']);
                    ?>
                        <tr class="table-row" data-href="<?=$href?>">
                            <td class="col-idx"><?= $i++ ?></td>
                            <td class="col-report_code"><?= htmlspecialchars($row['report_code'] ?? '') ?></td>
                            <td class="col-title"><?= htmlspecialchars($row['title']) ?></td>
                            <td class="col-username"><?= htmlspecialchars($row['reporter_username'] ?? 'Ẩn danh') ?></td>
                            <td class="col-category">
                                <?= htmlspecialchars($row['category_name'] ?? 'Chưa phân loại') ?>
                            </td>
                            <td class="col-priority priority-<?= htmlspecialchars($row['priority_code'] ?? 'uncategorized') ?>">
                                <?= htmlspecialchars($row['priority_name'] ?? 'Chưa phân loại') ?>
                            </td>

                            <td class="col-status status-<?= htmlspecialchars($row['status_code']) ?>">
                                <?= htmlspecialchars($row['status_name']) ?>
                            </td>

                            <?php
                            $datetime = $row['created_at'];
                            $day = date('d/m/Y', strtotime($datetime));
                            $time = date('H:i:s', strtotime($datetime));
                            ?>

                            <td class="col-created_at">
                                <div class="created-date"><?= $day ?></div>
                                <div class="created-time"><?= $time ?></div>
                            </td>

                        </tr>
                    <?php
                        endforeach;
                    endif;
                    ?>
                </tbody>
            </table>
        </div>
        

        <!-- Pagination -->
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&laquo; Trước</a>
            <?php endif; ?>

            <span>Trang <?= $page ?> / <?= $totalPages ?></span>

            <?php if ($page < $totalPages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Sau &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>
<script src="assets/js/report_list.js"></script>

<?php
$stmt->close();
$conn->close();

require_once __DIR__ . '/includes/footer.php';
?>
