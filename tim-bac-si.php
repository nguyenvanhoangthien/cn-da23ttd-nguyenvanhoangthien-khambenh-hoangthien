<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /CN/login.php"); exit(); }
if ($_SESSION['role'] !== 'benhnhan') { header("Location: index.php"); exit(); }

require_once 'ketnoi.php';

// Lọc
$search       = isset($_GET['search'])      ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';
$chuyenkhoa_id= isset($_GET['chuyenkhoa'])  ? (int)$_GET['chuyenkhoa'] : 0;
$loai         = isset($_GET['loai'])        ? mysqli_real_escape_string($conn, $_GET['loai']) : '';
$gia_max      = isset($_GET['gia_max'])     ? (int)$_GET['gia_max'] : 0;

// Xây dựng WHERE
$where = "WHERE b.xac_thuc = 'da_xac_thuc' AND u.trangthai = 'hoatdong'";

if (!empty($search)) {
    $where .= " AND (u.fullname LIKE '%$search%' OR ck.ten LIKE '%$search%' OR b.noi_cong_tac LIKE '%$search%')";
}
if ($chuyenkhoa_id > 0) {
    $where .= " AND b.id_chuyenkhoa = $chuyenkhoa_id";
}
if (!empty($loai)) {
    $where .= " AND EXISTS (SELECT 1 FROM khunggio kg WHERE kg.id_bacsi = b.id AND kg.loai = '$loai' AND kg.trangthai = 1)";
}
if ($gia_max > 0) {
    $where .= " AND b.gia_kham <= $gia_max";
}

$sql = "SELECT b.*, u.fullname, u.phone, u.email, u.gender,
               ck.ten AS ten_chuyenkhoa, ck.icon AS icon_ck
        FROM bacsi b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
        $where
        ORDER BY b.diem_danh_gia DESC, b.so_luot_kham DESC";

$bacsi_list = mysqli_query($conn, $sql);

// Danh sách chuyên khoa cho filter
$ck_list = mysqli_query($conn, "SELECT * FROM chuyenkhoa WHERE trangthai=1 ORDER BY ten");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tìm bác sĩ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell doctor-search-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">KẾT NỐI BÁC SĨ · CHĂM SÓC AN TÂM</p>
            <h2 class="page-title">Tìm bác sĩ</h2>
            <p class="page-subtitle">Khám phá hàng trăm bác sĩ uy tín theo chuyên khoa, triệu chứng và mức giá.</p>
        </div>
    </div>

    <!-- Filter bar -->
    <form method="GET" action="">
    <div class="search-bar doctor-search-filters">
        <div class="form-group" style="flex:2; min-width:200px;">
            <label>Tìm kiếm</label>
            <input type="text" class="form-control" name="search" placeholder="Tên bác sĩ, chuyên khoa, bệnh viện..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group">
            <label>Chuyên khoa</label>
            <select class="form-control" name="chuyenkhoa">
                <option value="0">Tất cả</option>
                <?php while ($ck = mysqli_fetch_assoc($ck_list)): ?>
                <option value="<?= $ck['id'] ?>" <?= $chuyenkhoa_id==$ck['id']?'selected':'' ?>>
                    <?= htmlspecialchars($ck['ten']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Hình thức</label>
            <select class="form-control" name="loai">
                <option value="">Tất cả</option>
                <option value="tai_phong" <?= $loai=='tai_phong'?'selected':'' ?>>Tại phòng khám</option>
                <option value="truc_tuyen" <?= $loai=='truc_tuyen'?'selected':'' ?>>Trực tuyến (Video)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Giá tối đa</label>
            <select class="form-control" name="gia_max">
                <option value="0">Không giới hạn</option>
                <option value="200000" <?= $gia_max==200000?'selected':'' ?>>≤ 200.000đ</option>
                <option value="300000" <?= $gia_max==300000?'selected':'' ?>>≤ 300.000đ</option>
                <option value="500000" <?= $gia_max==500000?'selected':'' ?>>≤ 500.000đ</option>
                <option value="1000000" <?= $gia_max==1000000?'selected':'' ?>>≤ 1.000.000đ</option>
            </select>
        </div>
        <div class="form-group" style="flex:none;">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary d-block w-100">
                <i class="fa fa-magnifying-glass"></i> Tìm kiếm
            </button>
        </div>
    </div>
    </form>

    <!-- Kết quả -->
    <?php $count = mysqli_num_rows($bacsi_list); ?>
    <div class="section-heading doctor-results-heading">
        <h3>Tìm thấy <?= $count ?> bác sĩ</h3>
        <span>Thông tin bác sĩ và phí khám</span>
    </div>

    <?php if ($count === 0): ?>
    <div class="empty-state" style="background:white; border-radius:12px; box-shadow:var(--shadow);">
        <i class="fa fa-user-doctor"></i>
        <p>Không tìm thấy bác sĩ phù hợp.<br>Hãy thử thay đổi bộ lọc.</p>
    </div>
    <?php else: ?>
    <div class="doctor-results">
    <?php while ($bs = mysqli_fetch_assoc($bacsi_list)): ?>
        <div class="doctor-result-item">
            <div class="card h-100 doctor-result-card">
                <div class="card-body">
                    <div class="doctor-card-heading">
                        <div>
                            <p class="doctor-degree"><?= htmlspecialchars($bs['hoc_vi'] ?? '') ?></p>
                            <h4 class="doctor-name"><?= htmlspecialchars($bs['fullname']) ?></h4>
                        </div>
                        <span class="badge-verified">
                            <i class="fa fa-circle-check"></i> Đã xác thực
                        </span>
                    </div>

                    <div class="doctor-specialty">
                        <i class="fa <?= htmlspecialchars($bs['icon_ck'] ?? 'fa-stethoscope') ?>"></i>
                        <span><?= htmlspecialchars($bs['ten_chuyenkhoa'] ?? 'Chưa cập nhật') ?></span>
                    </div>

                    <div class="doctor-details-list">
                        <div>
                            <i class="fa fa-hospital"></i>
                            <span><?= htmlspecialchars($bs['noi_cong_tac'] ?? 'Chưa cập nhật') ?></span>
                        </div>
                        <div>
                            <i class="fa fa-briefcase"></i>
                            <span><?= $bs['kinh_nghiem'] ?> năm kinh nghiệm</span>
                        </div>
                    </div>

                    <div class="doctor-card-summary">
                        <div class="doctor-price">
                            <span>Phí khám</span>
                            <div>
                                <strong><?= number_format($bs['gia_kham'], 0, ',', '.') ?>đ</strong>
                                <small>/ lượt</small>
                            </div>
                        </div>
                        <div class="doctor-rating">
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa<?= $i <= round($bs['diem_danh_gia']) ? 's' : 'r' ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <span><?= number_format($bs['diem_danh_gia'], 1) ?> (<?= $bs['so_luot_kham'] ?> lượt)</span>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <a href="bac-si-detail.php?id=<?= $bs['id'] ?>" class="btn btn-outline doctor-details-button">
                        <i class="fa fa-info-circle"></i> Xem chi tiết
                    </a>
                    <a href="dat-lich.php?bacsi=<?= $bs['id'] ?>" class="btn btn-primary flex-fill">
                        <i class="fa fa-calendar-plus"></i> Đặt lịch
                    </a>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <aside class="doctor-search-support">
        <span class="doctor-search-support-icon"><i class="fa fa-phone"></i></span>
        <div class="doctor-search-support-copy">
            <h3>Cần hỗ trợ lựa chọn bác sĩ?</h3>
            <p>Liên hệ MedBook để được hỗ trợ tìm bác sĩ và đặt lịch khám.</p>
        </div>
        <a href="tel:02943855246">
            (0294) 3855246
        </a>
    </aside>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
