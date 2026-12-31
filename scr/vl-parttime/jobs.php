<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$districts = get_districts($pdo);
$categories = get_categories($pdo);
$shifts = get_shifts($pdo);
$weekdays = weekdays_list();

// Đọc tham số lọc thông minh
$q = trim((string)($_GET['q'] ?? ''));
$districtId = (int)($_GET['district_id'] ?? 0);
$wardId = (int)($_GET['ward_id'] ?? 0);
$categoryId = (int)($_GET['category_id'] ?? 0);
$employerId = (int)($_GET['employer_id'] ?? 0);
$selectedEmployerName = '';
if ($employerId > 0) {
    $empNameStmt = $pdo->prepare('SELECT company_name FROM employer_profiles WHERE user_id = ? LIMIT 1');
    $empNameStmt->execute([$employerId]);
    $selectedEmployerName = (string)($empNameStmt->fetchColumn() ?: '');
    if ($selectedEmployerName === '') {
        $employerId = 0;
    }
}
$minSalaryRaw = trim((string)($_GET['min_salary'] ?? '0'));
$minSalaryUnit = '';
$minSalary = 0;
if (str_contains($minSalaryRaw, ':')) {
    [$unitPart, $valPart] = explode(':', $minSalaryRaw, 2);
    if (in_array($unitPart, ['hour', 'shift', 'month'], true)) {
        $minSalaryUnit = $unitPart;
        $minSalary = max(0, (int)$valPart);
    }
} else {
    $minSalary = max(0, (int)$minSalaryRaw);
    if ($minSalary > 0 && $minSalary < 100000) {
        $minSalaryUnit = 'hour';
    } elseif ($minSalary >= 100000 && $minSalary < 1000000) {
        $minSalaryUnit = 'shift';
    }
}
$selectedSalaryValue = ($minSalary > 0 && $minSalaryUnit !== '') ? ($minSalaryUnit . ':' . $minSalary) : '0';
$workDay = trim((string)($_GET['work_day'] ?? ''));
$verifiedOnly = isset($_GET['verified_only']) && $_GET['verified_only'] === '1';
$sort = (string)($_GET['sort'] ?? 'newest');

$rawShiftIds = $_GET['shift_ids'] ?? [];
if (!is_array($rawShiftIds)) {
    $rawShiftIds = [$rawShiftIds];
}
$selectedShiftIds = array_values(array_unique(array_filter(array_map('intval', $rawShiftIds), fn($id) => $id > 0)));

$wards = $districtId > 0 ? get_wards_by_district($pdo, $districtId) : [];

// Xây dựng truy vấn động an toàn với prepared statements
$where = ["j.status = 'approved'", "u.is_active = 1"];
$params = [];

if ($q !== '') {
    $where[] = '(j.title LIKE ? OR j.description LIKE ? OR ep.company_name LIKE ? OR j.work_address LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($districtId > 0) {
    $where[] = 'j.district_id = ?';
    $params[] = $districtId;
}

if ($wardId > 0) {
    $where[] = 'j.ward_id = ?';
    $params[] = $wardId;
}

if ($categoryId > 0) {
    $where[] = 'j.category_id = ?';
    $params[] = $categoryId;
}

if ($employerId > 0) {
    $where[] = 'j.employer_id = ?';
    $params[] = $employerId;
}

if ($minSalary > 0) {
    if ($minSalaryUnit !== '') {
        $where[] = 'j.salary_unit = ? AND (j.salary_max >= ? OR j.salary_min >= ?)';
        $params[] = $minSalaryUnit;
    } else {
        $where[] = '(j.salary_max >= ? OR j.salary_min >= ?)';
    }
    $params[] = $minSalary;
    $params[] = $minSalary;
}

if ($workDay !== '' && array_key_exists($workDay, $weekdays)) {
    $where[] = 'FIND_IN_SET(?, j.work_days) > 0';
    $params[] = $workDay;
}

if ($verifiedOnly) {
    $where[] = "ep.verification_status = 'verified'";
}

if (!empty($selectedShiftIds)) {
    $placeholders = implode(',', array_fill(0, count($selectedShiftIds), '?'));
    $where[] = "EXISTS (SELECT 1 FROM job_shifts jsf WHERE jsf.job_id = j.id AND jsf.shift_id IN ($placeholders))";
    foreach ($selectedShiftIds as $sid) {
        $params[] = $sid;
    }
}

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'salary_desc' => 'j.salary_max DESC, j.created_at DESC',
    'views_desc' => 'j.views_count DESC, j.created_at DESC',
    default => "(ep.verification_status = 'verified') DESC, j.created_at DESC",
};

// Phân trang
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$countSql = "
    SELECT COUNT(DISTINCT j.id)
    FROM jobs j
    INNER JOIN users u ON u.id = j.employer_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    WHERE $whereSql
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalCount = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalCount / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "
    SELECT j.*, ep.company_name, ep.verification_status,
           d.name AS district_name, w.name AS ward_name, c.name AS category_name,
           GROUP_CONCAT(DISTINCT s.name ORDER BY s.id SEPARATOR '||') AS shift_names
    FROM jobs j
    INNER JOIN users u ON u.id = j.employer_id
    INNER JOIN employer_profiles ep ON ep.user_id = j.employer_id
    INNER JOIN districts d ON d.id = j.district_id
    LEFT JOIN wards w ON w.id = j.ward_id
    INNER JOIN categories c ON c.id = j.category_id
    LEFT JOIN job_shifts js ON js.job_id = j.id
    LEFT JOIN shifts s ON s.id = js.shift_id
    WHERE $whereSql
    GROUP BY j.id
    ORDER BY $orderSql
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$useMap = true;
$pageTitle = 'Tìm việc làm Part-Time Vĩnh Long';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Tìm kiếm việc làm Part-Time tại Vĩnh Long</h1>
        <p>Bộ lọc thông minh theo khung ca làm việc, ngành nghề, mức lương và địa bàn Khu vực / Phường / Xã của Tỉnh Vĩnh Long mới.</p>
    </div>
</div>

<div class="container filter-layout">
    <aside class="card">
        <h3 style="margin-top: 0; font-size: 1.08rem;">Bộ lọc thông minh</h3>
        <form method="get" action="<?= e(url('jobs.php')) ?>">
            <div class="form-group">
                <label for="filter_q">Từ khóa công việc</label>
                <input type="text" id="filter_q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Tên việc, quán, kỹ năng...">
            </div>

            <div class="form-group">
                <label for="filter_district">Khu vực (Tỉnh Vĩnh Long mới)</label>
                <select id="filter_district" name="district_id" class="form-control" data-ward-target="filter_ward">
                    <option value="">-- Tất cả Vĩnh Long mới --</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $districtId === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filter_ward">Phường / Xã</label>
                <select id="filter_ward" name="ward_id" class="form-control" data-default-label="-- Tất cả Phường/Xã --">
                    <option value="">-- Tất cả Phường/Xã --</option>
                    <?php foreach ($wards as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= $wardId === (int)$w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filter_category">Ngành nghề</label>
                <select id="filter_category" name="category_id" class="form-control">
                    <option value="">-- Tất cả ngành nghề --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Ca làm việc phù hợp</label>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <?php foreach ($shifts as $s): ?>
                        <label class="check-item">
                            <input type="checkbox" name="shift_ids[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $selectedShiftIds, true) ? 'checked' : '' ?>>
                            <span><strong><?= e($s['name']) ?></strong> <small class="text-muted">(<?= e($s['time_range']) ?>)</small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="filter_day">Ngày có thể đi làm</label>
                <select id="filter_day" name="work_day" class="form-control">
                    <option value="">-- Bất kỳ ngày nào --</option>
                    <?php foreach ($weekdays as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $workDay === $code ? 'selected' : '' ?>>
                            <?= e($label) ?> (<?= e($code) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filter_salary">Mức lương tối thiểu (VNĐ)</label>
                <select id="filter_salary" name="min_salary" class="form-control">
                    <option value="0" <?= $selectedSalaryValue === '0' ? 'selected' : '' ?>>Tất cả mức lương</option>
                    <option value="hour:20000" <?= $selectedSalaryValue === 'hour:20000' ? 'selected' : '' ?>>Từ 20.000đ/giờ trở lên</option>
                    <option value="hour:25000" <?= $selectedSalaryValue === 'hour:25000' ? 'selected' : '' ?>>Từ 25.000đ/giờ trở lên</option>
                    <option value="hour:30000" <?= $selectedSalaryValue === 'hour:30000' ? 'selected' : '' ?>>Từ 30.000đ/giờ trở lên</option>
                    <option value="shift:150000" <?= $selectedSalaryValue === 'shift:150000' ? 'selected' : '' ?>>Từ 150.000đ/ca trở lên</option>
                </select>
            </div>

            <div class="form-group">
                <label class="check-item">
                    <input type="checkbox" name="verified_only" value="1" <?= $verifiedOnly ? 'checked' : '' ?>>
                    <span>Chỉ hiện cơ sở <strong>Đã xác thực uy tín</strong></span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Áp dụng bộ lọc</button>
            <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-block mt-2">Xóa bộ lọc</a>
        </form>
    </aside>

    <section>
        <div class="card mb-3" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <div>
                Tìm thấy <strong><?= $totalCount ?></strong> việc làm phù hợp
                <?php if ($selectedEmployerName !== ''): ?>
                    <span class="badge badge-primary" style="margin-left:6px;">Cơ sở: <?= e($selectedEmployerName) ?></span>
                    <a href="<?= e(url('jobs.php')) ?>" class="text-small" style="margin-left:6px;">Bỏ lọc cơ sở</a>
                <?php endif; ?>
            </div>
            <form method="get" action="<?= e(url('jobs.php')) ?>" style="display:flex; align-items:center; gap:8px;">
                <?php
                // Giữ lại các filter hiện tại khi đổi sắp xếp
                foreach (['q' => $q, 'district_id' => $districtId, 'ward_id' => $wardId, 'category_id' => $categoryId, 'employer_id' => $employerId, 'min_salary' => $selectedSalaryValue !== '0' ? $selectedSalaryValue : '', 'work_day' => $workDay] as $k => $v) {
                    if ($v !== '' && $v !== 0) {
                        echo '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
                    }
                }
                if ($verifiedOnly) {
                    echo '<input type="hidden" name="verified_only" value="1">';
                }
                foreach ($selectedShiftIds as $sid) {
                    echo '<input type="hidden" name="shift_ids[]" value="' . (int)$sid . '">';
                }
                ?>
                <label for="sortSelect" class="text-small text-muted" style="margin:0;">Sắp xếp:</label>
                <select id="sortSelect" name="sort" class="form-control" style="width:auto;" onchange="this.form.submit()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Uy tín &amp; Mới nhất</option>
                    <option value="salary_desc" <?= $sort === 'salary_desc' ? 'selected' : '' ?>>Lương cao đến thấp</option>
                    <option value="views_desc" <?= $sort === 'views_desc' ? 'selected' : '' ?>>Nhiều lượt xem nhất</option>
                </select>
            </form>
        </div>

        <?php if (!empty($jobs)): ?>
            <?php
            $mapJobsPayload = [];
            foreach ($jobs as $mj) {
                if (!empty($mj['latitude']) && !empty($mj['longitude'])) {
                    $mapJobsPayload[] = [
                        'id' => (int)$mj['id'],
                        'title' => $mj['title'],
                        'company' => $mj['company_name'],
                        'verified' => ($mj['verification_status'] ?? '') === 'verified',
                        'salary' => format_salary((int)$mj['salary_min'], (int)$mj['salary_max'], (string)$mj['salary_unit']),
                        'address' => $mj['work_address'],
                        'latitude' => (float)$mj['latitude'],
                        'longitude' => (float)$mj['longitude'],
                        'url' => url('job-detail.php?id=' . (int)$mj['id']),
                    ];
                }
            }
            ?>
            <div class="card mb-3">
                <div class="map-toolbar">
                    <div>
                        <strong>Bản đồ Việc làm Part-Time Tỉnh Vĩnh Long</strong>
                        <div class="text-small text-muted">Hiển thị <?= count($mapJobsPayload) ?> vị trí có ghim bản đồ trong trang hiện tại</div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" id="nearMeBtn" class="btn btn-primary btn-sm">Tìm việc gần tôi (GPS)</button>
                        <button type="button" id="toggleMapBtn" class="btn btn-outline btn-sm">Ẩn/Hiện bản đồ</button>
                    </div>
                </div>
                <div id="jobsMapWrap">
                    <div id="jobsExplorerMap" class="map-box"></div>
                </div>
                <div class="text-small text-muted mt-2" id="nearMeStatus">Bấm vào từng ghim để xem mức lương, địa chỉ và mở chỉ đường đến nơi làm việc.</div>
            </div>
        <?php endif; ?>

        <?php if (empty($jobs)): ?>
            <div class="card text-center">
                <h3 style="margin-top:0;">Không tìm thấy công việc phù hợp</h3>
                <p class="text-muted">Thử nới lỏng bộ lọc ca làm hoặc chọn khu vực lân cận tại Vĩnh Long.</p>
                <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline">Xem tất cả việc làm</a>
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($jobs as $job): ?>
                    <?php include __DIR__ . '/includes/job_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    $queryBase = $_GET;
                    for ($p = 1; $p <= $totalPages; $p++):
                        $queryBase['page'] = $p;
                        $pageUrl = url('jobs.php?' . http_build_query($queryBase));
                    ?>
                        <?php if ($p === $page): ?>
                            <span class="active"><?= $p ?></span>
                        <?php else: ?>
                            <a href="<?= e($pageUrl) ?>"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php if (!empty($jobs)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapWrap = document.getElementById('jobsMapWrap');
    const toggleBtn = document.getElementById('toggleMapBtn');
    let mapInstance = null;

    if (window.VLMap) {
        mapInstance = window.VLMap.initJobsExplorerMap({
            mapId: 'jobsExplorerMap',
            jobs: <?= json_encode($mapJobsPayload ?? [], JSON_UNESCAPED_UNICODE) ?>,
            districtId: '<?= $districtId > 0 ? (int)$districtId : 1 ?>',
            nearBtnId: 'nearMeBtn',
            nearStatusId: 'nearMeStatus',
        });
    }

    if (toggleBtn && mapWrap) {
        toggleBtn.addEventListener('click', () => {
            const hidden = mapWrap.style.display === 'none';
            mapWrap.style.display = hidden ? 'block' : 'none';
            if (hidden && mapInstance) {
                setTimeout(() => mapInstance.invalidateSize(), 100);
            }
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
