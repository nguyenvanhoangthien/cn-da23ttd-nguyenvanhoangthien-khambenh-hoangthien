<?php
require_once 'check_bacsi.php';
require_once '../ketnoi.php';

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// Lấy id bacsi
$bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bacsi WHERE user_id = $user_id"));
if (!$bacsi) {
    // Tạo mới nếu chưa có
    mysqli_query($conn, "INSERT INTO bacsi (user_id) VALUES ($user_id)");
    $bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bacsi WHERE user_id = $user_id"));
}
$id_bacsi = $bacsi['id'];

// Thống kê
$tong_lichhen  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$id_bacsi"))['t'];
$cho_duyet     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$id_bacsi AND trangthai='cho_xac_nhan'"))['t'];
$hom_nay       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$id_bacsi AND ngay_kham=CURDATE() AND trangthai='da_xac_nhan'"))['t'];
$hoan_thanh    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_bacsi=$id_bacsi AND trangthai='hoan_thanh'"))['t'];

// Lịch hẹn chờ xác nhận
$pending_sql = "SELECT l.*, u.fullname AS ten_benhnhan, u.phone
                FROM lichhen l
                LEFT JOIN users u ON l.id_benhnhan = u.id
                WHERE l.id_bacsi=$id_bacsi AND l.trangthai='cho_xac_nhan'
                ORDER BY l.ngay_kham ASC, l.gio_kham ASC
                LIMIT 5";
$pending = mysqli_query($conn, $pending_sql);

// Lịch hôm nay
$today_sql = "SELECT l.*, u.fullname AS ten_benhnhan, u.phone
              FROM lichhen l
              LEFT JOIN users u ON l.id_benhnhan = u.id
              WHERE l.id_bacsi=$id_bacsi AND l.ngay_kham=CURDATE() AND l.trangthai='da_xac_nhan'
              ORDER BY l.gio_kham ASC";
$today = mysqli_query($conn, $today_sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Bác sĩ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<?php
$weekdays = ['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'];
$today_label = $weekdays[(int)date('N') - 1] . ', ' . date('d/m/Y');
?>

<main class="page-shell role-page doctor-dashboard-page">
    <section class="doctor-welcome-card">
        <div class="doctor-welcome-copy">
            <p class="page-eyebrow">TỔNG QUAN CÔNG VIỆC</p>
            <h2>Xin chào, <?= htmlspecialchars($fullname) ?>!</h2>
            <p>Hôm nay bạn có <strong><?= (int)$hom_nay ?></strong> bệnh nhân cần khám và <strong><?= (int)$cho_duyet ?></strong> lịch chờ xác nhận.</p>
        </div>
        <div class="doctor-welcome-date"><i class="fa fa-calendar"></i> <?= $today_label ?></div>
        <a class="doctor-welcome-action" href="khung-gio.php">
            <i class="fa fa-clock"></i> Quản lý khung giờ
        </a>
    </section>

    <?php if ($bacsi['xac_thuc'] === 'cho_duyet'): ?>
    <div class="alert alert-warning doctor-verification-alert">
        <i class="fa fa-clock"></i>
        <strong>Tài khoản đang chờ xác thực!</strong>
        Hồ sơ của bạn đang chờ Admin xác thực chứng chỉ hành nghề. Trong thời gian chờ, bạn chưa thể nhận lịch hẹn từ bệnh nhân.
        <a href="ho-so.php">Cập nhật hồ sơ ngay</a>
    </div>
    <?php elseif ($bacsi['xac_thuc'] === 'tu_choi'): ?>
    <div class="alert alert-danger doctor-verification-alert">
        <i class="fa fa-circle-xmark"></i>
        <strong>Hồ sơ bị từ chối!</strong>
        Vui lòng liên hệ Admin để biết thêm thông tin.
    </div>
    <?php endif; ?>

    <div class="stats-grid doctor-dashboard-stats">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <h3><?= (int)$tong_lichhen ?></h3>
            <p>Tổng lịch hẹn</p>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <h3><?= (int)$cho_duyet ?></h3>
            <p>Chờ xác nhận</p>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="fa fa-calendar-day"></i></div>
            <h3><?= (int)$hom_nay ?></h3>
            <p>Lịch hôm nay</p>
        </div>
        <div class="stat-card red">
            <div class="stat-icon"><i class="fa fa-stethoscope"></i></div>
            <h3><?= (int)$hoan_thanh ?></h3>
            <p>Đã hoàn thành</p>
        </div>
    </div>

    <section class="doctor-agenda-grid">
        <article class="doctor-agenda-card">
            <header class="doctor-agenda-header">
                <div class="doctor-agenda-heading">
                    <h3>Chờ xác nhận</h3>
                    <span class="doctor-agenda-count"><?= (int)$cho_duyet ?></span>
                </div>
                <a href="lich-hen.php?filter=cho_xac_nhan">Xem tất cả</a>
            </header>
            <div class="doctor-agenda-content">
                <?php if (mysqli_num_rows($pending) === 0): ?>
                <div class="doctor-agenda-empty">
                    <span class="doctor-agenda-empty-icon"><i class="fa fa-check"></i></span>
                    <h4>Không có lịch chờ xác nhận</h4>
                    <p>Các yêu cầu đặt lịch mới sẽ hiển thị tại đây.</p>
                </div>
                <?php else: ?>
                <div class="doctor-agenda-list">
                    <?php while ($lh = mysqli_fetch_assoc($pending)): ?>
                    <div class="doctor-agenda-row">
                        <div class="doctor-agenda-details">
                            <strong><?= htmlspecialchars($lh['ten_benhnhan']) ?></strong>
                            <div class="doctor-agenda-meta">
                                <span><i class="fa fa-calendar"></i> <?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></span>
                                <span><i class="fa fa-clock"></i> <?= date('H:i', strtotime($lh['gio_kham'])) ?></span>
                                <?php if ($lh['loai_kham'] === 'truc_tuyen'): ?>
                                <span class="doctor-visit-type"><i class="fa fa-video"></i> Video</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($lh['trieu_chung'])): ?>
                            <p><i class="fa fa-notes-medical"></i> <?= htmlspecialchars(mb_substr($lh['trieu_chung'], 0, 60, 'UTF-8')) ?><?= mb_strlen($lh['trieu_chung'], 'UTF-8') > 60 ? '…' : '' ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="doctor-agenda-actions">
                            <a class="doctor-icon-action is-confirm" href="lich-hen.php?xac_nhan=<?= (int)$lh['id'] ?>" aria-label="Xác nhận lịch hẹn" title="Xác nhận"
                               onclick="return confirm('Xác nhận lịch hẹn này?')"><i class="fa fa-check"></i></a>
                            <a class="doctor-icon-action is-cancel" href="lich-hen.php?huy=<?= (int)$lh['id'] ?>" aria-label="Từ chối lịch hẹn" title="Từ chối"
                               onclick="return confirm('Hủy lịch hẹn này?')"><i class="fa fa-xmark"></i></a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="doctor-agenda-card">
            <header class="doctor-agenda-header doctor-today-header">
                <div>
                    <h3>Lịch hôm nay</h3>
                    <span><?= date('d/m/Y') ?></span>
                </div>
                <a href="lich-hen.php?filter=hom_nay">Xem tất cả</a>
            </header>
            <div class="doctor-agenda-content">
                <?php if (mysqli_num_rows($today) === 0): ?>
                <div class="doctor-agenda-empty">
                    <span class="doctor-agenda-empty-icon is-muted"><i class="fa fa-moon"></i></span>
                    <h4>Không có lịch khám hôm nay</h4>
                    <p>Xem các lịch hẹn khác trong danh sách lịch hẹn.</p>
                </div>
                <?php else: ?>
                <div class="doctor-agenda-list">
                    <?php while ($lh = mysqli_fetch_assoc($today)): ?>
                    <div class="doctor-agenda-row">
                        <div class="doctor-agenda-details">
                            <strong><?= htmlspecialchars($lh['ten_benhnhan']) ?></strong>
                            <div class="doctor-agenda-meta">
                                <span><i class="fa fa-clock"></i> <?= date('H:i', strtotime($lh['gio_kham'])) ?></span>
                                <?php if ($lh['loai_kham'] === 'truc_tuyen'): ?>
                                <span class="doctor-visit-type"><i class="fa fa-video"></i> Video</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="doctor-agenda-actions">
                            <?php if ($lh['loai_kham'] === 'truc_tuyen' && !empty($lh['link_video'])): ?>
                            <a class="doctor-text-action" href="/CN/video-call.php?id=<?= (int)$lh['id'] ?>"><i class="fa fa-video"></i> Vào phòng</a>
                            <?php endif; ?>
                            <a class="doctor-text-action" href="ke-don-thuoc.php?lichhen=<?= (int)$lh['id'] ?>"><i class="fa fa-prescription"></i> Kê đơn</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="doctor-quick-section">
        <h2>Thao tác công việc</h2>
        <p>Truy cập nhanh các công cụ quản lý khám và chăm sóc bệnh nhân.</p>
        <div class="doctor-quick-grid">
            <a class="doctor-quick-card" href="lich-hen.php">
                <span class="doctor-quick-icon"><i class="fa fa-calendar-check"></i></span>
                <strong>Quản lý lịch hẹn</strong>
                <span>Theo dõi và xử lý các yêu cầu đặt lịch khám.</span>
                <span class="doctor-quick-link">Truy cập</span>
            </a>
            <a class="doctor-quick-card" href="khung-gio.php">
                <span class="doctor-quick-icon is-green"><i class="fa fa-clock"></i></span>
                <strong>Khung giờ làm việc</strong>
                <span>Cập nhật khung giờ rảnh để bệnh nhân đặt hẹn.</span>
                <span class="doctor-quick-link">Truy cập</span>
            </a>
            <a class="doctor-quick-card" href="ke-don-thuoc.php">
                <span class="doctor-quick-icon is-purple"><i class="fa fa-file-prescription"></i></span>
                <strong>Kê đơn thuốc</strong>
                <span>Quản lý đơn thuốc điện tử cho bệnh nhân.</span>
                <span class="doctor-quick-link">Truy cập</span>
            </a>
        </div>
    </section>
</main>

<footer class="doctor-dashboard-footer">
    <span>MedBook · Không gian làm việc của bác sĩ</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
