<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['employer']);
$pdo = db();

$districts = get_districts($pdo);
$categories = get_categories($pdo);
$shifts = get_shifts($pdo);
$weekdays = weekdays_list();

$editId = (int)($_GET['id'] ?? 0);
$job = null;
$selectedShiftIds = [];
$selectedDays = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ? LIMIT 1');
    $stmt->execute([$editId, (int)$user['id']]);
    $job = $stmt->fetch();
    if (!$job) {
        set_flash('danger', 'Không tìm thấy tin tuyển dụng cần sửa.');
        redirect('employer/jobs.php');
    }
    $sStmt = $pdo->prepare('SELECT shift_id FROM job_shifts WHERE job_id = ?');
    $sStmt->execute([$editId]);
    $selectedShiftIds = array_map('intval', $sStmt->fetchAll(PDO::FETCH_COLUMN));
    $selectedDays = array_filter(explode(',', (string)$job['work_days']));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim((string)($_POST['title'] ?? ''));
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $districtId = (int)($_POST['district_id'] ?? 0);
    $wardId = (int)($_POST['ward_id'] ?? 0);
    $workAddress = trim((string)($_POST['work_address'] ?? ''));
    [$latitude, $longitude] = parse_coordinates($_POST['latitude'] ?? null, $_POST['longitude'] ?? null);
    $salaryMin = max(0, (int)($_POST['salary_min'] ?? 0));
    $salaryMax = max(0, (int)($_POST['salary_max'] ?? 0));
    $salaryUnit = in_array($_POST['salary_unit'] ?? '', ['hour', 'shift', 'month'], true) ? $_POST['salary_unit'] : 'hour';
    $positionsCount = max(1, (int)($_POST['positions_count'] ?? 1));
    $shiftNote = trim((string)($_POST['shift_note'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $requirements = trim((string)($_POST['requirements'] ?? ''));
    $benefits = trim((string)($_POST['benefits'] ?? ''));
    $deadline = trim((string)($_POST['deadline'] ?? ''));

    $days = $_POST['work_days'] ?? [];
    $selectedDays = is_array($days) ? array_values(array_intersect(array_keys($weekdays), $days)) : [];
    $workDaysCsv = !empty($selectedDays) ? implode(',', $selectedDays) : 'T2,T3,T4,T5,T6,T7,CN';

    $rawShifts = $_POST['shift_ids'] ?? [];
    $selectedShiftIds = is_array($rawShifts) ? array_values(array_unique(array_filter(array_map('intval', $rawShifts)))) : [];

    if ($title === '' || $categoryId <= 0 || $districtId <= 0 || $workAddress === '' || $description === '') {
        $errors[] = 'Vui lòng nhập đầy đủ Tiêu đề, Ngành nghề, Khu vực, Địa chỉ làm việc và Mô tả công việc.';
    }
    if ($salaryMax > 0 && $salaryMin > $salaryMax) {
        $errors[] = 'Lương tối thiểu không được lớn hơn lương tối đa.';
    }
    if (empty($selectedShiftIds)) {
        $errors[] = 'Vui lòng chọn ít nhất 1 ca làm việc.';
    }
    if ($wardId > 0 && $districtId > 0) {
        $wardCheck = $pdo->prepare('SELECT 1 FROM wards WHERE id = ? AND district_id = ? LIMIT 1');
        $wardCheck->execute([$wardId, $districtId]);
        if (!$wardCheck->fetch()) {
            $wardId = 0;
        }
    }

    if (empty($errors)) {
        // Tự động quét từ khóa cảnh báo lừa đảo trước khi đưa vào hàng chờ duyệt Admin
        $scanText = implode(' ', [$title, $description, $requirements, $benefits, $shiftNote]);
        $fraudScan = scan_fraud_keywords($scanText, $pdo);

        $pdo->beginTransaction();
        try {
            if ($job) {
                $upd = $pdo->prepare("
                    UPDATE jobs
                    SET category_id = ?, district_id = ?, ward_id = ?, title = ?, work_address = ?,
                        latitude = ?, longitude = ?,
                        salary_min = ?, salary_max = ?, salary_unit = ?, positions_count = ?,
                        work_days = ?, shift_note = ?, description = ?, requirements = ?, benefits = ?,
                        deadline = ?, status = 'pending', fraud_flag = ?, fraud_keywords_matched = ?,
                        moderation_note = NULL, moderated_by = NULL, moderated_at = NULL
                    WHERE id = ? AND employer_id = ?
                ");
                $upd->execute([
                    $categoryId, $districtId, $wardId > 0 ? $wardId : null, $title, $workAddress,
                    $latitude, $longitude,
                    $salaryMin, $salaryMax, $salaryUnit, $positionsCount,
                    $workDaysCsv, $shiftNote, $description, $requirements, $benefits,
                    $deadline !== '' ? $deadline : null,
                    $fraudScan['flagged'], $fraudScan['matched_text'],
                    $editId, (int)$user['id']
                ]);
                $jobId = $editId;
                $pdo->prepare('DELETE FROM job_shifts WHERE job_id = ?')->execute([$jobId]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO jobs (
                        employer_id, category_id, district_id, ward_id, title, work_address,
                        latitude, longitude,
                        salary_min, salary_max, salary_unit, positions_count, work_days, shift_note,
                        description, requirements, benefits, deadline, status, fraud_flag, fraud_keywords_matched
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)
                ");
                $ins->execute([
                    (int)$user['id'], $categoryId, $districtId, $wardId > 0 ? $wardId : null,
                    $title, $workAddress, $latitude, $longitude, $salaryMin, $salaryMax, $salaryUnit, $positionsCount,
                    $workDaysCsv, $shiftNote, $description, $requirements, $benefits,
                    $deadline !== '' ? $deadline : null,
                    $fraudScan['flagged'], $fraudScan['matched_text']
                ]);
                $jobId = (int)$pdo->lastInsertId();
            }

            $insShift = $pdo->prepare('INSERT INTO job_shifts (job_id, shift_id) VALUES (?, ?)');
            foreach ($selectedShiftIds as $sid) {
                $insShift->execute([$jobId, $sid]);
            }

            $pdo->commit();
            if ($fraudScan['flagged'] === 1) {
                set_flash('warning', 'Đã lưu tin tuyển dụng nhưng hệ thống phát hiện từ khóa nhạy cảm (' . $fraudScan['matched_text'] . '). Tin sẽ được Admin kiểm duyệt kỹ trước khi hiển thị.');
            } else {
                set_flash('success', 'Đã lưu tin tuyển dụng! Tin đang ở trạng thái "Chờ kiểm duyệt" để Admin xác minh an toàn trước khi hiển thị.');
            }
            redirect('employer/jobs.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Lỗi lưu tin tuyển dụng: ' . $e->getMessage();
        }
    }
}

// Nếu tạo tin mới, tự động lấy sẵn tọa độ cơ sở từ employer_profiles (nếu đã ghim)
$empLocStmt = $pdo->prepare('SELECT district_id, ward_id, address, latitude, longitude FROM employer_profiles WHERE user_id = ? LIMIT 1');
$empLocStmt->execute([(int)$user['id']]);
$empLoc = $empLocStmt->fetch() ?: [];

$selectedDistrict = (int)($_POST['district_id'] ?? ($job['district_id'] ?? ($empLoc['district_id'] ?? 1)));
$selectedWard = (int)($_POST['ward_id'] ?? ($job['ward_id'] ?? ($empLoc['ward_id'] ?? 0)));
$wards = $selectedDistrict > 0 ? get_wards_by_district($pdo, $selectedDistrict) : [];
$curLat = (string)($_POST['latitude'] ?? ($job['latitude'] ?? ($empLoc['latitude'] ?? '')));
$curLng = (string)($_POST['longitude'] ?? ($job['longitude'] ?? ($empLoc['longitude'] ?? '')));

$useMap = true;
$pageTitle = $job ? 'Chỉnh sửa tin tuyển dụng' : 'Đăng tin tuyển dụng mới';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1><?= $job ? 'Chỉnh sửa tin tuyển dụng' : 'Đăng tin tuyển dụng Part-Time mới' ?></h1>
        <p>Thông tin ca làm và địa điểm tại Vĩnh Long rõ ràng giúp tiếp cận đúng sinh viên phù hợp.</p>
    </div>
</div>

<div class="container" style="max-width: 920px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-3">
            <div><?php foreach ($errors as $err): ?><div>• <?= e($err) ?></div><?php endforeach; ?></div>
        </div>
    <?php endif; ?>

    <form method="post" class="card">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title">Tiêu đề công việc *</label>
            <input type="text" id="title" name="title" class="form-control" value="<?= e($_POST['title'] ?? ($job['title'] ?? '')) ?>" placeholder="VD: Nhân viên Phục vụ Quán Cà phê Ca Tối (Phường Phước Hậu)" required>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="category_id">Ngành nghề *</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">-- Chọn ngành --</option>
                    <?php $curCat = (int)($_POST['category_id'] ?? ($job['category_id'] ?? 0)); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $curCat === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="post_district">Khu vực (Tỉnh Vĩnh Long mới) *</label>
                <select id="post_district" name="district_id" class="form-control" data-ward-target="post_ward" required>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $selectedDistrict === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="post_ward">Phường / Xã</label>
                <select id="post_ward" name="ward_id" class="form-control" data-default-label="-- Chọn Phường/Xã --">
                    <option value="">-- Chọn Phường/Xã --</option>
                    <?php foreach ($wards as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= $selectedWard === (int)$w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="work_address">Địa chỉ làm việc cụ thể *</label>
            <input type="text" id="work_address" name="work_address" class="form-control" value="<?= e($_POST['work_address'] ?? ($job['work_address'] ?? ($empLoc['address'] ?? ''))) ?>" placeholder="Số nhà, tên đường, gần trường học/chợ..." required>
        </div>

        <div class="form-group">
            <label>Ghim vị trí nơi làm việc trên bản đồ (giúp sinh viên tìm đường tới dễ dàng)</label>
            <div class="map-toolbar">
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" id="jobGeocodeBtn" class="btn btn-outline btn-sm">Tìm địa chỉ trên bản đồ</button>
                    <button type="button" id="jobGpsBtn" class="btn btn-outline btn-sm">Lấy vị trí hiện tại (GPS)</button>
                    <button type="button" id="jobClearPinBtn" class="btn btn-outline btn-sm">Xóa ghim</button>
                </div>
                <span class="coord-pill" id="jobCoordBadge">
                    <?= ($curLat !== '' && $curLng !== '') ? e($curLat . ', ' . $curLng) : 'Chưa chọn ghim' ?>
                </span>
            </div>
            <div id="jobPostMap" class="map-box map-box-sm"></div>
            <div class="text-small text-muted mt-1" id="jobMapStatus">Bấm trực tiếp lên bản đồ hoặc kéo thả ghim để đánh dấu chính xác nơi sinh viên sẽ đến làm việc.</div>
            <input type="hidden" id="jobLat" name="latitude" value="<?= e($curLat) ?>">
            <input type="hidden" id="jobLng" name="longitude" value="<?= e($curLng) ?>">
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="salary_min">Lương tối thiểu (VNĐ)</label>
                <input type="number" id="salary_min" name="salary_min" class="form-control" min="0" step="1000" value="<?= (int)($_POST['salary_min'] ?? ($job['salary_min'] ?? 20000)) ?>">
            </div>
            <div class="form-group">
                <label for="salary_max">Lương tối đa (VNĐ)</label>
                <input type="number" id="salary_max" name="salary_max" class="form-control" min="0" step="1000" value="<?= (int)($_POST['salary_max'] ?? ($job['salary_max'] ?? 25000)) ?>">
            </div>
            <div class="form-group">
                <label for="salary_unit">Đơn vị tính lương</label>
                <?php $curUnit = $_POST['salary_unit'] ?? ($job['salary_unit'] ?? 'hour'); ?>
                <select id="salary_unit" name="salary_unit" class="form-control">
                    <option value="hour" <?= $curUnit === 'hour' ? 'selected' : '' ?>>VNĐ / Giờ</option>
                    <option value="shift" <?= $curUnit === 'shift' ? 'selected' : '' ?>>VNĐ / Ca</option>
                    <option value="month" <?= $curUnit === 'month' ? 'selected' : '' ?>>VNĐ / Tháng</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Ca làm việc cần tuyển *</label>
            <div class="checkbox-grid">
                <?php foreach ($shifts as $s): ?>
                    <label class="check-item">
                        <input type="checkbox" name="shift_ids[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $selectedShiftIds, true) ? 'checked' : '' ?>>
                        <span><strong><?= e($s['name']) ?></strong> (<?= e($s['time_range']) ?>)</span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label>Ngày làm việc trong tuần</label>
            <div class="shift-chips">
                <?php foreach ($weekdays as $code => $label): ?>
                    <label class="check-item">
                        <input type="checkbox" name="work_days[]" value="<?= e($code) ?>" <?= in_array($code, $selectedDays, true) ? 'checked' : '' ?>>
                        <span><?= e($code) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="positions_count">Số lượng cần tuyển</label>
                <input type="number" id="positions_count" name="positions_count" class="form-control" min="1" value="<?= (int)($_POST['positions_count'] ?? ($job['positions_count'] ?? 1)) ?>">
            </div>
            <div class="form-group">
                <label for="deadline">Hạn nộp hồ sơ</label>
                <input type="date" id="deadline" name="deadline" class="form-control" value="<?= e($_POST['deadline'] ?? ($job['deadline'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="shift_note">Ghi chú thời gian / xoay ca</label>
                <input type="text" id="shift_note" name="shift_note" class="form-control" value="<?= e($_POST['shift_note'] ?? ($job['shift_note'] ?? '')) ?>" placeholder="VD: Hỗ trợ đổi ca mùa thi">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Mô tả công việc chi tiết *</label>
            <textarea id="description" name="description" class="form-control" required><?= e($_POST['description'] ?? ($job['description'] ?? '')) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="requirements">Yêu cầu ứng viên</label>
                <textarea id="requirements" name="requirements" class="form-control"><?= e($_POST['requirements'] ?? ($job['requirements'] ?? '')) ?></textarea>
            </div>
            <div class="form-group">
                <label for="benefits">Quyền lợi được hưởng</label>
                <textarea id="benefits" name="benefits" class="form-control"><?= e($_POST['benefits'] ?? ($job['benefits'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="alert alert-info mb-3">
            <span>Lưu ý chống lừa đảo: Hệ thống nghiêm cấm nội dung yêu cầu đặt cọc, thu phí, giữ giấy tờ gốc hoặc đa cấp. Tin đăng mới sẽ qua bước kiểm duyệt của Admin trước khi công khai.</span>
        </div>

        <button type="submit" class="btn btn-primary"><?= $job ? 'Cập nhật & Gửi duyệt lại' : 'Đăng tin tuyển dụng' ?></button>
        <a href="<?= e(url('employer/jobs.php')) ?>" class="btn btn-outline">Hủy</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.VLMap) {
        window.VLMap.initPicker({
            mapId: 'jobPostMap',
            latInputId: 'jobLat',
            lngInputId: 'jobLng',
            coordBadgeId: 'jobCoordBadge',
            addressInputId: 'work_address',
            districtSelectId: 'post_district',
            wardSelectId: 'post_ward',
            geocodeBtnId: 'jobGeocodeBtn',
            gpsBtnId: 'jobGpsBtn',
            clearBtnId: 'jobClearPinBtn',
            statusId: 'jobMapStatus',
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
