<?php
require_once 'check_bacsi.php';
require_once '../ketnoi.php';

$user_id = $_SESSION['user_id'];
$bacsi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM bacsi WHERE user_id=$user_id"));
$id_bacsi = $bacsi['id'];

$id_lichhen = isset($_GET['lichhen']) ? (int)$_GET['lichhen'] : 0;

if ($id_lichhen <= 0) {
    header("Location: lich-hen.php");
    exit();
}

// Lấy thông tin lịch hẹn
$lh_sql = "SELECT l.*, u.fullname AS ten_benhnhan, u.phone, u.ngaysinh, u.gender, u.diachi
           FROM lichhen l
           LEFT JOIN users u ON l.id_benhnhan = u.id
           WHERE l.id=$id_lichhen AND l.id_bacsi=$id_bacsi";
$lh = mysqli_fetch_assoc(mysqli_query($conn, $lh_sql));

if (!$lh) { header("Location: lich-hen.php"); exit(); }

// Lấy đơn thuốc cũ nếu có
$hoso = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM hoso_benhan WHERE id_lichhen=$id_lichhen"));

$msg = '';
$msg_type = '';

// XỬ LÝ LƯU ĐƠN THUỐC
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chan_doan  = mysqli_real_escape_string($conn, $_POST['chan_doan'] ?? '');
    $loi_khuyen= mysqli_real_escape_string($conn, $_POST['loi_khuyen'] ?? '');
    $ket_qua   = mysqli_real_escape_string($conn, $_POST['ket_qua'] ?? '');
    $tai_kham  = (int)($_POST['tai_kham'] ?? 0);

    // Xây dựng JSON đơn thuốc
    $thuoc_list = [];
    if (!empty($_POST['thuoc_ten'])) {
        foreach ($_POST['thuoc_ten'] as $i => $ten) {
            if (!empty($ten)) {
                $thuoc_list[] = [
                    'ten'     => $ten,
                    'lieu'    => $_POST['thuoc_lieu'][$i] ?? '',
                    'ngay'    => $_POST['thuoc_ngay'][$i] ?? '',
                    'ghi_chu' => $_POST['thuoc_ghichu'][$i] ?? '',
                ];
            }
        }
    }
    $don_thuoc_json = mysqli_real_escape_string($conn, json_encode($thuoc_list, JSON_UNESCAPED_UNICODE));
    $tai_kham_sql   = $tai_kham > 0 ? $tai_kham : 'NULL';

    if ($hoso) {
        // Cập nhật
        $sql = "UPDATE hoso_benhan SET chan_doan='$chan_doan', don_thuoc='$don_thuoc_json',
                loi_khuyen='$loi_khuyen', ket_qua_xet_nghiem='$ket_qua', tai_kham_sau=$tai_kham_sql
                WHERE id_lichhen=$id_lichhen";
    } else {
        // Tạo mới
        $sql = "INSERT INTO hoso_benhan (id_lichhen, id_benhnhan, id_bacsi, chan_doan, don_thuoc, loi_khuyen, ket_qua_xet_nghiem, tai_kham_sau)
                VALUES ($id_lichhen, {$lh['id_benhnhan']}, $id_bacsi, '$chan_doan', '$don_thuoc_json', '$loi_khuyen', '$ket_qua', $tai_kham_sql)";
    }

    if (mysqli_query($conn, $sql)) {
        // Đánh dấu lịch hẹn hoàn thành nếu chưa
        if ($lh['trangthai'] === 'da_xac_nhan') {
            mysqli_query($conn, "UPDATE lichhen SET trangthai='hoan_thanh' WHERE id=$id_lichhen");
            mysqli_query($conn, "UPDATE bacsi SET so_luot_kham=so_luot_kham+1 WHERE id=$id_bacsi");
        }
        $msg = 'Đã lưu đơn thuốc thành công!';
        $msg_type = 'success';
        // Reload để lấy dữ liệu mới
        $hoso = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM hoso_benhan WHERE id_lichhen=$id_lichhen"));
    } else {
        $msg = 'Lỗi: ' . mysqli_error($conn);
        $msg_type = 'danger';
    }
}

// Parse đơn thuốc
$thuoc_data = [];
if ($hoso && !empty($hoso['don_thuoc'])) {
    $thuoc_data = json_decode($hoso['don_thuoc'], true) ?: [];
}
$tuoi = $lh['ngaysinh'] ? (date('Y') - date('Y', strtotime($lh['ngaysinh']))) : null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kê đơn thuốc - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div style="max-width:900px; margin:30px auto; padding:0 20px;">
    <a href="lich-hen.php" class="btn btn-outline mb-3">
        Quay lại
    </a>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type ?>">
        <i class="fa fa-circle-check"></i> <?= $msg ?>
    </div>
    <?php endif; ?>

    <!-- Thông tin bệnh nhân -->
    <div class="card mb-4">
        <div class="card-header"><i class="fa fa-user"></i> Thông tin bệnh nhân</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6">
                    <strong>Họ tên:</strong> <?= htmlspecialchars($lh['ten_benhnhan']) ?>
                </div>
                <?php if ($tuoi !== null): ?>
                <div class="col-sm-3">
                    <strong>Tuổi:</strong> <?= $tuoi ?> tuổi
                </div>
                <?php endif; ?>
                <?php if ($lh['gender']): ?>
                <div class="col-sm-3">
                    <strong>Giới tính:</strong> <?= $lh['gender'] ?>
                </div>
                <?php endif; ?>
                <?php if ($lh['phone']): ?>
                <div class="col-sm-6">
                    <strong>SĐT:</strong> <?= htmlspecialchars($lh['phone']) ?>
                </div>
                <?php endif; ?>
                <div class="col-sm-6">
                    <strong>Ngày khám:</strong> <?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?>
                    lúc <?= date('H:i', strtotime($lh['gio_kham'])) ?>
                </div>
                <?php if (!empty($lh['trieu_chung'])): ?>
                <div class="col-12">
                    <strong>Triệu chứng:</strong>
                    <span style="color:#555;"><?= htmlspecialchars($lh['trieu_chung']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Form đơn thuốc -->
    <form method="POST" action="">
        <div class="card mb-4">
            <div class="card-header"><i class="fa fa-magnifying-glass"></i> Chẩn đoán</div>
            <div class="card-body">
                <textarea class="form-control" name="chan_doan" rows="3" placeholder="Nhập chẩn đoán của bác sĩ..."><?= htmlspecialchars($hoso['chan_doan'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa fa-pills"></i> Đơn thuốc</span>
                <button type="button" class="btn btn-success btn-sm" onclick="addThuoc()">
                    <i class="fa fa-plus"></i> Thêm thuốc
                </button>
            </div>
            <div class="card-body">
                <table class="table table-bordered" id="thuoc-table">
                    <thead style="background:#fee2e2;">
                        <tr>
                            <th>Tên thuốc</th>
                            <th>Liều dùng</th>
                            <th>Số ngày</th>
                            <th>Ghi chú</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="thuoc-body">
                        <?php if (empty($thuoc_data)): ?>
                        <tr class="thuoc-row">
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_ten[]" placeholder="Tên thuốc"></td>
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_lieu[]" placeholder="2 viên/ngày"></td>
                            <td><input type="number" class="form-control form-control-sm" name="thuoc_ngay[]" placeholder="7" min="1"></td>
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_ghichu[]" placeholder="Uống sau ăn"></td>
                            <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($thuoc_data as $t): ?>
                        <tr class="thuoc-row">
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_ten[]" value="<?= htmlspecialchars($t['ten']) ?>" placeholder="Tên thuốc"></td>
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_lieu[]" value="<?= htmlspecialchars($t['lieu']) ?>" placeholder="2 viên/ngày"></td>
                            <td><input type="number" class="form-control form-control-sm" name="thuoc_ngay[]" value="<?= htmlspecialchars($t['ngay']) ?>" placeholder="7" min="1"></td>
                            <td><input type="text" class="form-control form-control-sm" name="thuoc_ghichu[]" value="<?= htmlspecialchars($t['ghi_chu']) ?>" placeholder="Uống sau ăn"></td>
                            <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="fa fa-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><i class="fa fa-lightbulb"></i> Lời khuyên &amp; Kết quả</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold">Lời khuyên của bác sĩ</label>
                        <textarea class="form-control" name="loi_khuyen" rows="3" placeholder="Lời khuyên về chế độ ăn uống, nghỉ ngơi..."><?= htmlspecialchars($hoso['loi_khuyen'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Kết quả xét nghiệm</label>
                        <textarea class="form-control" name="ket_qua" rows="2" placeholder="Ghi chú kết quả xét nghiệm nếu có..."><?= htmlspecialchars($hoso['ket_qua_xet_nghiem'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Tái khám sau (ngày)</label>
                        <input type="number" class="form-control" name="tai_kham" min="0" value="<?= $hoso['tai_kham_sau'] ?? '' ?>" placeholder="Số ngày">
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-lg flex-fill">
                <i class="fa fa-save"></i> Lưu đơn thuốc
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function addThuoc() {
    const row = `<tr class="thuoc-row">
        <td><input type="text" class="form-control form-control-sm" name="thuoc_ten[]" placeholder="Tên thuốc"></td>
        <td><input type="text" class="form-control form-control-sm" name="thuoc_lieu[]" placeholder="2 viên/ngày"></td>
        <td><input type="number" class="form-control form-control-sm" name="thuoc_ngay[]" placeholder="7" min="1"></td>
        <td><input type="text" class="form-control form-control-sm" name="thuoc_ghichu[]" placeholder="Uống sau ăn"></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="fa fa-trash"></i></button></td>
    </tr>`;
    document.getElementById('thuoc-body').insertAdjacentHTML('beforeend', row);
}
</script>
</body>
</html>
