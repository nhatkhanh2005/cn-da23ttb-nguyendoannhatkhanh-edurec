<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$districts = get_districts($pdo);

$q = trim((string)($_GET['q'] ?? ''));
$districtId = (int)($_GET['district_id'] ?? 0);
$verifiedOnly = isset($_GET['verified_only']) && $_GET['verified_only'] === '1';

$where = ["u.role = 'employer'", 'u.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[] = '(ep.company_name LIKE ? OR ep.business_type LIKE ? OR ep.address LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($districtId > 0) {
    $where[] = 'ep.district_id = ?';
    $params[] = $districtId;
}
if ($verifiedOnly) {
    $where[] = "ep.verification_status = 'verified'";
}

$sql = "
    SELECT ep.*, u.id AS employer_user_id, d.name AS district_name, w.name AS ward_name,
           (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = u.id AND j.status = 'approved') AS active_jobs
    FROM employer_profiles ep
    INNER JOIN users u ON u.id = ep.user_id
    LEFT JOIN districts d ON d.id = ep.district_id
    LEFT JOIN wards w ON w.id = ep.ward_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY (ep.verification_status = 'verified') DESC, active_jobs DESC, ep.company_name ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employers = $stmt->fetchAll();

$pageTitle = 'Nhà tuyển dụng tại Vĩnh Long';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Nhà tuyển dụng tại Vĩnh Long</h1>
        <p>Danh sách các cơ sở, cửa hàng và doanh nghiệp đang tuyển dụng part-time.</p>
    </div>
</div>

<div class="container">
    <form method="get" action="<?= e(url('employers.php')) ?>" class="card mb-4 employer-filter-form">
        <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Tìm tên quán, cửa hàng, lĩnh vực...">
        <select name="district_id" class="form-control" aria-label="Khu vực">
            <option value="0">-- Tất cả khu vực --</option>
            <?php foreach ($districts as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $districtId === (int)$d['id'] ? 'selected' : '' ?>>
                    <?= e($d['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label class="check-item" style="white-space:nowrap;">
            <input type="checkbox" name="verified_only" value="1" <?= $verifiedOnly ? 'checked' : '' ?>>
            <span>Đã xác thực</span>
        </label>
        <button type="submit" class="btn btn-primary">Lọc cơ sở</button>
    </form>

    <?php if (empty($employers)): ?>
        <div class="card text-center text-muted">
            Không tìm thấy nhà tuyển dụng phù hợp. <a href="<?= e(url('employers.php')) ?>">Xem tất cả cơ sở</a>.
        </div>
    <?php else: ?>
        <div class="text-small text-muted mb-2">Hiển thị <strong><?= count($employers) ?></strong> cơ sở tuyển dụng</div>
        <div class="grid-3">
            <?php foreach ($employers as $emp): ?>
                <?php
                $badge = verification_badge($emp['verification_status']);
                $loc = trim(($emp['ward_name'] ? $emp['ward_name'] . ', ' : '') . ($emp['district_name'] ?? 'Vĩnh Long'));
                ?>
                <div class="job-card">
                    <div>
                        <div class="mb-2" style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                            <span class="text-small text-muted"><strong><?= (int)$emp['active_jobs'] ?></strong> tin đang mở</span>
                        </div>
                        <h3 class="job-title" style="margin-bottom:4px;"><?= e($emp['company_name']) ?></h3>
                        <?php if (!empty($emp['business_type'])): ?>
                            <div class="text-small text-muted mb-2"><?= e($emp['business_type']) ?></div>
                        <?php endif; ?>
                        <div class="text-small text-muted mb-2">
                            <strong>Khu vực:</strong> <?= e($loc) ?>
                        </div>
                        <?php if (!empty($emp['description'])): ?>
                            <p class="text-small text-muted" style="margin:0;">
                                <?= e(mb_strimwidth((string)$emp['description'], 0, 130, '...', 'UTF-8')) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="job-card-footer">
                        <span class="text-small text-muted"><?= !empty($emp['address']) ? e(mb_strimwidth((string)$emp['address'], 0, 32, '...', 'UTF-8')) : 'Vĩnh Long' ?></span>
                        <a href="<?= e(url('jobs.php?employer_id=' . (int)$emp['employer_user_id'])) ?>" class="btn btn-outline btn-sm">Xem việc</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
