<?php
require_once 'check_bacsi.php';
require_once '../ketnoi.php';

$user_id = $_SESSION['user_id'];
$bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM bacsi WHERE user_id=$user_id"));
$id_bacsi = $bacsi['id'];

// Xác nhận lịch hẹn
if (isset($_GET['xac_nhan']) && is_numeric($_GET['xac_nhan'])) {
    $id = (int)$_GET['xac_nhan'];
    mysqli_query($conn, "UPDATE lichhen SET trangthai='da_xac_nhan'
        WHERE id=$id AND id_bacsi=$id_bacsi AND trangthai='cho_xac_nhan'
        AND (loai_kham <> 'truc_tuyen' OR thanh_toan='da_thanh_toan')");
    $msg = mysqli_affected_rows($conn) === 1 ? 'xac_nhan_ok' : 'video_chua_thanh_toan';
    header("Location: lich-hen.php?msg=$msg");
    exit();
}

// Hủy lịch
if (isset($_GET['huy']) && is_numeric($_GET['huy'])) {
    $id = (int)$_GET['huy'];
    $ly_do = mysqli_real_escape_string($conn, $_GET['ly_do'] ?? 'Bác sĩ hủy');
    mysqli_query($conn, "UPDATE lichhen SET trangthai='da_huy', ly_do_huy='$ly_do' WHERE id=$id AND id_bacsi=$id_bacsi");
    header("Location: lich-hen.php?msg=huy_ok");
    exit();
}

// Hoàn thành (sau khi khám xong)
if (isset($_GET['hoan_thanh']) && is_numeric($_GET['hoan_thanh'])) {
    $id = (int)$_GET['hoan_thanh'];
    mysqli_query($conn, "UPDATE lichhen SET trangthai='hoan_thanh' WHERE id=$id AND id_bacsi=$id_bacsi");
    mysqli_query($conn, "UPDATE bacsi SET so_luot_kham = so_luot_kham + 1 WHERE id=$id_bacsi");
    header("Location: ke-don-thuoc.php?lichhen=$id&msg=hoan_thanh");
    exit();
}

$filter = isset($_GET['filter']) && is_string($_GET['filter']) ? $_GET['filter'] : 'cho_xac_nhan';
$valid_filters = ['cho_xac_nhan', 'da_xac_nhan', 'hom_nay', 'hoan_thanh'];
if (!in_array($filter, $valid_filters, true)) $filter = 'cho_xac_nhan';

$search_term = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$search = mysqli_real_escape_string($conn, $search_term);
$date_filter = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : 'all';
if (!in_array($date_filter, ['all', 'today', 'week'], true)) $date_filter = 'all';
$type_filter = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : 'all';
if (!in_array($type_filter, ['all', 'tai_phong', 'truc_tuyen'], true)) $type_filter = 'all';

$where = "WHERE l.id_bacsi = $id_bacsi";
if ($filter === 'cho_xac_nhan') $where .= " AND l.trangthai='cho_xac_nhan'";
if ($filter === 'da_xac_nhan')  $where .= " AND l.trangthai='da_xac_nhan' AND l.ngay_kham >= CURDATE()";
if ($filter === 'hom_nay')      $where .= " AND l.ngay_kham=CURDATE() AND l.trangthai='da_xac_nhan'";
if ($filter === 'hoan_thanh')   $where .= " AND l.trangthai='hoan_thanh'";
if ($search !== '') $where .= " AND (u.fullname LIKE '%$search%' OR l.ma_lichhen LIKE '%$search%')";
if ($date_filter === 'today') $where .= " AND l.ngay_kham=CURDATE()";
if ($date_filter === 'week') $where .= " AND l.ngay_kham BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
if ($type_filter !== 'all') $where .= " AND l.loai_kham='$type_filter'";

$lichhen_list = mysqli_query($conn, "SELECT l.*, u.fullname AS ten_benhnhan, u.phone, u.ngaysinh, u.gender
    FROM lichhen l
    LEFT JOIN users u ON l.id_benhnhan = u.id
    $where
    ORDER BY l.ngay_kham ASC, l.gio_kham ASC");
$appointment_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN trangthai = 'cho_xac_nhan' THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN trangthai = 'da_xac_nhan' AND ngay_kham >= CURDATE() THEN 1 ELSE 0 END) AS confirmed,
    SUM(CASE WHEN trangthai = 'da_xac_nhan' AND ngay_kham = CURDATE() THEN 1 ELSE 0 END) AS today,
    SUM(CASE WHEN trangthai = 'hoan_thanh' THEN 1 ELSE 0 END) AS completed
    FROM lichhen WHERE id_bacsi = $id_bacsi"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý lịch hẹn - Bác sĩ</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell role-page doctor-appointments-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN LÝ KHÁM BỆNH</p>
            <h2 class="page-title">Quản lý lịch hẹn</h2>
            <p class="page-subtitle">Theo dõi yêu cầu đặt lịch, lịch khám và các buổi khám đã hoàn thành.</p>
        </div>
        <?php $weekdays = ['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật']; ?>
        <div class="page-date"><i class="fa fa-calendar"></i> <?= $weekdays[(int)date('N') - 1] ?>, <?= date('d/m/Y') ?></div>
    </div>

    <div class="stats-grid doctor-appointment-stats">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <h3><?= (int)$appointment_summary['total'] ?></h3>
            <p>Tổng lịch hẹn</p>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <h3><?= (int)$appointment_summary['pending'] ?></h3>
            <p>Chờ xác nhận</p>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="fa fa-calendar-day"></i></div>
            <h3><?= (int)$appointment_summary['today'] ?></h3>
            <p>Lịch hôm nay</p>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="fa fa-check"></i></div>
            <h3><?= (int)$appointment_summary['completed'] ?></h3>
            <p>Đã hoàn thành</p>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
    <?php $msg_map = ['xac_nhan_ok'=>['success','Đã xác nhận lịch hẹn!'],'video_chua_thanh_toan'=>['warning','Lịch tư vấn video chỉ được xác nhận sau khi thanh toán thành công.'],'huy_ok'=>['info','Đã hủy lịch hẹn.']]; ?>
    <?php $m = $msg_map[$_GET['msg']] ?? null; ?>
    <?php if ($m): ?>
    <div class="alert alert-<?= $m[0] ?>"><i class="fa fa-circle-check"></i> <?= $m[1] ?></div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="appointment-tabs role-tabs">
        <?php
        $tabs = [
            'cho_xac_nhan' => ['Chờ xác nhận','fa-clock',(int)$appointment_summary['pending']],
            'da_xac_nhan'  => ['Đã xác nhận','fa-circle-check',(int)$appointment_summary['confirmed']],
            'hom_nay'      => ['Hôm nay','fa-calendar-day',(int)$appointment_summary['today']],
            'hoan_thanh'   => ['Hoàn thành','fa-stethoscope',(int)$appointment_summary['completed']],
        ];
        foreach ($tabs as $key => [$label, $icon, $count]):
            $tab_query = ['filter' => $key];
            if ($search_term !== '') $tab_query['search'] = $search_term;
            if ($date_filter !== 'all') $tab_query['date'] = $date_filter;
            if ($type_filter !== 'all') $tab_query['type'] = $type_filter;
        ?>
        <a href="?<?= htmlspecialchars(http_build_query($tab_query), ENT_QUOTES, 'UTF-8') ?>"
           class="appointment-tab<?= $filter===$key ? ' active' : '' ?>">
            <i class="fa <?= $icon ?>"></i> <?= $label ?><span><?= $count ?></span>
        </a>
        <?php endforeach; ?>
        <span class="doctor-pending-hint"><?= (int)$appointment_summary['pending'] ?> lịch chờ xác nhận</span>
    </div>

    <form method="GET" class="doctor-appointment-filters">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
        <label class="doctor-appointment-search">
            <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
            <span class="visually-hidden">Tìm theo tên bệnh nhân hoặc mã lịch hẹn</span>
            <input type="search" name="search" value="<?= htmlspecialchars($search_term, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm tên bệnh nhân hoặc mã lịch hẹn">
            <button type="submit" aria-label="Tìm lịch hẹn"><i class="fa fa-magnifying-glass"></i></button>
        </label>
        <label class="doctor-appointment-select">
            <i class="fa fa-calendar" aria-hidden="true"></i>
            <span class="visually-hidden">Lọc theo ngày khám</span>
            <select name="date">
                <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>Tất cả ngày</option>
                <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Hôm nay</option>
                <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>7 ngày tới</option>
            </select>
        </label>
        <label class="doctor-appointment-select doctor-appointment-type">
            <span class="visually-hidden">Lọc theo hình thức khám</span>
            <select name="type">
                <option value="all" <?= $type_filter === 'all' ? 'selected' : '' ?>>Tất cả hình thức</option>
                <option value="tai_phong" <?= $type_filter === 'tai_phong' ? 'selected' : '' ?>>Tại phòng</option>
                <option value="truc_tuyen" <?= $type_filter === 'truc_tuyen' ? 'selected' : '' ?>>Trực tuyến</option>
            </select>
        </label>
        <a class="doctor-filter-reset" href="?filter=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">Đặt lại</a>
    </form>

    <?php
    $appointment_count = mysqli_num_rows($lichhen_list);
    $filter_titles = [
        'cho_xac_nhan' => 'Lịch hẹn chờ xác nhận',
        'da_xac_nhan' => 'Lịch hẹn đã xác nhận',
        'hom_nay' => 'Lịch hẹn hôm nay',
        'hoan_thanh' => 'Lịch hẹn đã hoàn thành',
    ];
    $empty_titles = [
        'cho_xac_nhan' => 'Chưa có lịch hẹn chờ xác nhận',
        'da_xac_nhan' => 'Chưa có lịch hẹn đã xác nhận',
        'hom_nay' => 'Hôm nay chưa có lịch hẹn',
        'hoan_thanh' => 'Chưa có lịch hẹn hoàn thành',
    ];
    $empty_link = $filter === 'cho_xac_nhan' ? 'da_xac_nhan' : 'cho_xac_nhan';
    $empty_link_label = $filter === 'cho_xac_nhan' ? 'Xem lịch đã xác nhận' : 'Xem lịch chờ xác nhận';
    ?>

    <section class="doctor-appointment-results">
        <div class="doctor-results-heading">
            <h3><?= $filter_titles[$filter] ?></h3>
            <span><?= $appointment_count ?> lịch hẹn</span>
        </div>

    <?php if ($appointment_count === 0): ?>
    <div class="doctor-appointment-empty">
        <span class="doctor-empty-icon"><i class="fa fa-calendar-days"></i></span>
        <h4><?= $empty_titles[$filter] ?></h4>
        <p><?= $search_term !== '' || $date_filter !== 'all' || $type_filter !== 'all'
            ? 'Thử thay đổi từ khóa hoặc bộ lọc để xem thêm lịch hẹn.'
            : 'Không có lịch hẹn nào trong danh sách này.' ?></p>
        <?php if ($search_term !== '' || $date_filter !== 'all' || $type_filter !== 'all'): ?>
        <a class="doctor-empty-link" href="?filter=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">Xóa bộ lọc</a>
        <?php else: ?>
        <a class="doctor-empty-link" href="?filter=<?= $empty_link ?>"><?= $empty_link_label ?></a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="d-flex flex-column gap-3 doctor-appointment-list">
    <?php while ($lh = mysqli_fetch_assoc($lichhen_list)):
        $badge_map = [
            'cho_xac_nhan' => ['warning','Chờ xác nhận','fa-clock'],
            'da_xac_nhan'  => ['success','Đã xác nhận','fa-circle-check'],
            'da_huy'       => ['danger','Đã hủy','fa-circle-xmark'],
            'hoan_thanh'   => ['primary','Hoàn thành','fa-stethoscope'],
        ];
        $b = $badge_map[$lh['trangthai']] ?? ['secondary',$lh['trangthai'],'fa-circle'];
        $tuoi = $lh['ngaysinh'] ? (date('Y') - date('Y', strtotime($lh['ngaysinh']))) . ' tuổi' : '';
    ?>
    <div class="card appointment-card doctor-appointment-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge badge-<?= $b[0] ?>"><i class="fa <?= $b[2] ?>"></i> <?= $b[1] ?></span>
                        <?php if ($lh['loai_kham']==='truc_tuyen'): ?>
                        <span class="badge badge-info"><i class="fa fa-video"></i> Video</span>
                        <?php else: ?>
                        <span class="badge badge-secondary"><i class="fa fa-hospital"></i> Tại phòng</span>
                        <?php endif; ?>
                        <span class="text-muted small">#<?= htmlspecialchars($lh['ma_lichhen']) ?></span>
                    </div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($lh['ten_benhnhan']) ?></h5>
                    <div class="text-muted small d-flex gap-3 flex-wrap">
                        <?php if ($tuoi): ?><span><i class="fa fa-cake-candles"></i> <?= $tuoi ?></span><?php endif; ?>
                        <?php if ($lh['gender']): ?><span><i class="fa fa-venus-mars"></i> <?= $lh['gender'] ?></span><?php endif; ?>
                        <?php if ($lh['phone']): ?><span><i class="fa fa-phone"></i> <?= htmlspecialchars($lh['phone']) ?></span><?php endif; ?>
                    </div>
                    <?php if (!empty($lh['trieu_chung'])): ?>
                    <div class="mt-2 p-2" style="background:#f8fbff; border-radius:8px; font-size:.87rem; color:#555; max-width:400px;">
                        <i class="fa fa-notes-medical text-primary"></i>
                        <strong>Triệu chứng:</strong> <?= htmlspecialchars($lh['trieu_chung']) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="text-align:right;">
                    <div class="fw-bold" style="font-size:1.1rem; color:#0d6efd;">
                        <i class="fa fa-calendar"></i> <?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?>
                    </div>
                    <div class="text-muted small">
                        <i class="fa fa-clock"></i> <?= date('H:i', strtotime($lh['gio_kham'])) ?>
                    </div>
                    <div class="mt-1 fw-bold text-danger">
                        <?= number_format($lh['phi_kham'], 0, ',', '.') ?>đ
                    </div>
                    <div>
                        <span class="badge badge-<?= $lh['thanh_toan']==='da_thanh_toan'?'success':'warning' ?>">
                            <?= $lh['thanh_toan']==='da_thanh_toan'?'Đã thanh toán':'Chưa thanh toán' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-3 d-flex gap-2 flex-wrap">
                <?php if ($lh['trangthai'] === 'cho_xac_nhan'): ?>
                    <?php if ($lh['loai_kham'] === 'truc_tuyen' && $lh['thanh_toan'] !== 'da_thanh_toan'): ?>
                    <span class="badge bg-warning text-dark align-self-center"><i class="fa fa-clock"></i> Chờ thanh toán để xác nhận</span>
                    <?php else: ?>
                    <a href="?xac_nhan=<?= $lh['id'] ?>" class="btn btn-success btn-sm"
                       onclick="return confirm('Xác nhận lịch hẹn này?')">
                        <i class="fa fa-check"></i> Xác nhận
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-danger btn-sm" onclick="showHuyModal(<?= $lh['id'] ?>)">
                        <i class="fa fa-times"></i> Từ chối
                    </button>
                <?php endif; ?>

                <?php if ($lh['trangthai'] === 'da_xac_nhan'): ?>
                    <?php if ($lh['loai_kham']==='truc_tuyen' && !empty($lh['link_video'])): ?>
                    <a href="/CN/video-call.php?id=<?= $lh['id'] ?>" class="btn btn-primary btn-sm">
                        <i class="fa fa-video"></i> Vào phòng video
                    </a>
                    <?php endif; ?>
                    <a href="?hoan_thanh=<?= $lh['id'] ?>" class="btn btn-success btn-sm"
                       onclick="return confirm('Đánh dấu lịch này là đã hoàn thành?')">
                        <i class="fa fa-stethoscope"></i> Hoàn thành &amp; Kê đơn
                    </a>
                    <button class="btn btn-danger btn-sm" onclick="showHuyModal(<?= $lh['id'] ?>)">
                        <i class="fa fa-ban"></i> Hủy
                    </button>
                <?php endif; ?>

                <?php if ($lh['trangthai'] === 'hoan_thanh'): ?>
                    <a href="ke-don-thuoc.php?lichhen=<?= $lh['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fa fa-pills"></i> Xem/Kê đơn thuốc
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    </div>
    <?php endif; ?>
    </section>

    <section class="doctor-schedule-promo">
        <span class="doctor-schedule-promo-icon"><i class="fa fa-clock"></i></span>
        <div>
            <h3>Chủ động sắp xếp lịch làm việc</h3>
            <p>Cập nhật khung giờ trống để bệnh nhân chọn lịch khám phù hợp.</p>
        </div>
        <a href="/CN/bacsi/khung-gio.php">Quản lý khung giờ</a>
    </section>
</main>

<footer class="doctor-appointments-footer">
    <span>MedBook · Không gian làm việc của bác sĩ</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div id="modal-huy" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:14px; padding:28px; width:100%; max-width:420px; margin:20px;">
        <h5 class="fw-bold mb-3"><i class="fa fa-ban text-danger"></i> Hủy / Từ chối lịch hẹn</h5>
        <div class="form-group mb-3">
            <label>Lý do:</label>
            <textarea class="form-control" id="ly-do-huy" rows="3" placeholder="Nhập lý do hủy/từ chối..."></textarea>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-danger flex-fill" onclick="doHuy()"><i class="fa fa-trash"></i> Xác nhận</button>
            <button class="btn btn-outline flex-fill" onclick="document.getElementById('modal-huy').style.display='none'">Đóng</button>
        </div>
    </div>
</div>
<script>
let huyId = 0;
function showHuyModal(id) { huyId = id; document.getElementById('modal-huy').style.display='flex'; }
function doHuy() {
    const ly = encodeURIComponent(document.getElementById('ly-do-huy').value || 'Bác sĩ hủy');
    window.location.href = '?huy=' + huyId + '&ly_do=' + ly;
}
</script>
</body>
</html>
