<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /CN/login.php");
    exit();
}

// Redirect bác sĩ/admin về trang riêng
if ($_SESSION['role'] === 'admin') { header("Location: admin/index.php"); exit(); }
if ($_SESSION['role'] === 'bacsi')  { header("Location: bacsi/index.php");  exit(); }

require_once 'ketnoi.php';

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// Thống kê bệnh nhân
$tong_lichhen   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$user_id"))['t'];
$cho_xac_nhan   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$user_id AND trangthai='cho_xac_nhan'"))['t'];
$sap_den        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$user_id AND trangthai='da_xac_nhan' AND ngay_kham >= CURDATE()"))['t'];
$da_kham        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM lichhen WHERE id_benhnhan=$user_id AND trangthai='hoan_thanh'"))['t'];

// Lịch hẹn sắp tới
$upcoming_sql = "SELECT l.*, 
                    u.fullname AS ten_bacsi, u.phone AS phone_bacsi,
                    b.hoc_vi, b.noi_cong_tac,
                    ck.ten AS ten_chuyenkhoa
                 FROM lichhen l
                 LEFT JOIN bacsi b ON l.id_bacsi = b.id
                 LEFT JOIN users u ON b.user_id = u.id
                 LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
                 WHERE l.id_benhnhan = $user_id 
                   AND l.trangthai IN ('cho_xac_nhan','da_xac_nhan')
                   AND l.ngay_kham >= CURDATE()
                 ORDER BY l.ngay_kham ASC, l.gio_kham ASC
                 LIMIT 5";
$upcoming = mysqli_query($conn, $upcoming_sql);

// Danh sách chuyên khoa
$chuyenkhoa = mysqli_query($conn, "SELECT * FROM chuyenkhoa WHERE trangthai=1 ORDER BY ten LIMIT 10");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Trang chủ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="patient-home-page">

<?php include 'includes/navbar.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="hero-copy">
        <p class="hero-eyebrow">KHÔNG GIAN SỨC KHỎE CỦA BẠN</p>
        <p class="hero-greeting">Xin chào,</p>
        <h2><?= htmlspecialchars($fullname) ?>!</h2>
        <p class="hero-description">Đặt lịch khám bệnh dễ dàng và nhanh chóng cùng hàng trăm bác sĩ uy tín.</p>
        <div class="hero-actions">
            <a href="tim-bac-si.php" class="btn btn-primary btn-lg">
                <i class="fa fa-magnifying-glass"></i> Tìm bác sĩ ngay
            </a>
            <a href="tim-bac-si.php?loai=truc_tuyen" class="btn btn-outline btn-lg">
                <i class="fa fa-video"></i> Tư vấn trực tuyến
            </a>
        </div>
    </div>
    <a class="hero-spotlight" href="tim-bac-si.php?loai=truc_tuyen">
        <span class="hero-spotlight-icon"><i class="fa fa-video"></i></span>
        <strong>Kết nối bác sĩ,<br>ngay tại nhà</strong>
        <span class="hero-spotlight-copy">Tư vấn sức khỏe trực tuyến qua video, thuận tiện dù bạn ở đâu.</span>
    </a>
</section>

<div class="patient-dashboard">

    <!-- STATS -->
    <div class="stats-grid mb-4">
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <h3><?= $tong_lichhen ?></h3>
            <p>Tổng lịch hẹn</p>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <h3><?= $cho_xac_nhan ?></h3>
            <p>Chờ xác nhận</p>
        </div>
        <div class="stat-card green">
            <div class="stat-icon"><i class="fa fa-bell"></i></div>
            <h3><?= $sap_den ?></h3>
            <p>Lịch sắp tới</p>
        </div>
        <div class="stat-card red" style="--danger:#8b5cf6;">
            <div class="stat-icon" style="color:#8b5cf6;"><i class="fa fa-stethoscope"></i></div>
            <h3><?= $da_kham ?></h3>
            <p>Đã khám</p>
        </div>
    </div>

    <div class="row g-4 patient-home-grid">
        <!-- Lịch hẹn sắp tới -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Lịch hẹn sắp tới</span>
                    <a href="lich-hen.php" class="home-section-link">
                        Xem tất cả
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (mysqli_num_rows($upcoming) > 0): ?>
                    <table class="table table-hover mb-0">
                        <thead style="background:#f0f4f8;">
                            <tr>
                                <th>Bác sĩ</th>
                                <th>Ngày / Giờ</th>
                                <th>Hình thức</th>
                                <th>Trạng thái</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($lh = mysqli_fetch_assoc($upcoming)): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($lh['ten_bacsi']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($lh['ten_chuyenkhoa'] ?? '') ?></small>
                                </td>
                                <td>
                                    <div><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></div>
                                    <small class="text-muted"><?= date('H:i', strtotime($lh['gio_kham'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($lh['loai_kham'] === 'truc_tuyen'): ?>
                                        <span class="badge badge-info"><i class="fa fa-video"></i> Trực tuyến</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary"><i class="fa fa-hospital"></i> Tại phòng</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeMap = [
                                        'cho_xac_nhan' => ['warning','Chờ xác nhận'],
                                        'da_xac_nhan'  => ['success','Đã xác nhận'],
                                    ];
                                    $b = $badgeMap[$lh['trangthai']] ?? ['secondary',$lh['trangthai']];
                                    ?>
                                    <span class="badge badge-<?= $b[0] ?>"><?= $b[1] ?></span>
                                </td>
                                <td>
                                    <?php if ($lh['loai_kham'] === 'truc_tuyen' && $lh['trangthai'] === 'da_xac_nhan' && !empty($lh['link_video'])): ?>
                                        <a href="video-call.php?id=<?= $lh['id'] ?>" class="btn btn-primary btn-sm">
                                            <i class="fa fa-video"></i> Vào phòng
                                        </a>
                                    <?php else: ?>
                                        <a href="lich-hen.php?id=<?= $lh['id'] ?>" class="btn btn-outline btn-sm">Chi tiết</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state home-empty-state">
                        <span class="home-empty-icon"><i class="fa fa-calendar-days"></i></span>
                        <p>
                            <strong>Bạn chưa có lịch hẹn nào sắp tới.</strong>
                            <span>Chọn bác sĩ và thời gian phù hợp để chủ động chăm sóc sức khỏe.</span>
                        </p>
                        <a href="tim-bac-si.php" class="home-empty-cta">
                            Đặt lịch ngay
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Thao tác nhanh -->
        <div class="col-lg-4">
            <div class="card mb-3 quick-actions">
                <div class="card-header">Thao tác nhanh</div>
                <div class="card-body">
                    <a href="tim-bac-si.php" class="btn btn-primary">
                        <i class="fa fa-magnifying-glass"></i> Tìm &amp; Đặt lịch bác sĩ
                    </a>
                    <a href="tim-bac-si.php?loai=truc_tuyen" class="btn btn-outline">
                        <i class="fa fa-video"></i> Đặt lịch tư vấn video
                    </a>
                    <a href="lich-hen.php" class="btn btn-outline">
                        <i class="fa fa-list-check"></i> Xem danh sách lịch hẹn
                    </a>
                    <a href="ho-so-benh-an.php" class="btn btn-outline">
                        <i class="fa fa-file-medical"></i> Hồ sơ bệnh án
                    </a>
                    <a href="profile.php" class="btn btn-outline">
                        <i class="fa fa-id-card"></i> Cập nhật thông tin
                    </a>
                </div>
            </div>

        </div>
    </div>

    <section class="specialties">
        <h2>Khám theo chuyên khoa</h2>
        <p>Tìm bác sĩ phù hợp với nhu cầu chăm sóc sức khỏe của bạn.</p>
        <ul>
        <?php mysqli_data_seek($chuyenkhoa, 0); while ($ck = mysqli_fetch_assoc($chuyenkhoa)): ?>
            <li>
                <a class="specialty-link" href="tim-bac-si.php?chuyenkhoa=<?= $ck['id'] ?>">
                    <span class="specialty-icon"><i class="fa <?= htmlspecialchars($ck['icon']) ?>"></i></span>
                    <span class="specialty-copy">
                        <strong><?= htmlspecialchars($ck['ten']) ?></strong>
                        <small>Tìm bác sĩ</small>
                    </span>
                </a>
            </li>
        <?php endwhile; ?>
        </ul>
    </section>

    <section class="home-support-card">
        <span class="home-support-icon"><i class="fa fa-phone"></i></span>
        <div class="home-support-copy">
            <h2>Cần hỗ trợ khi đặt lịch?</h2>
            <p>Trà Vinh, Việt Nam <span>·</span> <a href="mailto:support@medbook.vn">support@medbook.vn</a></p>
        </div>
        <a class="home-support-contact" href="tel:02943855246">
            <span>Liên hệ hỗ trợ</span>
            <strong>(0294) 3855246</strong>
        </a>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>
