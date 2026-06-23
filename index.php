<?php
// index.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/includes/functions.php';

// Lấy thêm content, priority, reporter, code
$sqlRecent = "SELECT r.id, r.title, r.created_at, r.content, r.report_code,
              c.id as category_id, c.name as category_name,
              s.name as status_name, s.code as status_code,
              p.name as priority_name, p.code as priority_code,
              u.username as reporter_username
              FROM reports r
              LEFT JOIN categories c ON r.category_id = c.id
              LEFT JOIN statuses s ON r.current_status_id = s.id
              LEFT JOIN priorities p ON r.priority_id = p.id
              LEFT JOIN users u ON r.user_id = u.id
              ORDER BY r.created_at DESC
              LIMIT 10";
$recentReports = $conn->query($sqlRecent)->fetch_all(MYSQLI_ASSOC);

$searchKeyword = isset($_GET['search']) ? trim($_GET['search']) : '';
?>

<link rel="stylesheet" href="assets/css/index.css">
<link rel="stylesheet" href="assets/css/report_list.css">

<div class="homepage-wrapper">
    
    <section class="hero-section">
        <div class="container hero-container">
            <h1 class="hero-title">Cổng tiếp nhận Phản ánh & Kiến nghị NTU</h1>
            <p class="hero-subtitle">Lắng nghe, thấu hiểu và đồng hành cùng sinh viên Đại học Nha Trang</p>
            
            <form action="report_list.php" method="get" class="hero-search-form">
                <input type="text" name="search" class="hero-search-input" placeholder="Nhập từ khóa tìm kiếm..." value="<?= htmlspecialchars($searchKeyword) ?>">
                <button type="submit" class="hero-search-btn">Tìm kiếm</button>
            </form>

            <div class="hero-actions">
                <?php if (!isset($_SESSION['user'])): ?>
                    <a href="login.php" class="btn-hero btn-primary-hero">Đăng nhập để gửi phản ánh</a>
                <?php else: ?>
                    <a href="report_create.php" class="btn-hero btn-primary-hero">Tạo phản ánh mới</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="recent-section" id="recent">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Phản ánh mới nhất</h2>
                <a href="report_list.php" class="view-all-link">Xem tất cả</a>
            </div>

            <?php if (empty($recentReports)): ?>
                <div class="carousel-empty">
                    Chưa có phản ánh nào
                </div>
            <?php else: ?>

            <div class="carousel-wrapper">
                <button class="carousel-btn btn-prev"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>

                <div class="carousel-track-container">
                    <ul class="carousel-track">
                        <?php foreach ($recentReports as $rp): ?>
                            <li class="carousel-slide">
                                <div class="report-item">
                                    <div class="meta">
                                        <strong class="title">
                                            <a href="report_view.php?rid=<?= $rp['id'] ?>"><?= htmlspecialchars($rp['title']) ?></a>
                                        </strong>
                                        <span class="time"><?= date('d/m/Y', strtotime($rp['created_at'])) ?></span>
                                    </div>

                                    <div class="tag">
                                        <?php if (!empty($rp['category_id'])): ?>
                                            <span class="badge category"><?= htmlspecialchars($rp['category_name']) ?></span>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($rp['priority_code'])): ?>
                                            <span class="badge priority-<?= htmlspecialchars($rp['priority_code']) ?>">
                                                <?= htmlspecialchars($rp['priority_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($rp['status_code'])): ?>
                                            <span class="badge status-<?= htmlspecialchars($rp['status_code']) ?>">
                                                <?= htmlspecialchars($rp['status_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="details">
                                        <div class="left">
                                            <div class="small">Người gửi: <strong><?= htmlspecialchars($rp['reporter_username'] ?? 'Ẩn danh') ?></strong></div>
                                            <div class="small">Mã: <?= htmlspecialchars($rp['report_code']) ?></div>
                                        </div>
                                    </div>

                                    <p class="excerpt">
                                        <?= nl2br(htmlspecialchars(mb_strimwidth($rp['content'], 0, 150, '...'))) ?>
                                    </p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <button class="carousel-btn btn-next"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></button>
            </div>

            <?php endif; ?>
            
            <div class="carousel-nav">
                <?php foreach ($recentReports as $index => $rp): ?>
                    <button class="carousel-indicator <?= $index === 0 ? 'active' : '' ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="process-section">
        <div class="container">
            <h2 class="section-title text-center">Quy trình xử lý</h2>
            <div class="process-steps">
                <div class="step-item"><div class="step-number">1</div><h4>Gửi phản ánh</h4><p>Sinh viên đăng nhập và gửi phản ánh.</p></div>
                <div class="step-line"></div>
                <div class="step-item"><div class="step-number">2</div><h4>Tiếp nhận</h4><p>Hệ thống ghi nhận và chuyển đơn vị.</p></div>
                <div class="step-line"></div>
                <div class="step-item"><div class="step-number">3</div><h4>Xử lý</h4><p>Cán bộ xử lý và phản hồi kết quả.</p></div>
                <div class="step-line"></div>
                <div class="step-item"><div class="step-number">4</div><h4>Đánh giá</h4><p>Sinh viên xác nhận và đánh giá.</p></div>
            </div>
        </div>
    </section>
</div>

<script src="assets/js/index_carousel.js"></script>

<?php
$conn->close();
require_once __DIR__ . '/includes/footer.php';
?>