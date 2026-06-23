<?php
// public/admin.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

// CHECK QUYỀN ADMIN (Role ID = 4)
if (!isset($_SESSION['user']) || (int)$_SESSION['user']['role_id'] !== 4) {
    header('Location: login.php');
    exit;
}

$currentUser = $_SESSION['user'];

// LẤY SỐ LIỆU KPI
$qTotal = $conn->query("SELECT COUNT(*) as c FROM reports");
$totalReports = $qTotal->fetch_assoc()['c'] ?? 0;

$qNew = $conn->query("SELECT COUNT(*) as c FROM reports r JOIN statuses s ON r.current_status_id = s.id WHERE s.code = 'new'");
$newReports = $qNew->fetch_assoc()['c'] ?? 0;

$qProcess = $conn->query("SELECT COUNT(*) as c FROM reports r JOIN statuses s ON r.current_status_id = s.id WHERE s.code = 'in_progress'");
$processReports = $qProcess->fetch_assoc()['c'] ?? 0;

$qUsers = $conn->query("SELECT COUNT(*) as c FROM users");
$totalUsers = $qUsers->fetch_assoc()['c'] ?? 0;

// BIỂU ĐỒ TRÒN
$catLabels = [];
$catData = [];
$qCat = $conn->query("SELECT c.name, COUNT(r.id) as total FROM categories c LEFT JOIN reports r ON c.id = r.category_id GROUP BY c.id");
while ($row = $qCat->fetch_assoc()) {
    $catLabels[] = $row['name'];
    $catData[] = $row['total'];
}

// BIỂU ĐỒ CỘT (7 ngày)
$daysLabels = [];
$daysData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $daysLabels[] = date('d/m', strtotime($date));
    $qDay = $conn->query("SELECT COUNT(*) as c FROM reports WHERE DATE(created_at) = '$date'");
    $daysData[] = $qDay->fetch_assoc()['c'] ?? 0;
}

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin.css">
<script src="assets/js/chart.js"></script>

<div class="admin-wrapper">
    
    <?php require_once __DIR__ . '/includes/admin-nav.php'; ?>

    <main class="admin-main">
        
        <div class="dashboard-header-bar">
            <h2 class="page-title">Tổng quan</h2>

            <a href="report_export.php" class="btn-primary btn-export">
                Xuất thống kê
            </a>
        </div>


        <div class="dashboard-content">
            
            <div class="kpi-grid">
                <div class="kpi-card card-blue">
                    <div class="kpi-info">
                        <span class="kpi-label">Tổng phản ánh</span>
                        <h3 class="kpi-value"><?= number_format($totalReports) ?></h3>
                    </div>
                </div>
                
                <div class="kpi-card card-red">
                    <div class="kpi-info">
                        <span class="kpi-label">Chờ xử lý</span>
                        <h3 class="kpi-value"><?= number_format($newReports) ?></h3>
                    </div>
                </div>

                <div class="kpi-card card-orange">
                    <div class="kpi-info">
                        <span class="kpi-label">Đang xử lý</span>
                        <h3 class="kpi-value"><?= number_format($processReports) ?></h3>
                    </div>
                </div>

                <div class="kpi-card card-purple">
                    <div class="kpi-info">
                        <span class="kpi-label">Người dùng</span>
                        <h3 class="kpi-value"><?= number_format($totalUsers) ?></h3>
                    </div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <h4>Lượt phản ánh tuần qua</h4>
                    </div>
                    <div class="chart-body">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h4>Phân bố theo Danh mục</h4>
                    </div>
                    <div class="chart-body">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="logs-section">
                <h4 class="section-title">Hoạt động gần đây</h4>
                <div class="logs-list">
                    <?php
                    $qLogs = $conn->query("SELECT rs.*, u.username, s.name as status_name, r.report_code 
                                           FROM report_status rs 
                                           JOIN users u ON rs.changed_by = u.id 
                                           JOIN statuses s ON rs.status_id = s.id 
                                           JOIN reports r ON rs.report_id = r.id 
                                           ORDER BY rs.changed_at DESC LIMIT 5");
                    while($log = $qLogs->fetch_assoc()):
                    ?>
                        <div class="log-item">
                            <span class="log-time"><?= date('H:i d/m', strtotime($log['changed_at'])) ?></span>
                            <span class="log-content">
                                <strong><?= htmlspecialchars($log['username']) ?></strong> 
                                cập nhật 
                                <a href="report_manage.php?rid=<?= $log['report_id'] ?>">#<?= $log['report_code'] ?></a> 
                                : <span class="log-status"><?= htmlspecialchars($log['status_name']) ?></span>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
    const CHART_DATA = {
        categories: {
            labels: <?= json_encode($catLabels) ?>,
            data: <?= json_encode($catData) ?>
        },
        weekly: {
            labels: <?= json_encode($daysLabels) ?>,
            data: <?= json_encode($daysData) ?>
        }
    };
</script>
<script src="assets/js/admin.js"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
$conn->close();
?>