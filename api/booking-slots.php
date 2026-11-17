<?php
session_start();
require_once __DIR__ . '/../includes/booking-availability.php';
header('Content-Type: application/json; charset=utf-8');

function respondWithJson(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'benhnhan') {
    respondWithJson(403, ['error' => 'Vui lòng đăng nhập bằng tài khoản bệnh nhân.']);
}

$doctorId = filter_input(INPUT_GET, 'bacsi', FILTER_VALIDATE_INT);
$date = trim($_GET['ngay'] ?? '');
$visitType = $_GET['loai'] ?? '';

if (
    !$doctorId
    || !medbookIsValidBookingDate($date)
    || !in_array($visitType, ['tai_phong', 'truc_tuyen'], true)
) {
    respondWithJson(400, ['error' => 'Thông tin ngày khám hoặc hình thức khám không hợp lệ.']);
}

require_once __DIR__ . '/../ketnoi.php';

$doctorStatement = mysqli_prepare(
    $conn,
    "SELECT b.id
     FROM bacsi b
     JOIN users u ON u.id = b.user_id
     WHERE b.id = ? AND b.xac_thuc = 'da_xac_thuc' AND u.trangthai = 'hoatdong'"
);
if (!$doctorStatement) {
    error_log('Không thể kiểm tra bác sĩ: ' . mysqli_error($conn));
    respondWithJson(500, ['error' => 'Không thể tải lịch khám. Vui lòng thử lại.']);
}

mysqli_stmt_bind_param($doctorStatement, 'i', $doctorId);
if (!mysqli_stmt_execute($doctorStatement)) {
    error_log('Không thể kiểm tra bác sĩ: ' . mysqli_stmt_error($doctorStatement));
    mysqli_stmt_close($doctorStatement);
    respondWithJson(500, ['error' => 'Không thể tải lịch khám. Vui lòng thử lại.']);
}

mysqli_stmt_store_result($doctorStatement);
$doctorExists = mysqli_stmt_num_rows($doctorStatement) > 0;
mysqli_stmt_close($doctorStatement);
if (!$doctorExists) {
    respondWithJson(404, ['error' => 'Không tìm thấy bác sĩ đang hoạt động.']);
}

try {
    $shifts = medbookLoadAvailableBookingSlots($conn, $doctorId, $date, $visitType);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    respondWithJson(500, ['error' => 'Không thể tải khung giờ. Vui lòng thử lại.']);
}

respondWithJson(200, ['shifts' => $shifts]);
