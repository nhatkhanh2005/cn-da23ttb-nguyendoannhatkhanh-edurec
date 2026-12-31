<?php
declare(strict_types=1);

/**
 * Tạo đường dẫn tuyệt đối theo BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Escape HTML chống XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Flash message helper (lưu trong session 1 lần đọc).
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * CSRF Protection helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        set_flash('danger', 'Phiên biểu mẫu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            $refHost = parse_url($referer, PHP_URL_HOST);
            $curHost = $_SERVER['HTTP_HOST'] ?? '';
            $curHostOnly = explode(':', $curHost)[0];
            if ($refHost === null || strcasecmp((string)$refHost, $curHostOnly) === 0) {
                header('Location: ' . $referer);
                exit;
            }
        }
        redirect('index.php');
    }
}

/**
 * Định dạng mức lương part-time.
 */
function format_salary(int $min, int $max, string $unit): string
{
    $unitLabel = match ($unit) {
        'hour' => '/giờ',
        'shift' => '/ca',
        'month' => '/tháng',
        default => '',
    };

    if ($min <= 0 && $max <= 0) {
        return 'Thỏa thuận';
    }
    if ($min > 0 && ($max <= 0 || $max === $min)) {
        return number_format($min, 0, ',', '.') . 'đ' . $unitLabel;
    }
    if ($min <= 0 && $max > 0) {
        return 'Đến ' . number_format($max, 0, ',', '.') . 'đ' . $unitLabel;
    }
    return number_format($min, 0, ',', '.') . ' - ' . number_format($max, 0, ',', '.') . 'đ' . $unitLabel;
}

/**
 * Quy đổi nhãn trạng thái tiếng Việt & badge CSS.
 */
function job_status_badge(string $status): array
{
    return match ($status) {
        'approved' => ['label' => 'Đang hiển thị', 'class' => 'badge-success'],
        'pending' => ['label' => 'Chờ kiểm duyệt', 'class' => 'badge-warning'],
        'rejected' => ['label' => 'Bị từ chối', 'class' => 'badge-danger'],
        'closed' => ['label' => 'Đã đóng tuyển', 'class' => 'badge-neutral'],
        default => ['label' => $status, 'class' => 'badge-neutral'],
    };
}

function application_status_badge(string $status): array
{
    return match ($status) {
        'pending' => ['label' => 'Chờ nhà tuyển dụng xem', 'class' => 'badge-warning'],
        'viewed' => ['label' => 'Đã xem hồ sơ', 'class' => 'badge-info'],
        'interview' => ['label' => 'Mời phỏng vấn', 'class' => 'badge-primary'],
        'accepted' => ['label' => 'Đã trúng tuyển', 'class' => 'badge-success'],
        'rejected' => ['label' => 'Chưa phù hợp', 'class' => 'badge-danger'],
        default => ['label' => $status, 'class' => 'badge-neutral'],
    };
}

function verification_badge(string $status): array
{
    return match ($status) {
        'verified' => ['label' => 'Đã xác thực uy tín', 'class' => 'badge-success'],
        'pending' => ['label' => 'Chờ Admin xác thực', 'class' => 'badge-warning'],
        'rejected' => ['label' => 'Xác thực bị từ chối', 'class' => 'badge-danger'],
        default => ['label' => 'Chưa xác thực', 'class' => 'badge-neutral'],
    };
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Quản trị viên',
        'employer' => 'Nhà tuyển dụng',
        'candidate' => 'Ứng viên (Sinh viên)',
        default => $role,
    };
}

/**
 * Danh sách ngày trong tuần chuẩn.
 */
function weekdays_list(): array
{
    return [
        'T2' => 'Thứ 2',
        'T3' => 'Thứ 3',
        'T4' => 'Thứ 4',
        'T5' => 'Thứ 5',
        'T6' => 'Thứ 6',
        'T7' => 'Thứ 7',
        'CN' => 'Chủ nhật',
    ];
}

/**
 * Danh sách lý do báo cáo tin tuyển dụng vi phạm (dùng chung cho hiển thị & kiểm tra server).
 */
function report_reasons_list(): array
{
    return [
        'Yêu cầu đóng phí / đặt cọc trước khi nhận việc' => 'Yêu cầu đóng phí / đặt cọc trước',
        'Thông tin lương/công việc sai sự thật (đa cấp)' => 'Thông tin sai sự thật / đa cấp',
        'Giữ giấy tờ tùy thân bản gốc' => 'Yêu cầu giữ CMND/CCCD gốc',
        'Địa chỉ không có thật hoặc lừa đảo khác' => 'Địa chỉ không có thật / lừa đảo khác',
    ];
}

/**
 * Chuẩn hóa chuỗi tiếng Việt không dấu, bỏ ký tự chen ngang & gom khoảng trắng
 * để phát hiện từ khóa lừa đảo bị né bộ lọc (vd: "đ.ặ.t c.ọ.c", "dat  coc").
 */
function normalize_for_fraud_scan(string $text): string
{
    $s = mb_strtolower($text, 'UTF-8');
    $map = [
        'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'đ' => 'd',
        'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
    ];
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9\s]+/u', '', $s) ?? $s;
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    return trim($s);
}

/**
 * Quét từ khóa nghi ngờ lừa đảo (hỗ trợ cả tiếng Việt không dấu & ký tự chen ngang).
 */
function scan_fraud_keywords(string $content, PDO $pdo): array
{
    $stmt = $pdo->query('SELECT keyword, severity FROM fraud_keywords ORDER BY severity DESC, id ASC');
    $rows = $stmt->fetchAll();

    $lowerRaw = mb_strtolower($content, 'UTF-8');
    $lowerNorm = normalize_for_fraud_scan($content);
    $matched = [];
    $maxSeverity = 'none';

    foreach ($rows as $row) {
        $kw = trim((string)($row['keyword'] ?? ''));
        if ($kw === '') {
            continue;
        }
        $kwLower = mb_strtolower($kw, 'UTF-8');
        $kwNorm = normalize_for_fraud_scan($kw);
        $hit = (mb_strpos($lowerRaw, $kwLower, 0, 'UTF-8') !== false)
            || ($kwNorm !== '' && preg_match('/(?:^|\s)' . preg_quote($kwNorm, '/') . '(?:\s|$)/u', $lowerNorm) === 1);

        if ($hit) {
            $matched[] = $kw;
            $sev = (string)($row['severity'] ?? 'medium');
            if ($sev === 'high') {
                $maxSeverity = 'high';
            } elseif ($maxSeverity === 'none') {
                $maxSeverity = 'medium';
            }
        }
    }

    $matched = array_values(array_unique($matched));
    return [
        'flagged' => count($matched) > 0 ? 1 : 0,
        'severity' => $maxSeverity,
        'matched_list' => $matched,
        'matched_text' => count($matched) > 0 ? implode(', ', $matched) : null,
    ];
}

/**
 * Quét lại toàn bộ tin tuyển dụng đang chờ duyệt / đang hiển thị khi cập nhật từ điển lừa đảo.
 */
function rescan_all_jobs_for_fraud(PDO $pdo): int
{
    $jobs = $pdo->query("SELECT id, title, description, requirements, benefits, shift_note FROM jobs WHERE status IN ('pending', 'approved')")->fetchAll();
    $upd = $pdo->prepare('UPDATE jobs SET fraud_flag = ?, fraud_keywords_matched = ? WHERE id = ?');
    $flaggedCount = 0;

    foreach ($jobs as $j) {
        $text = implode(' ', [
            (string)$j['title'],
            (string)$j['description'],
            (string)$j['requirements'],
            (string)$j['benefits'],
            (string)$j['shift_note'],
        ]);
        $scan = scan_fraud_keywords($text, $pdo);
        $upd->execute([$scan['flagged'], $scan['matched_text'], (int)$j['id']]);
        if ($scan['flagged'] === 1) {
            $flaggedCount++;
        }
    }
    return $flaggedCount;
}

/**
 * Upload file CV an toàn (chỉ cho phép PDF, DOC, DOCX, tối đa 5MB).
 */
function handle_cv_upload(array $file, int $userId): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải tệp CV thất bại (mã lỗi ' . $file['error'] . ').'];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Dung lượng tệp CV không được vượt quá 5MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['pdf', 'doc', 'docx'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Chỉ chấp nhận tệp CV định dạng PDF, DOC hoặc DOCX.'];
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream',
            ];
            if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
                return ['ok' => false, 'error' => 'Nội dung tệp không hợp lệ. Vui lòng tải lên tệp PDF, DOC hoặc DOCX thật.'];
            }
        }
    }

    if (!is_dir(UPLOAD_CV_DIR)) {
        mkdir(UPLOAD_CV_DIR, 0755, true);
    }

    $filename = sprintf('cv_u%d_%s.%s', $userId, bin2hex(random_bytes(8)), $ext);
    $destPath = UPLOAD_CV_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Không thể lưu tệp CV lên máy chủ.'];
    }

    return ['ok' => true, 'path' => 'uploads/cvs/' . $filename];
}

/**
 * Lấy toàn bộ danh mục dùng chung (Khu vực Tỉnh Vĩnh Long mới, Ngành nghề, Ca làm).
 */
function get_districts(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, type FROM districts ORDER BY id ASC')->fetchAll();
}

function get_wards_by_district(PDO $pdo, int $districtId): array
{
    if ($districtId <= 0) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT id, name FROM wards WHERE district_id = ? ORDER BY id ASC');
    $stmt->execute([$districtId]);
    return $stmt->fetchAll();
}

function get_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, icon, description FROM categories ORDER BY id ASC')->fetchAll();
}

function get_shifts(PDO $pdo): array
{
    return $pdo->query('SELECT id, code, name, time_range FROM shifts ORDER BY id ASC')->fetchAll();
}

/**
 * Kiểm tra và chuẩn hóa tọa độ bản đồ (latitude, longitude).
 * Trả về [float|null, float|null].
 */
function parse_coordinates(?string $latRaw, ?string $lngRaw): array
{
    $latStr = trim((string)$latRaw);
    $lngStr = trim((string)$lngRaw);
    if ($latStr === '' || $lngStr === '') {
        return [null, null];
    }
    if (!is_numeric($latStr) || !is_numeric($lngStr)) {
        return [null, null];
    }
    $lat = (float)$latStr;
    $lng = (float)$lngStr;
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return [null, null];
    }
    return [round($lat, 7), round($lng, 7)];
}

/** Thanh 24 giờ (bắt đầu từ 06:00), tô đậm các ca có trong danh sách. */
function daybar(array $names): string
{
    $text = implode('|', $names);
    $html = '';
    foreach (['sáng' => 6, 'chiều' => 6, 'tối' => 4, 'khuya' => 8] as $key => $hours) {
        $on = str_contains($text, 'Ca ' . $key) ? ' class="on"' : '';
        $html .= '<i style="flex:' . $hours . '"' . $on . '></i>';
    }
    return '<span class="daybar" aria-hidden="true">' . $html . '</span>';
}
