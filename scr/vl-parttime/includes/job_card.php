<?php
declare(strict_types=1);
/**
 * Reusable Job Card partial. Expects $job associative array with:
 * id, title, company_name, verification_status, district_name, ward_name,
 * category_name, salary_min, salary_max, salary_unit, work_days, deadline,
 * shift_names (optional CSV/array), views_count, created_at
 */
$salaryLabel = format_salary((int)$job['salary_min'], (int)$job['salary_max'], (string)$job['salary_unit']);
$locationLabel = trim(($job['ward_name'] ? $job['ward_name'] . ', ' : '') . ($job['district_name'] ?? 'Vĩnh Long'));
$shiftList = [];
if (!empty($job['shift_names'])) {
    $shiftList = is_array($job['shift_names']) ? $job['shift_names'] : explode('||', (string)$job['shift_names']);
}
$hasCoords = !empty($job['latitude']) && !empty($job['longitude']);
?>
<article class="job-card"<?= $hasCoords ? ' data-job-lat="' . e((string)$job['latitude']) . '" data-job-lng="' . e((string)$job['longitude']) . '" data-job-title="' . e($job['title']) . '"' : '' ?>>
    <div>
        <div class="job-card-top">
            <div>
                <h3 class="job-title">
                    <a href="<?= e(url('job-detail.php?id=' . (int)$job['id'])) ?>"><?= e($job['title']) ?></a>
                </h3>
                <div class="job-company">
                    <span><?= e($job['company_name']) ?></span>
                    <?php if (($job['verification_status'] ?? '') === 'verified'): ?>
                        <span class="badge badge-success" title="Cơ sở đã được Admin xác thực uy tín">Đã xác thực</span>
                    <?php endif; ?>
                </div>
            </div>
            <span class="job-salary"><?= e($salaryLabel) ?></span>
        </div>

        <div class="job-meta mt-2">
            <span class="meta-tag"><?= e($locationLabel) ?></span>
            <span class="meta-tag"><?= e($job['category_name']) ?></span>
            <span class="meta-tag"><?= e($job['work_days']) ?></span>
            <?php if ($hasCoords): ?>
                <span class="meta-tag">Có bản đồ</span>
                <span class="distance-badge"></span>
            <?php endif; ?>
        </div>

        <?php if (!empty($shiftList)): ?>
            <?= daybar($shiftList) ?>
            <div class="shift-pills">
                <?php foreach ($shiftList as $sName): ?>
                    <span class="shift-pill"><?= e($sName) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="job-card-footer">
        <span><?= (int)$job['views_count'] ?> lượt xem</span>
        <a href="<?= e(url('job-detail.php?id=' . (int)$job['id'])) ?>" class="btn btn-outline btn-sm">Xem chi tiết</a>
    </div>
</article>
