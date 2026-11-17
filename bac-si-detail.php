<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /CN/login.php");
    exit();
}
if (($_SESSION['role'] ?? '') !== 'benhnhan') {
    header("Location: /CN/index.php");
    exit();
}

require_once 'ketnoi.php';

$id_bacsi = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_bacsi <= 0) {
    header("Location: /CN/tim-bac-si.php");
    exit();
}

$doctor_result = mysqli_query($conn, "SELECT b.*, u.fullname, ck.ten AS ten_chuyenkhoa, ck.icon AS icon_ck
    FROM bacsi b
    INNER JOIN users u ON b.user_id = u.id
    LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
    WHERE b.id = $id_bacsi AND b.xac_thuc = 'da_xac_thuc' AND u.trangthai = 'hoatdong'
    LIMIT 1");
if (!$doctor_result) {
    error_log('Doctor detail query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Không thể tải thông tin bác sĩ lúc này.');
}

$doctor = mysqli_fetch_assoc($doctor_result);
if (!$doctor) {
    header("Location: /CN/tim-bac-si.php");
    exit();
}

$schedule_result = mysqli_query($conn, "SELECT thu_trong_tuan, gio_bat_dau, gio_ket_thuc, loai
    FROM khunggio
    WHERE id_bacsi = $id_bacsi AND trangthai = 1
    ORDER BY thu_trong_tuan, gio_bat_dau");
$review_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM danhgia WHERE id_bacsi = $id_bacsi");
$review_result = mysqli_query($conn, "SELECT so_sao, nhan_xet, created_at
    FROM danhgia
    WHERE id_bacsi = $id_bacsi
    ORDER BY created_at DESC
    LIMIT 5");
if (!$schedule_result || !$review_count_result || !$review_result) {
    error_log('Doctor detail data query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Không thể tải thông tin bác sĩ lúc này.');
}

$weekday_names = [
    '2' => 'Thứ 2',
    '3' => 'Thứ 3',
    '4' => 'Thứ 4',
    '5' => 'Thứ 5',
    '6' => 'Thứ 6',
    '7' => 'Thứ 7',
    'CN' => 'Chủ nhật',
];
$visit_type_names = [
    'tai_phong' => 'Khám tại phòng',
    'truc_tuyen' => 'Tư vấn trực tuyến',
];
$weekly_schedule = [];
while ($schedule = mysqli_fetch_assoc($schedule_result)) {
    $weekday = $schedule['thu_trong_tuan'];
    if (!isset($weekly_schedule[$weekday])) {
        $weekly_schedule[$weekday] = [];
    }
    $weekly_schedule[$weekday][] = $schedule;
}
$review_count = (int)(mysqli_fetch_assoc($review_count_result)['total'] ?? 0);
$reviews = [];
while ($review = mysqli_fetch_assoc($review_result)) {
    $reviews[] = $review;
}
$doctor_name = $doctor['fullname'] ?? 'Bác sĩ';
$doctor_initial = function_exists('mb_substr')
    ? mb_substr($doctor_name, 0, 1, 'UTF-8')
    : substr($doctor_name, 0, 1);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($doctor_name, ENT_QUOTES, 'UTF-8') ?> - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=20" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell doctor-detail-page">
    <a href="/CN/tim-bac-si.php" class="doctor-detail-back">
        Quay lại danh sách bác sĩ
    </a>

    <section class="doctor-detail-hero">
        <div class="doctor-detail-identity">
            <div class="doctor-detail-avatar" aria-hidden="true"><?= htmlspecialchars($doctor_initial, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="doctor-detail-heading">
                <p class="page-eyebrow">HỒ SƠ BÁC SĨ</p>
                <h2><?= htmlspecialchars($doctor_name, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="doctor-detail-degree"><?= htmlspecialchars($doctor['hoc_vi'] ?? 'Bác sĩ', ENT_QUOTES, 'UTF-8') ?></p>
                <span class="badge-verified"><i class="fa fa-circle-check"></i> Đã xác thực</span>
            </div>
        </div>

        <div class="doctor-detail-specialty">
            <span class="doctor-detail-specialty-icon">
                <i class="fa <?= htmlspecialchars($doctor['icon_ck'] ?? 'fa-stethoscope', ENT_QUOTES, 'UTF-8') ?>"></i>
            </span>
            <div>
                <span>Chuyên khoa</span>
                <strong><?= htmlspecialchars($doctor['ten_chuyenkhoa'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>

        <div class="doctor-detail-rating">
            <div class="doctor-detail-stars" aria-label="Đánh giá <?= number_format((float)$doctor['diem_danh_gia'], 1) ?> trên 5 sao">
                <?php for ($star = 1; $star <= 5; $star++): ?>
                    <i class="fa<?= $star <= round((float)$doctor['diem_danh_gia']) ? 's' : 'r' ?> fa-star"></i>
                <?php endfor; ?>
            </div>
            <strong><?= number_format((float)$doctor['diem_danh_gia'], 1) ?></strong>
            <span><?= number_format((int)$doctor['so_luot_kham']) ?> lượt khám</span>
        </div>

        <div class="doctor-detail-booking">
            <div>
                <span>Phí khám / lượt</span>
                <strong><?= number_format((float)$doctor['gia_kham'], 0, ',', '.') ?>đ</strong>
            </div>
            <a href="/CN/dat-lich.php?bacsi=<?= (int)$doctor['id'] ?>" class="btn btn-primary">
                <i class="fa fa-calendar-check" aria-hidden="true"></i> Đặt lịch khám
            </a>
        </div>
    </section>

    <div class="doctor-detail-content">
        <div class="doctor-detail-main">
            <section class="doctor-detail-card">
                <div class="doctor-detail-section-heading">
                    <span><i class="fa fa-user-doctor" aria-hidden="true"></i></span>
                    <div>
                        <h3>Giới thiệu</h3>
                        <p>Thông tin chuyên môn và kinh nghiệm</p>
                    </div>
                </div>
                <div class="doctor-detail-facts">
                    <div>
                        <i class="fa fa-hospital" aria-hidden="true"></i>
                        <span>Nơi công tác</span>
                        <strong><?= htmlspecialchars($doctor['noi_cong_tac'] ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div>
                        <i class="fa fa-briefcase" aria-hidden="true"></i>
                        <span>Kinh nghiệm</span>
                        <strong><?= (int)($doctor['kinh_nghiem'] ?? 0) ?> năm</strong>
                    </div>
                </div>
                <div class="doctor-detail-description">
                    <h4>Chuyên môn</h4>
                    <p><?= nl2br(htmlspecialchars(trim($doctor['mo_ta'] ?? '') ?: 'Bác sĩ chưa cập nhật phần giới thiệu chuyên môn.', ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
            </section>

            <section class="doctor-detail-card">
                <div class="doctor-detail-section-heading">
                    <span><i class="fa fa-calendar-week" aria-hidden="true"></i></span>
                    <div>
                        <h3>Lịch làm việc hàng tuần</h3>
                        <p>Khung giờ bác sĩ đã đăng ký</p>
                    </div>
                </div>
                <?php if (!$weekly_schedule): ?>
                    <p class="doctor-detail-empty">Bác sĩ chưa cập nhật lịch làm việc.</p>
                <?php else: ?>
                    <div class="doctor-detail-schedule">
                        <?php foreach ($weekly_schedule as $weekday => $shifts): ?>
                            <div class="doctor-detail-schedule-day">
                                <strong><?= htmlspecialchars($weekday_names[$weekday] ?? $weekday, ENT_QUOTES, 'UTF-8') ?></strong>
                                <div>
                                    <?php foreach ($shifts as $shift): ?>
                                        <span class="doctor-detail-shift">
                                            <b><?= htmlspecialchars(substr($shift['gio_bat_dau'], 0, 5), ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars(substr($shift['gio_ket_thuc'], 0, 5), ENT_QUOTES, 'UTF-8') ?></b>
                                            <small><?= htmlspecialchars($visit_type_names[$shift['loai']] ?? $shift['loai'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="doctor-detail-schedule-note">Khung giờ còn trống sẽ được kiểm tra khi bạn chọn ngày đặt lịch.</p>
                <?php endif; ?>
            </section>

            <section class="doctor-detail-card">
                <div class="doctor-detail-section-heading">
                    <span><i class="fa fa-star" aria-hidden="true"></i></span>
                    <div>
                        <h3>Đánh giá từ bệnh nhân</h3>
                        <p><?= number_format($review_count) ?> đánh giá</p>
                    </div>
                </div>
                <?php if (!$reviews): ?>
                    <p class="doctor-detail-empty">Bác sĩ chưa có đánh giá nào.</p>
                <?php else: ?>
                    <div class="doctor-detail-reviews">
                        <?php foreach ($reviews as $review): ?>
                            <article class="doctor-detail-review">
                                <div class="doctor-detail-review-heading">
                                    <strong><i class="fa fa-user-circle" aria-hidden="true"></i> Bệnh nhân</strong>
                                    <time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars(date('d/m/Y', strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                    </time>
                                </div>
                                <div class="doctor-detail-review-stars" aria-label="<?= (int)$review['so_sao'] ?> trên 5 sao">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <i class="fa<?= $star <= (int)$review['so_sao'] ? 's' : 'r' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <?php if (trim($review['nhan_xet'] ?? '') !== ''): ?>
                                    <p><?= nl2br(htmlspecialchars($review['nhan_xet'], ENT_QUOTES, 'UTF-8')) ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="doctor-detail-aside">
            <section class="doctor-detail-aside-card">
                <span class="doctor-detail-aside-icon"><i class="fa fa-heart-pulse" aria-hidden="true"></i></span>
                <h3>Đặt lịch với bác sĩ</h3>
                <p>Chọn ngày và khung giờ phù hợp. Hệ thống sẽ hiển thị những giờ còn trống.</p>
                <a href="/CN/dat-lich.php?bacsi=<?= (int)$doctor['id'] ?>" class="btn btn-primary">
                    Chọn lịch khám
                </a>
                <div class="doctor-detail-aside-fee">
                    <span>Phí khám</span>
                    <strong><?= number_format((float)$doctor['gia_kham'], 0, ',', '.') ?>đ <small>/ lượt</small></strong>
                </div>
            </section>
            <section class="doctor-detail-help">
                <i class="fa fa-phone" aria-hidden="true"></i>
                <div>
                    <strong>Cần hỗ trợ?</strong>
                    <a href="tel:02943855246">(0294) 3855246</a>
                </div>
            </section>
        </aside>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
