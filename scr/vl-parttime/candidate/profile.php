<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['candidate']);
$pdo = db();

$districts = get_districts($pdo);
$shifts = get_shifts($pdo);
$weekdays = weekdays_list();

// Đảm bảo luôn có dòng candidate_profiles
$stmt = $pdo->prepare('SELECT * FROM candidate_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([(int)$user['id']]);
$profile = $stmt->fetch();
if (!$profile) {
    $pdo->prepare('INSERT INTO candidate_profiles (user_id) VALUES (?)')->execute([(int)$user['id']]);
    $stmt->execute([(int)$user['id']]);
    $profile = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $schoolName = trim((string)($_POST['school_name'] ?? ''));
    $major = trim((string)($_POST['major'] ?? ''));
    $academicYear = trim((string)($_POST['academic_year'] ?? ''));
    $districtId = (int)($_POST['district_id'] ?? 0);
    $wardId = (int)($_POST['ward_id'] ?? 0);
    if ($wardId > 0 && $districtId > 0) {
        $wardCheck = $pdo->prepare('SELECT 1 FROM wards WHERE id = ? AND district_id = ? LIMIT 1');
        $wardCheck->execute([$wardId, $districtId]);
        if (!$wardCheck->fetch()) {
            $wardId = 0;
        }
    }
    $address = trim((string)($_POST['address'] ?? ''));
    $skills = trim((string)($_POST['skills'] ?? ''));
    $experience = trim((string)($_POST['experience'] ?? ''));
    $bio = trim((string)($_POST['bio'] ?? ''));

    $days = $_POST['available_days'] ?? [];
    $daysCsv = is_array($days) ? implode(',', array_intersect(array_keys($weekdays), $days)) : '';

    $shiftIds = $_POST['available_shift_ids'] ?? [];
    $shiftCsv = is_array($shiftIds) ? implode(',', array_filter(array_map('intval', $shiftIds), fn($v) => $v > 0)) : '';

    if ($fullName === '') {
        set_flash('danger', 'Họ và tên không được để trống.');
        redirect('candidate/profile.php');
    }

    $cvPath = $profile['cv_file_path'];
    if (!empty($_FILES['cv_file']['name'])) {
        $upload = handle_cv_upload($_FILES['cv_file'], (int)$user['id']);
        if (!$upload['ok']) {
            set_flash('danger', $upload['error']);
            redirect('candidate/profile.php');
        }
        $cvPath = $upload['path'];
    }

    $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
        ->execute([$fullName, $phone, (int)$user['id']]);

    $upd = $pdo->prepare('
        UPDATE candidate_profiles
        SET school_name = ?, major = ?, academic_year = ?, district_id = ?, ward_id = ?,
            address = ?, skills = ?, experience = ?, bio = ?,
            available_days = ?, available_shift_ids = ?, cv_file_path = ?
        WHERE user_id = ?
    ');
    $upd->execute([
        $schoolName, $major, $academicYear,
        $districtId > 0 ? $districtId : null,
        $wardId > 0 ? $wardId : null,
        $address, $skills, $experience, $bio,
        $daysCsv, $shiftCsv, $cvPath,
        (int)$user['id']
    ]);

    set_flash('success', 'Cập nhật hồ sơ CV sinh viên thành công!');
    redirect('candidate/profile.php');
}

$selectedDistrict = (int)($profile['district_id'] ?? 0);
$wards = $selectedDistrict > 0 ? get_wards_by_district($pdo, $selectedDistrict) : [];
$selectedDays = array_filter(explode(',', (string)($profile['available_days'] ?? '')));
$selectedShifts = array_map('intval', array_filter(explode(',', (string)($profile['available_shift_ids'] ?? ''))));

$pageTitle = 'Hồ sơ CV Sinh viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Hồ sơ CV Sinh viên trực tuyến</h1>
        <p>Nhà tuyển dụng sẽ xem thông tin này khi bạn nộp hồ sơ ứng tuyển hoặc tải file CV PDF/DOCX.</p>
    </div>
</div>

<div class="container" style="max-width: 900px;">
    <form method="post" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>

        <h3 style="margin-top:0;">1. Thông tin cá nhân &amp; Trường học</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Họ và tên *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Số điện thoại liên hệ</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="school_name">Trường ĐH / CĐ tại Vĩnh Long</label>
                <input type="text" id="school_name" name="school_name" class="form-control" value="<?= e($profile['school_name']) ?>" placeholder="VD: ĐH Sư phạm Kỹ thuật Vĩnh Long">
            </div>
            <div class="form-group">
                <label for="major">Chuyên ngành</label>
                <input type="text" id="major" name="major" class="form-control" value="<?= e($profile['major']) ?>" placeholder="VD: Công nghệ thông tin">
            </div>
            <div class="form-group">
                <label for="academic_year">Năm học</label>
                <select id="academic_year" name="academic_year" class="form-control">
                    <?php foreach (['', 'Năm 1', 'Năm 2', 'Năm 3', 'Năm 4', 'Đã tốt nghiệp'] as $yr): ?>
                        <option value="<?= e($yr) ?>" <?= ($profile['academic_year'] ?? '') === $yr ? 'selected' : '' ?>>
                            <?= $yr === '' ? '-- Chọn --' : e($yr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="cand_district">Khu vực đang ở (Tỉnh Vĩnh Long mới)</label>
                <select id="cand_district" name="district_id" class="form-control" data-ward-target="cand_ward">
                    <option value="">-- Chọn khu vực --</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $selectedDistrict === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="cand_ward">Phường / Xã</label>
                <select id="cand_ward" name="ward_id" class="form-control" data-default-label="-- Chọn Phường/Xã --">
                    <option value="">-- Chọn Phường/Xã --</option>
                    <?php foreach ($wards as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= (int)($profile['ward_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="address">Địa chỉ cụ thể / KTX</label>
                <input type="text" id="address" name="address" class="form-control" value="<?= e($profile['address']) ?>">
            </div>
        </div>

        <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
        <h3>2. Lịch rảnh có thể đi làm Part-Time</h3>

        <div class="form-group">
            <label>Các ngày rảnh trong tuần</label>
            <div class="shift-chips">
                <?php foreach ($weekdays as $code => $label): ?>
                    <label class="check-item">
                        <input type="checkbox" name="available_days[]" value="<?= e($code) ?>" <?= in_array($code, $selectedDays, true) ? 'checked' : '' ?>>
                        <span><?= e($label) ?> (<?= e($code) ?>)</span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label>Ca làm mong muốn</label>
            <div class="checkbox-grid">
                <?php foreach ($shifts as $s): ?>
                    <label class="check-item">
                        <input type="checkbox" name="available_shift_ids[]" value="<?= (int)$s['id'] ?>" <?= in_array((int)$s['id'], $selectedShifts, true) ? 'checked' : '' ?>>
                        <span><strong><?= e($s['name']) ?></strong> (<?= e($s['time_range']) ?>)</span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <hr style="border:none; border-top:1px solid var(--border); margin:18px 0;">
        <h3>3. Kỹ năng, Kinh nghiệm &amp; Tệp CV đính kèm</h3>

        <div class="form-group">
            <label for="skills">Kỹ năng nổi bật</label>
            <input type="text" id="skills" name="skills" class="form-control" value="<?= e($profile['skills']) ?>" placeholder="VD: Giao tiếp tốt, Thu ngân POS, Tin học văn phòng, Tiếng Anh giao tiếp...">
        </div>

        <div class="form-group">
            <label for="experience">Kinh nghiệm làm thêm trước đây</label>
            <textarea id="experience" name="experience" class="form-control"><?= e($profile['experience']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="bio">Giới thiệu bản thân &amp; Mục tiêu</label>
            <textarea id="bio" name="bio" class="form-control"><?= e($profile['bio']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="cv_file">Tải lên file CV PDF/DOC/DOCX (tùy chọn, tối đa 5MB)</label>
            <input type="file" id="cv_file" name="cv_file" class="form-control" accept=".pdf,.doc,.docx">
            <?php if (!empty($profile['cv_file_path'])): ?>
                <div class="text-small mt-1">
                    File CV hiện tại: <a href="<?= e(url($profile['cv_file_path'])) ?>" target="_blank">Xem / Tải xuống CV đã lưu</a>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary mt-2">Lưu hồ sơ CV</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
