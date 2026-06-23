<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db/connect.php';

// check admin
if (!isset($_SESSION['user']) || (int)$_SESSION['user']['role_id'] !== 4) {
    http_response_code(403);
    exit('Forbidden');
}

$filename = 'dashboard_report_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');

// KPI
fputcsv($out, ['DASHBOARD KPI']);

$qTotal = $conn->query("SELECT COUNT(*) c FROM reports");
$qNew   = $conn->query("SELECT COUNT(*) c FROM reports r JOIN statuses s ON r.current_status_id=s.id WHERE s.code='new'");
$qProc  = $conn->query("SELECT COUNT(*) c FROM reports r JOIN statuses s ON r.current_status_id=s.id WHERE s.code='in_progress'");
$qUsers = $conn->query("SELECT COUNT(*) c FROM users");

fputcsv($out, ['Tổng phản ánh',        $qTotal->fetch_assoc()['c'] ?? 0]);
fputcsv($out, ['Chờ xử lý',            $qNew->fetch_assoc()['c'] ?? 0]);
fputcsv($out, ['Đang xử lý',            $qProc->fetch_assoc()['c'] ?? 0]);
fputcsv($out, ['Tổng người dùng',       $qUsers->fetch_assoc()['c'] ?? 0]);

fputcsv($out, []); // dòng trống

// THỐNG KÊ THEO NGÀY (7 ngày)
fputcsv($out, ['SỐ PHẢN ÁNH 7 NGÀY GẦN NHẤT']);
fputcsv($out, ['Ngày', 'Số phản ánh']);

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d/m/Y', strtotime($date));

    $q = $conn->query("SELECT COUNT(*) c FROM reports WHERE DATE(created_at)='$date'");
    $count = $q->fetch_assoc()['c'] ?? 0;

    fputcsv($out, [$label, $count]);
}

fputcsv($out, []);

// THỐNG KÊ THEO DANH MỤC
fputcsv($out, ['PHÂN BỐ THEO DANH MỤC']);
fputcsv($out, ['Danh mục', 'Số phản ánh']);

$qCat = $conn->query("
    SELECT c.name, COUNT(r.id) total
    FROM categories c
    LEFT JOIN reports r ON c.id = r.category_id
    GROUP BY c.id
");

while ($row = $qCat->fetch_assoc()) {
    fputcsv($out, [
        $row['name'],
        $row['total']
    ]);
}

fclose($out);
$conn->close();
exit;
