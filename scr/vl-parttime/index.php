<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$districts = get_districts($pdo);
$categories = get_categories($pdo);
$shifts = get_shifts($pdo);

// Thống kê nhanh hiển thị ở Hero
$totalJobs = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved'")->fetchColumn();
$verifiedEmployers = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'verified'")->fetchColumn();
$totalCandidates = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'candidate' AND is_active = 1")->fetchColumn();
$totalWards = (int)$pdo->query("SELECT COUNT(*) FROM wards")->fetchColumn();
$totalDistricts = count($districts);

// Lấy 6 tin tuyển dụng nổi bật mới nhất đã được duyệt
$featuredStmt = $pdo->query("
    SELECT j.*, ep.company_name, ep.verification_status,
           d.name AS district_name, w.name AS ward_name, c.name AS category_name,
           GROUP_CONCAT(s.name ORDER BY s.id SEPARATOR '||') AS shift_names
    FROM jobs j
    INNER JOIN users u ON u.id = j.employer_id AND u.is_active = 1
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    LEFT JOIN wards w ON w.id = j.ward_id
    INNER JOIN categories c ON c.id = j.category_id
    LEFT JOIN job_shifts js ON js.job_id = j.id
    LEFT JOIN shifts s ON s.id = js.shift_id
    WHERE j.status = 'approved'
    GROUP BY j.id
    ORDER BY (ep.verification_status = 'verified') DESC, j.created_at DESC
    LIMIT 6
");
$featuredJobs = $featuredStmt->fetchAll();

// Thống kê số lượng việc làm theo khu vực Vĩnh Long
$districtCounts = $pdo->query("
    SELECT d.id, d.name, d.type, COUNT(j.id) AS job_count
    FROM districts d
    LEFT JOIN jobs j ON j.district_id = d.id AND j.status = 'approved'
    GROUP BY d.id
    ORDER BY job_count DESC, d.id ASC
")->fetchAll();

$pageTitle = 'Việc làm part-time Vĩnh Long';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Tìm việc part-time ở Vĩnh Long theo ca bạn rảnh</h1>
        <p>Lọc theo ca sáng, chiều, tối, cuối tuần và theo phường, xã của tỉnh Vĩnh Long mới (gồm Vĩnh Long, Bến Tre, Trà Vinh).</p>

        <form action="<?= e(url('jobs.php')) ?>" method="get" class="hero-search">
                <input type="text" name="q" aria-label="Từ khóa" placeholder="Tìm pha chế, thu ngân, gia sư...">
                <select name="district_id" aria-label="Khu vực">
                    <option value="">Tất cả khu vực Vĩnh Long mới</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="shift_ids[]" aria-label="Ca làm">
                    <option value="">Mọi ca làm việc</option>
                    <?php foreach ($shifts as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['time_range']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-accent">Tìm việc</button>
            </form>

        <dl class="hero-stats">
            <div><dt>tin đang tuyển</dt><dd><?= $totalJobs ?></dd></div>
            <div><dt>cơ sở đã xác thực</dt><dd><?= $verifiedEmployers ?></dd></div>
            <div><dt>phường, xã</dt><dd><?= $totalWards ?></dd></div>
            <div><dt>hồ sơ sinh viên</dt><dd><?= $totalCandidates ?></dd></div>
        </dl>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Chọn theo ca làm</h2>
                <p>Chọn khung giờ khớp với lịch học của bạn</p>
            </div>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Bộ lọc nâng cao</a>
        </div>

        <div class="shift-chips">
            <?php foreach ($shifts as $s): ?>
                <a class="shift-chip" href="<?= e(url('jobs.php?shift_ids[]=' . (int)$s['id'])) ?>">
                    <strong><?= e($s['name']) ?></strong>
                    <span><?= e($s['time_range']) ?></span>
                    <?= daybar([$s['name']]) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Tin mới đã duyệt</h2>
                <p>Cơ sở đã xác thực được xếp trước</p>
            </div>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Xem tất cả việc làm</a>
        </div>

        <?php if (empty($featuredJobs)): ?>
            <div class="card text-center text-muted">Hiện chưa có tin tuyển dụng nào đang mở.</div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($featuredJobs as $job): ?>
                    <?php include __DIR__ . '/includes/job_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Việc làm theo khu vực</h2>
                <p>Bấm vào một khu vực để xem tin đang mở</p>
            </div>
        </div>
        <div class="area-list">
            <?php foreach ($districtCounts as $dc): ?>
                <a href="<?= e(url('jobs.php?district_id=' . (int)$dc['id'])) ?>" class="area-row">
                    <strong><?= e($dc['name']) ?></strong>
                    <span><?= (int)$dc['job_count'] ?> việc làm đang mở</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <ol class="steps">
            <li>
                <h3>Lọc theo ca và phường, xã</h3>
                <p class="text-muted text-small">Chọn cùng lúc nhiều ca làm (sáng, chiều, tối, cuối tuần) và thu hẹp theo phường, xã.</p>
            </li>
            <li>
                <h3>Nộp hồ sơ trực tuyến</h3>
                <p class="text-muted text-small">Tạo CV với trường, ngành, ca rảnh hoặc đính kèm PDF/DOCX, rồi theo dõi trạng thái phản hồi.</p>
            </li>
            <li>
                <h3>Kiểm tra trước khi đăng</h3>
                <p class="text-muted text-small">Quản trị viên duyệt từng tin. Hệ thống quét từ khóa thu phí, đặt cọc và có nút báo cáo vi phạm.</p>
            </li>
        </ol>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
