<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['employer']);
$pdo = db();

$districts = get_districts($pdo);
$stmt = $pdo->prepare('SELECT * FROM employer_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([(int)$user['id']]);
$employer = $stmt->fetch();
if (!$employer) {
    $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name) VALUES (?, ?)')->execute([(int)$user['id'], $user['full_name']]);
    $stmt->execute([(int)$user['id']]);
    $employer = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $companyName = trim((string)($_POST['company_name'] ?? ''));
    $businessType = trim((string)($_POST['business_type'] ?? ''));
    $taxCode = trim((string)($_POST['tax_or_license_code'] ?? ''));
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
    [$latitude, $longitude] = parse_coordinates($_POST['latitude'] ?? null, $_POST['longitude'] ?? null);
    $website = trim((string)($_POST['website'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $requestVerify = isset($_POST['request_verify']);

    if ($fullName === '' || $companyName === '') {
        set_flash('danger', 'Vui lòng nhập đầy đủ tên người liên hệ và tên cơ sở kinh doanh.');
        redirect('employer/profile.php');
    }

    $verifStatus = $employer['verification_status'];
    if ($requestVerify) {
        if ($taxCode === '' || $address === '') {
            set_flash('danger', 'Để gửi yêu cầu xác thực, vui lòng nhập Mã số thuế / Số GPKD và Địa chỉ cơ sở tại Vĩnh Long.');
            redirect('employer/profile.php');
        }
        if ($verifStatus !== 'verified') {
            $verifStatus = 'pending';
        }
    }

    $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')
        ->execute([$fullName, $phone, (int)$user['id']]);

    $upd = $pdo->prepare('
        UPDATE employer_profiles
        SET company_name = ?, business_type = ?, tax_or_license_code = ?,
            district_id = ?, ward_id = ?, address = ?, latitude = ?, longitude = ?, website = ?, description = ?,
            verification_status = ?
        WHERE user_id = ?
    ');
    $upd->execute([
        $companyName, $businessType, $taxCode,
        $districtId > 0 ? $districtId : null,
        $wardId > 0 ? $wardId : null,
        $address, $latitude, $longitude, $website, $description,
        $verifStatus,
        (int)$user['id']
    ]);

    set_flash('success', $requestVerify ? 'Đã lưu hồ sơ và gửi yêu cầu xác thực đến Quản trị viên!' : 'Đã cập nhật thông tin cơ sở kinh doanh.');
    redirect('employer/profile.php');
}

$selectedDistrict = (int)($employer['district_id'] ?? 0);
$wards = $selectedDistrict > 0 ? get_wards_by_district($pdo, $selectedDistrict) : [];
$verifBadge = verification_badge($employer['verification_status']);

$useMap = true;
$pageTitle = 'Hồ sơ cơ sở & Xác thực Nhà tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Hồ sơ Cơ sở kinh doanh &amp; Xác thực Uy tín</h1>
        <p>Cập nhật thông tin minh bạch để được Quản trị viên cấp huy hiệu "Đã xác thực uy tín".</p>
    </div>
</div>

<div class="container" style="max-width: 880px;">
    <div class="card mb-3" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <strong>Trạng thái xác thực hiện tại:</strong>
            <span class="badge <?= e($verifBadge['class']) ?>"><?= e($verifBadge['label']) ?></span>
            <?php if (!empty($employer['verification_note'])): ?>
                <div class="text-small text-muted mt-1">Ghi chú từ Admin: <?= e($employer['verification_note']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" class="card">
        <?= csrf_field() ?>

        <div class="form-row">
            <div class="form-group">
                <label for="company_name">Tên cơ sở kinh doanh / Doanh nghiệp *</label>
                <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e($employer['company_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="business_type">Lĩnh vực hoạt động</label>
                <input type="text" id="business_type" name="business_type" class="form-control" value="<?= e($employer['business_type']) ?>" placeholder="VD: Quán cà phê, Cửa hàng tiện lợi...">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Người đại diện liên hệ *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Số điện thoại tuyển dụng</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="tax_or_license_code">Mã số thuế / Số GPKD / Số CCCD hộ kinh doanh</label>
                <input type="text" id="tax_or_license_code" name="tax_or_license_code" class="form-control" value="<?= e($employer['tax_or_license_code']) ?>" placeholder="Nhập để Admin đối chiếu xác thực">
            </div>
            <div class="form-group">
                <label for="website">Website / Fanpage Facebook</label>
                <input type="text" id="website" name="website" class="form-control" value="<?= e($employer['website']) ?>" placeholder="https://...">
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label for="emp_district">Khu vực (Tỉnh Vĩnh Long mới)</label>
                <select id="emp_district" name="district_id" class="form-control" data-ward-target="emp_ward">
                    <option value="">-- Chọn khu vực --</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $selectedDistrict === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="emp_ward">Phường / Xã</label>
                <select id="emp_ward" name="ward_id" class="form-control" data-default-label="-- Chọn Phường/Xã --">
                    <option value="">-- Chọn Phường/Xã --</option>
                    <?php foreach ($wards as $w): ?>
                        <option value="<?= (int)$w['id'] ?>" <?= (int)($employer['ward_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>>
                            <?= e($w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="address">Địa chỉ chi tiết *</label>
                <input type="text" id="address" name="address" class="form-control" value="<?= e($employer['address']) ?>" placeholder="Số nhà, tên đường...">
            </div>
        </div>

        <div class="form-group">
            <label>Vị trí cơ sở trên bản đồ (giúp sinh viên tìm đường dễ dàng)</label>
            <div class="map-toolbar">
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" id="empGeocodeBtn" class="btn btn-outline btn-sm">Tìm theo địa chỉ</button>
                    <button type="button" id="empGpsBtn" class="btn btn-outline btn-sm">Lấy vị trí hiện tại (GPS)</button>
                    <button type="button" id="empClearPinBtn" class="btn btn-outline btn-sm">Xóa ghim</button>
                </div>
                <span class="coord-pill" id="empCoordBadge">
                    <?= (!empty($employer['latitude']) && !empty($employer['longitude'])) ? e($employer['latitude'] . ', ' . $employer['longitude']) : 'Chưa chọn ghim' ?>
                </span>
            </div>
            <div id="empProfileMap" class="map-box map-box-sm"></div>
            <div class="text-small text-muted mt-1" id="empMapStatus">Bấm trực tiếp lên bản đồ hoặc kéo thả ghim để đánh dấu chính xác vị trí cơ sở của bạn.</div>
            <input type="hidden" id="empLat" name="latitude" value="<?= e((string)($employer['latitude'] ?? '')) ?>">
            <input type="hidden" id="empLng" name="longitude" value="<?= e((string)($employer['longitude'] ?? '')) ?>">
        </div>

        <div class="form-group">
            <label for="description">Giới thiệu về cơ sở &amp; môi trường làm việc</label>
            <textarea id="description" name="description" class="form-control"><?= e($employer['description']) ?></textarea>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Lưu thông tin</button>
            <?php if ($employer['verification_status'] !== 'verified'): ?>
                <button type="submit" name="request_verify" value="1" class="btn btn-accent">Lưu &amp; Gửi yêu cầu Admin xác thực</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.VLMap) {
        window.VLMap.initPicker({
            mapId: 'empProfileMap',
            latInputId: 'empLat',
            lngInputId: 'empLng',
            coordBadgeId: 'empCoordBadge',
            addressInputId: 'address',
            districtSelectId: 'emp_district',
            wardSelectId: 'emp_ward',
            geocodeBtnId: 'empGeocodeBtn',
            gpsBtnId: 'empGpsBtn',
            clearBtnId: 'empClearPinBtn',
            statusId: 'empMapStatus',
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
