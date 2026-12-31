<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$districtId = isset($_GET['district_id']) ? (int)$_GET['district_id'] : 0;
$wards = get_wards_by_district(db(), $districtId);

echo json_encode([
    'district_id' => $districtId,
    'wards' => $wards,
], JSON_UNESCAPED_UNICODE);
