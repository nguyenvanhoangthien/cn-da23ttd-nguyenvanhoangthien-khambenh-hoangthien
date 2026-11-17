<?php
require_once 'check_bacsi.php';
require_once '../ketnoi.php';

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'] ?? 'Bác sĩ';
$bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bacsi WHERE user_id=$user_id"));
if (!$bacsi) {
    mysqli_query($conn, "INSERT INTO bacsi (user_id) VALUES ($user_id)");
    $bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bacsi WHERE user_id=$user_id"));
}
$id_bacsi = $bacsi['id'];
$chuyenkhoa_list = mysqli_query($conn, "SELECT * FROM chuyenkhoa WHERE trangthai=1 ORDER BY ten");
$chuyenkhoa_options = [];
while ($chuyenkhoa = mysqli_fetch_assoc($chuyenkhoa_list)) {
    $chuyenkhoa_options[] = $chuyenkhoa;
}
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoc_vi       = mysqli_real_escape_string($conn, $_POST['hoc_vi'] ?? '');
    $id_ck        = (int)$_POST['id_chuyenkhoa'];
    $noi_cong_tac = mysqli_real_escape_string($conn, $_POST['noi_cong_tac'] ?? '');
    $kinh_nghiem  = (int)$_POST['kinh_nghiem'];
    $gia_kham     = (float)$_POST['gia_kham'];
    $mo_ta        = mysqli_real_escape_string($conn, $_POST['mo_ta'] ?? '');

    $sql = "UPDATE bacsi SET hoc_vi='$hoc_vi', id_chuyenkhoa=$id_ck, noi_cong_tac='$noi_cong_tac',
            kinh_nghiem=$kinh_nghiem, gia_kham=$gia_kham, mo_ta='$mo_ta'
            WHERE id=$id_bacsi";

    if (mysqli_query($conn, $sql)) {
        $msg = 'Cập nhật hồ sơ thành công! Admin sẽ xem xét xác thực.';
        $msg_type = 'success';
        $bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bacsi WHERE id=$id_bacsi"));
    } else {
        $msg = 'Lỗi: ' . mysqli_error($conn);
        $msg_type = 'danger';
    }
}

$specialty_name = 'Chưa chọn chuyên khoa';
foreach ($chuyenkhoa_options as $chuyenkhoa) {
    if ((int)$chuyenkhoa['id'] === (int)$bacsi['id_chuyenkhoa']) {
        $specialty_name = $chuyenkhoa['ten'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hồ sơ bác sĩ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell role-page doctor-profile-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">THÔNG TIN BÁC SĨ</p>
            <h2 class="page-title">Hồ sơ chuyên môn</h2>
            <p class="page-subtitle">Cập nhật thông tin chuyên môn và thông tin hiển thị cho bệnh nhân.</p>
        </div>
    </div>

    <?php
    $xthuc_map = [
        'cho_duyet'   => ['warning','Đang chờ xác thực','fa-clock'],
        'da_xac_thuc' => ['success','Đã được xác thực','fa-circle-check'],
        'tu_choi'     => ['danger','Bị từ chối xác thực','fa-circle-xmark'],
    ];
    $xt = $xthuc_map[$bacsi['xac_thuc']] ?? ['secondary',$bacsi['xac_thuc'],'fa-circle'];
    ?>
    <section class="doctor-verification-card is-<?= htmlspecialchars($xt[0], ENT_QUOTES, 'UTF-8') ?>">
        <span class="doctor-verification-icon"><i class="fa <?= htmlspecialchars($xt[2], ENT_QUOTES, 'UTF-8') ?>"></i></span>
        <div>
            <span>Trạng thái xác thực</span>
            <strong><?= htmlspecialchars($xt[1], ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
    </section>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= htmlspecialchars($msg_type, ENT_QUOTES, 'UTF-8') ?> doctor-profile-message">
        <i class="fa fa-circle-check"></i> <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <div class="doctor-profile-layout">
        <section class="doctor-profile-form-card">
            <header class="doctor-profile-card-heading">
                <h3>Thông tin chuyên môn</h3>
                <p>Kiểm tra và cập nhật thông tin nghề nghiệp của bạn.</p>
            </header>
            <form method="POST" action="" id="doctor-profile-form" class="doctor-profile-edit-form">
                <div class="doctor-profile-fields">
                    <div class="doctor-profile-field">
                        <label class="form-label" for="doctor-degree">Học vị / Danh hiệu</label>
                        <input type="text" class="form-control" id="doctor-degree" name="hoc_vi" value="<?= htmlspecialchars($bacsi['hoc_vi'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="VD: Tiến sĩ Y khoa, Thạc sĩ...">
                    </div>
                    <div class="doctor-profile-field">
                        <label class="form-label" for="doctor-specialty">Chuyên khoa</label>
                        <select class="form-control" id="doctor-specialty" name="id_chuyenkhoa">
                            <option value="0">-- Chọn chuyên khoa --</option>
                            <?php foreach ($chuyenkhoa_options as $ck): ?>
                            <option value="<?= (int)$ck['id'] ?>" <?= (int)$bacsi['id_chuyenkhoa'] === (int)$ck['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="doctor-profile-field is-full">
                        <label class="form-label" for="doctor-workplace">Nơi công tác</label>
                        <input type="text" class="form-control" id="doctor-workplace" name="noi_cong_tac" value="<?= htmlspecialchars($bacsi['noi_cong_tac'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Tên bệnh viện / phòng khám">
                    </div>
                    <div class="doctor-profile-field">
                        <label class="form-label" for="doctor-experience">Kinh nghiệm (năm)</label>
                        <div class="doctor-profile-input-suffix">
                            <input type="number" class="form-control" id="doctor-experience" name="kinh_nghiem" value="<?= (int)($bacsi['kinh_nghiem'] ?? 0) ?>" min="0" max="60">
                            <span>năm</span>
                        </div>
                    </div>
                    <div class="doctor-profile-field">
                        <label class="form-label" for="doctor-price">Giá khám (VNĐ/lượt)</label>
                        <div class="doctor-profile-input-suffix">
                            <input type="number" class="form-control" id="doctor-price" name="gia_kham" value="<?= (int)($bacsi['gia_kham'] ?? 0) ?>" min="0" step="10000">
                            <span>VNĐ / lượt</span>
                        </div>
                    </div>
                    <div class="doctor-profile-field is-full">
                        <label class="form-label" for="doctor-description">Mô tả kinh nghiệm / Chuyên môn</label>
                        <textarea class="form-control" id="doctor-description" name="mo_ta" rows="4" placeholder="Mô tả về kinh nghiệm, chuyên môn, thành tựu..."><?= htmlspecialchars($bacsi['mo_ta'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <small>Thông tin này giúp bệnh nhân hiểu rõ hơn về chuyên môn của bạn.</small>
                    </div>
                </div>
            </form>
        </section>

        <aside class="doctor-profile-aside">
            <section class="doctor-profile-summary-card">
                <p class="doctor-profile-summary-kicker">TÓM TẮT HỒ SƠ</p>
                <h3><?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="doctor-profile-credentials">
                    <?= htmlspecialchars($bacsi['hoc_vi'] ?: 'Chưa cập nhật học vị', ENT_QUOTES, 'UTF-8') ?>
                    <span>·</span>
                    <?= htmlspecialchars($specialty_name, ENT_QUOTES, 'UTF-8') ?>
                </p>
                <div class="doctor-profile-summary-detail">
                    <i class="fa fa-hospital"></i>
                    <span><?= htmlspecialchars($bacsi['noi_cong_tac'] ?: 'Chưa cập nhật nơi công tác', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="doctor-profile-summary-detail">
                    <i class="fa fa-briefcase"></i>
                    <span><?= (int)($bacsi['kinh_nghiem'] ?? 0) ?> năm kinh nghiệm</span>
                </div>
                <div class="doctor-profile-price">
                    <span>Phí khám / lượt</span>
                    <strong><?= number_format($bacsi['gia_kham'] ?? 0, 0, ',', '.') ?>đ <small>/ lượt</small></strong>
                </div>
            </section>

            <section class="doctor-profile-verification-note">
                <div class="doctor-profile-note-heading">
                    <i class="fa fa-triangle-exclamation"></i>
                    <h3>Lưu ý về xác thực</h3>
                </div>
                <p>Sau khi cập nhật hồ sơ, Admin sẽ xem xét và xác thực chứng chỉ hành nghề của bạn. Vui lòng đảm bảo thông tin chính xác để được xác thực nhanh.</p>
            </section>
        </aside>
    </div>

    <div class="doctor-profile-actions">
        <p>Kiểm tra thông tin chuyên môn trước khi lưu.</p>
        <div>
            <a href="ho-so.php" class="doctor-profile-cancel">Hủy thay đổi</a>
            <button type="submit" form="doctor-profile-form" class="doctor-profile-save">
                <i class="fa fa-floppy-disk"></i> Lưu thông tin
            </button>
        </div>
    </div>
</main>

<footer class="doctor-profile-footer">
    <span>MedBook · Không gian làm việc của bác sĩ</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
