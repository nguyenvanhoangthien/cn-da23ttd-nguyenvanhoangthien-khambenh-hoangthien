<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /CN/login.php"); exit(); }
if ($_SESSION['role'] !== 'benhnhan') { header("Location: index.php"); exit(); }

require_once 'ketnoi.php';
$user_id = $_SESSION['user_id'];

// Hủy lịch
if (isset($_GET['huy']) && is_numeric($_GET['huy'])) {
    $id_huy = (int)$_GET['huy'];
    $ly_do = mysqli_real_escape_string($conn, $_GET['ly_do'] ?? 'Bệnh nhân hủy');
    mysqli_query($conn, "UPDATE lichhen SET trangthai='da_huy', ly_do_huy='$ly_do' WHERE id=$id_huy AND id_benhnhan=$user_id AND trangthai IN ('cho_xac_nhan','da_xac_nhan')");
    header("Location: lich-hen.php?huy_ok=1");
    exit();
}

$filter = $_GET['filter'] ?? 'all';
$where = "WHERE l.id_benhnhan = $user_id";
if ($filter === 'sapden')   $where .= " AND l.trangthai IN ('cho_xac_nhan','da_xac_nhan') AND l.ngay_kham >= CURDATE()";
if ($filter === 'hoantatnh') $where .= " AND l.trangthai = 'hoan_thanh'";
if ($filter === 'dahuy')    $where .= " AND l.trangthai = 'da_huy'";

$lichhen_sql = "SELECT l.*,
                    u.fullname AS ten_bacsi,
                    ck.ten AS ten_chuyenkhoa,
                    t.phuong_thuc AS phuong_thuc_thanhtoan,
                    t.trang_thai AS trangthai_thanhtoan
                FROM lichhen l
                LEFT JOIN bacsi b ON l.id_bacsi = b.id
                LEFT JOIN users u ON b.user_id = u.id
                LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
                LEFT JOIN thanhtoan t ON t.id_lichhen = l.id
                $where
                ORDER BY l.ngay_kham DESC, l.gio_kham DESC";
$lichhen_list = mysqli_query($conn, $lichhen_sql);
$appointment_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN trangthai IN ('cho_xac_nhan','da_xac_nhan') AND ngay_kham >= CURDATE() THEN 1 ELSE 0 END) AS upcoming,
    SUM(CASE WHEN trangthai = 'da_xac_nhan' THEN 1 ELSE 0 END) AS confirmed,
    SUM(CASE WHEN trangthai = 'hoan_thanh' THEN 1 ELSE 0 END) AS completed,
    SUM(CASE WHEN trangthai = 'da_huy' THEN 1 ELSE 0 END) AS cancelled
    FROM lichhen WHERE id_benhnhan = $user_id"));

$calendar_year = (int)date('Y');
$calendar_month = (int)date('n');
$calendar_today = (int)date('j');
$calendar_month_start = date('Y-m-01');
$calendar_days_in_month = (int)date('t');
$calendar_start_offset = (int)date('N', strtotime($calendar_month_start)) - 1;
$calendar_previous_month_days = (int)date('t', strtotime($calendar_month_start . ' -1 month'));
$calendar_cell_count = (int)(ceil(($calendar_start_offset + $calendar_days_in_month) / 7) * 7);
$calendar_month_names = [
    1 => 'Tháng 1', 2 => 'Tháng 2', 3 => 'Tháng 3', 4 => 'Tháng 4',
    5 => 'Tháng 5', 6 => 'Tháng 6', 7 => 'Tháng 7', 8 => 'Tháng 8',
    9 => 'Tháng 9', 10 => 'Tháng 10', 11 => 'Tháng 11', 12 => 'Tháng 12',
];
$calendar_month_title = $calendar_month_names[$calendar_month] . ', ' . $calendar_year;
$calendar_appointments = mysqli_query($conn, "SELECT DISTINCT DAY(ngay_kham) AS day
    FROM lichhen
    WHERE id_benhnhan = $user_id
      AND YEAR(ngay_kham) = $calendar_year
      AND MONTH(ngay_kham) = $calendar_month
      AND trangthai != 'da_huy'");
$calendar_appointment_days = [];
while ($calendar_appointment = mysqli_fetch_assoc($calendar_appointments)) {
    $calendar_appointment_days[(int)$calendar_appointment['day']] = true;
}
$calendar_appointment_labels = array_keys($calendar_appointment_days);
sort($calendar_appointment_labels);
$calendar_appointment_label = $calendar_appointment_labels
    ? implode(', ', $calendar_appointment_labels) . '/' . date('m')
    : 'Chưa có';
$appointment_list_count = mysqli_num_rows($lichhen_list);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Lịch hẹn của tôi - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell patient-appointments-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">CHĂM SÓC SỨC KHỎE CỦA BẠN</p>
            <h2 class="page-title">Lịch hẹn của tôi</h2>
            <p class="page-subtitle">Theo dõi lịch khám và kết nối với bác sĩ, tất cả ở một nơi.</p>
        </div>
        <a href="tim-bac-si.php" class="btn btn-primary">
            <i class="fa fa-calendar-plus"></i> Đặt lịch mới
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fa fa-circle-check"></i> Đặt lịch thành công! Vui lòng chờ bác sĩ xác nhận.
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['huy_ok'])): ?>
    <div class="alert alert-info">
        <i class="fa fa-circle-info"></i> Đã hủy lịch hẹn thành công.
    </div>
    <?php endif; ?>

    <div class="stats-grid stats-grid--three appointment-summary-grid">
        <div class="stat-card blue appointment-summary-card">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <div class="appointment-summary-copy">
                <p>Tổng lịch hẹn</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['total']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
        <div class="stat-card green appointment-summary-card">
            <div class="stat-icon"><i class="fa fa-circle-check"></i></div>
            <div class="appointment-summary-copy">
                <p>Đã xác nhận</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['confirmed']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
        <div class="stat-card appointment-summary-card appointment-summary-card--purple">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <div class="appointment-summary-copy">
                <p>Đã hoàn thành</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['completed']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
    </div>

    <div class="appointments-layout">
    <section class="appointments-main">
    <div class="appointment-tabs">
        <?php
        $tabs = [
            'all'      => ['Tất cả', 'fa-list', (int)$appointment_stats['total']],
            'sapden'   => ['Sắp tới', 'fa-clock', (int)$appointment_stats['upcoming']],
            'hoantatnh'=> ['Hoàn thành', 'fa-check-circle', (int)$appointment_stats['completed']],
            'dahuy'    => ['Đã hủy', 'fa-times-circle', (int)$appointment_stats['cancelled']],
        ];
        foreach ($tabs as $key => $tab):
        ?>
        <a href="?filter=<?= $key ?>"
           class="appointment-tab<?= $filter===$key ? ' active' : '' ?>">
            <?= $tab[0] ?><span><?= $tab[2] ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($appointment_list_count === 0): ?>
    <div class="empty-state" style="background:white; border-radius:12px; box-shadow:var(--shadow); padding:60px;">
        <i class="fa fa-calendar-xmark"></i>
        <p>Không có lịch hẹn nào.<br>
        <a href="tim-bac-si.php">Đặt lịch khám ngay!</a></p>
    </div>
    <?php else: ?>
    <div class="appointment-list">
    <?php while ($lh = mysqli_fetch_assoc($lichhen_list)):
        $badge_map = [
            'cho_xac_nhan' => ['warning', 'Chờ xác nhận', 'fa-clock'],
            'da_xac_nhan'  => ['success', 'Đã xác nhận', 'fa-circle-check'],
            'da_huy'       => ['danger',  'Đã hủy', 'fa-circle-xmark'],
            'hoan_thanh'   => ['primary', 'Hoàn thành', 'fa-stethoscope'],
        ];
        $b = $badge_map[$lh['trangthai']] ?? ['secondary', $lh['trangthai'], 'fa-circle'];
        $is_upcoming = in_array($lh['trangthai'], ['cho_xac_nhan','da_xac_nhan']) && strtotime($lh['ngay_kham']) >= strtotime('today');
    ?>
    <div class="card appointment-card">
        <div class="card-body">
            <div class="appointment-card-top">
                <div class="appointment-badges">
                        <span class="badge badge-<?= $b[0] ?>"><i class="fa <?= $b[2] ?>"></i> <?= $b[1] ?></span>
                        <span class="badge badge-<?= $lh['loai_kham']==='truc_tuyen'?'info':'secondary' ?>">
                            <i class="fa <?= $lh['loai_kham']==='truc_tuyen'?'fa-video':'fa-hospital' ?>"></i>
                            <?= $lh['loai_kham']==='truc_tuyen'?'Trực tuyến':'Tại phòng' ?>
                        </span>
                </div>
                <span class="appointment-code">#<?= htmlspecialchars($lh['ma_lichhen']) ?></span>
            </div>

            <div class="appointment-card-main">
                <time class="appointment-date" datetime="<?= date('Y-m-d', strtotime($lh['ngay_kham'])) ?>">
                    <strong><?= date('d', strtotime($lh['ngay_kham'])) ?></strong>
                    <small>THÁNG <?= date('m', strtotime($lh['ngay_kham'])) ?></small>
                </time>
                <div class="appointment-doctor">
                    <h4><?= htmlspecialchars($lh['ten_bacsi']) ?></h4>
                    <p>
                        <?= htmlspecialchars($lh['ten_chuyenkhoa'] ?? '') ?>
                        <span aria-hidden="true">·</span>
                        <?= $lh['loai_kham'] === 'truc_tuyen' ? 'Tư vấn qua video' : 'Khám tại bệnh viện' ?>
                    </p>
                </div>
                <div class="appointment-time">
                    <i class="fa fa-clock" aria-hidden="true"></i>
                    <div>
                        <strong><?= date('H:i', strtotime($lh['gio_kham'])) ?></strong>
                        <span><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></span>
                    </div>
                </div>
                <div class="appointment-price-status">
                    <strong><?= number_format($lh['phi_kham'], 0, ',', '.') ?>đ</strong>
                    <?php if ($lh['thanh_toan'] === 'da_thanh_toan'): ?>
                        <span class="payment-state payment-state--paid"><i class="fa fa-check"></i> Đã thanh toán</span>
                    <?php elseif ($lh['phuong_thuc_thanhtoan'] === 'tien_mat'): ?>
                        <span class="payment-state"><i class="fa fa-hospital"></i> Thanh toán khi khám</span>
                    <?php elseif ($lh['trangthai_thanhtoan'] === 'cho_xu_ly'): ?>
                        <span class="payment-state"><i class="fa fa-clock"></i> Chờ xác nhận thanh toán</span>
                    <?php else: ?>
                        <span class="payment-state"><i class="fa fa-clock"></i> Chưa thanh toán</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="appointment-card-footer">
                <div class="appointment-reasons">
                    <?php if (!empty($lh['trieu_chung'])): ?>
                    <span><span class="appointment-reason-label">Triệu chứng:</span> <?= htmlspecialchars($lh['trieu_chung']) ?></span>
                    <?php endif; ?>
                    <?php if ($lh['trangthai'] === 'da_huy' && !empty($lh['ly_do_huy'])): ?>
                    <span><span class="appointment-reason-label">Lý do hủy:</span> <?= htmlspecialchars($lh['ly_do_huy']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="appointment-actions">
                <?php if ($lh['loai_kham'] === 'truc_tuyen' && $lh['trangthai'] === 'da_xac_nhan' && !empty($lh['link_video'])): ?>
                    <a href="video-call.php?id=<?= $lh['id'] ?>" class="btn btn-primary btn-sm" target="_blank">
                        <i class="fa fa-video"></i> Vào phòng video
                    </a>
                <?php endif; ?>

                <?php if ($lh['thanh_toan'] !== 'da_thanh_toan' && $lh['trangthai'] !== 'da_huy'): ?>
                    <a href="payment.php?id=<?= $lh['id'] ?>" class="btn btn-success btn-sm">
                        <i class="fa fa-credit-card"></i> Thanh toán
                    </a>
                <?php endif; ?>

                <?php if ($lh['trangthai'] === 'hoan_thanh'): ?>
                    <a href="ho-so-benh-an.php?lichhen=<?= $lh['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa fa-file-medical"></i> Xem hồ sơ
                    </a>
                    <?php
                    $da_dg = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM danhgia WHERE id_lichhen={$lh['id']}"));
                    if (!$da_dg):
                    ?>
                    <a href="danh-gia.php?lichhen=<?= $lh['id'] ?>" class="btn btn-warning btn-sm">
                        <i class="fa fa-star"></i> Đánh giá
                    </a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($is_upcoming): ?>
                    <button class="btn btn-danger btn-sm" onclick="xacNhanHuy(<?= $lh['id'] ?>)">
                        <i class="fa fa-ban"></i> Hủy lịch
                    </button>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    </div>
    <p class="appointment-list-summary">
        Hiển thị <?= $appointment_list_count ?> trong tổng số <?= (int)$appointment_stats['total'] ?> lịch hẹn
    </p>
    <?php endif; ?>
    </section>

    <aside class="appointments-aside">
        <section class="appointment-calendar">
            <h3>Lịch khám của bạn</h3>
            <div class="appointment-calendar-month">
                <strong><?= htmlspecialchars($calendar_month_title) ?></strong>
            </div>
            <div class="appointment-calendar-weekdays">
                <?php foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $weekday): ?>
                    <span><?= $weekday ?></span>
                <?php endforeach; ?>
            </div>
            <div class="appointment-calendar-grid">
                <?php for ($cell = 0; $cell < $calendar_cell_count; $cell++):
                    $calendar_day = $cell - $calendar_start_offset + 1;
                    $is_other_month = $calendar_day < 1 || $calendar_day > $calendar_days_in_month;
                    if ($calendar_day < 1) {
                        $display_day = $calendar_previous_month_days + $calendar_day;
                    } elseif ($calendar_day > $calendar_days_in_month) {
                        $display_day = $calendar_day - $calendar_days_in_month;
                    } else {
                        $display_day = $calendar_day;
                    }
                    $calendar_date = date('Y-m-d', strtotime($calendar_month_start . ' ' . ($calendar_day - 1) . ' days'));
                    $is_today = !$is_other_month && $calendar_day === $calendar_today;
                    $has_appointment = !$is_other_month && isset($calendar_appointment_days[$calendar_day]);
                ?>
                <span class="appointment-calendar-day<?= $is_other_month ? ' is-other-month' : '' ?><?= $is_today ? ' is-today' : '' ?><?= $has_appointment ? ' has-appointment' : '' ?>"
                      aria-label="<?= date('d/m/Y', strtotime($calendar_date)) ?>">
                    <?= $display_day ?>
                </span>
                <?php endfor; ?>
            </div>
            <div class="appointment-calendar-legend">
                <span><i></i> Ngày có lịch hẹn</span>
                <strong><?= htmlspecialchars($calendar_appointment_label) ?></strong>
            </div>
        </section>

        <section class="appointment-prep-card">
            <span class="appointment-prep-icon"><i class="fa fa-video"></i></span>
            <h3>An tâm trước mỗi buổi khám</h3>
            <ul>
                <li><i class="fa fa-check"></i> Chuẩn bị hồ sơ và đơn thuốc cũ</li>
                <li><i class="fa fa-check"></i> Ghi lại triệu chứng cần trao đổi</li>
                <li><i class="fa fa-check"></i> Kiểm tra camera, mic khi khám online</li>
            </ul>
        </section>

        <section class="appointment-contact-card">
            <span><i class="fa fa-phone"></i></span>
            <div>
                <p>Bạn cần hỗ trợ?</p>
                <a href="tel:02943855246">(0294) 3855246</a>
            </div>
        </section>
    </aside>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

<!-- Modal hủy lịch -->
<div id="modal-huy" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:14px; padding:28px; width:100%; max-width:420px; margin:20px;">
        <h5 class="fw-bold mb-3"><i class="fa fa-ban text-danger"></i> Hủy lịch hẹn</h5>
        <p class="text-muted">Bạn có chắc muốn hủy lịch hẹn này không?</p>
        <div class="form-group mb-3">
            <label>Lý do hủy:</label>
            <textarea class="form-control" id="ly-do-huy" rows="3" placeholder="Nhập lý do hủy..."></textarea>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-danger flex-fill" onclick="doHuy()">
                <i class="fa fa-trash"></i> Xác nhận hủy
            </button>
            <button class="btn btn-outline flex-fill" onclick="document.getElementById('modal-huy').style.display='none'">
                Đóng
            </button>
        </div>
    </div>
</div>

<script>
let huyId = 0;
function xacNhanHuy(id) {
    huyId = id;
    document.getElementById('modal-huy').style.display = 'flex';
}
function doHuy() {
    const ly_do = encodeURIComponent(document.getElementById('ly-do-huy').value || 'Bệnh nhân hủy');
    window.location.href = 'lich-hen.php?huy=' + huyId + '&ly_do=' + ly_do;
}
</script>
</body>
</html>
