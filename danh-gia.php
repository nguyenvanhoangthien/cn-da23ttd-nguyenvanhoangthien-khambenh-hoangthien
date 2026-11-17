<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /CN/login.php"); exit(); }
if ($_SESSION['role'] !== 'benhnhan') { header("Location: index.php"); exit(); }

require_once 'ketnoi.php';
$user_id = $_SESSION['user_id'];

$id_lichhen = isset($_GET['lichhen']) ? (int)$_GET['lichhen'] : 0;

// Lấy thông tin lịch hẹn
$lh = mysqli_fetch_assoc(mysqli_query($conn, "SELECT l.*, u.fullname AS ten_bacsi, ck.ten AS ten_ck
    FROM lichhen l
    LEFT JOIN bacsi b ON l.id_bacsi = b.id
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
    WHERE l.id=$id_lichhen AND l.id_benhnhan=$user_id AND l.trangthai='hoan_thanh'"));

if (!$lh) { header("Location: lich-hen.php"); exit(); }

// Kiểm tra đã đánh giá chưa
$da_dg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM danhgia WHERE id_lichhen=$id_lichhen"));
if ($da_dg) { header("Location: lich-hen.php?msg=da_danh_gia"); exit(); }

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $so_sao  = max(1, min(5, (int)$_POST['so_sao']));
    $nhan_xet= mysqli_real_escape_string($conn, trim($_POST['nhan_xet'] ?? ''));

    $sql = "INSERT INTO danhgia (id_lichhen, id_benhnhan, id_bacsi, so_sao, nhan_xet)
            VALUES ($id_lichhen, $user_id, {$lh['id_bacsi']}, $so_sao, '$nhan_xet')";

    if (mysqli_query($conn, $sql)) {
        // Cập nhật điểm trung bình bác sĩ
        $avg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(so_sao) as avg_star FROM danhgia WHERE id_bacsi={$lh['id_bacsi']}"));
        mysqli_query($conn, "UPDATE bacsi SET diem_danh_gia={$avg['avg_star']} WHERE id={$lh['id_bacsi']}");

        header("Location: lich-hen.php?msg=danh_gia_ok");
        exit();
    } else {
        $msg = 'Lỗi: ' . mysqli_error($conn);
        $msg_type = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đánh giá bác sĩ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div style="max-width:560px; margin:40px auto; padding:0 20px;">
    <a href="lich-hen.php" class="btn btn-outline mb-3">
    Quay lại
    </a>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><i class="fa fa-star"></i> Đánh giá bác sĩ</div>
        <div class="card-body">
            <div style="text-align:center; margin-bottom:24px;">
                <div class="doctor-avatar mx-auto mb-2"><?= mb_substr($lh['ten_bacsi'], 0, 1, 'UTF-8') ?></div>
                <h5 class="fw-bold"><?= htmlspecialchars($lh['ten_bacsi']) ?></h5>
                <div class="text-muted small"><?= htmlspecialchars($lh['ten_ck'] ?? '') ?></div>
                <div class="text-muted small mt-1">Lịch khám: <?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></div>
            </div>

            <form method="POST" action="">
                <div class="mb-4 text-center">
                    <label class="form-label fw-bold">Chất lượng dịch vụ</label>
                    <div id="star-rating" style="font-size:2.5rem; color:#ddd; cursor:pointer; margin:10px 0;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fa fa-star" data-value="<?= $i ?>" id="star-<?= $i ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="so_sao" id="so_sao_input" value="5" required>
                    <div id="star-label" style="color:#f59e0b; font-weight:600;">Rất hài lòng</div>
                </div>
                <div class="form-group mb-3">
                    <label class="form-label fw-bold">Nhận xét của bạn</label>
                    <textarea class="form-control" name="nhan_xet" rows="4" placeholder="Chia sẻ trải nghiệm của bạn..."></textarea>
                </div>
                <button type="submit" class="btn btn-warning btn-lg btn-block">
                    <i class="fa fa-paper-plane"></i> Gửi đánh giá
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
const labels = ['', 'Không hài lòng', 'Cần cải thiện', 'Bình thường', 'Hài lòng', 'Rất hài lòng'];
let currentStar = 5;

function setStars(value) {
    currentStar = value;
    document.getElementById('so_sao_input').value = value;
    document.getElementById('star-label').textContent = labels[value];
    for (let i = 1; i <= 5; i++) {
        const star = document.getElementById('star-' + i);
        star.style.color = i <= value ? '#f59e0b' : '#ddd';
    }
}

document.querySelectorAll('#star-rating .fa-star').forEach(star => {
    star.addEventListener('click', () => setStars(parseInt(star.dataset.value)));
    star.addEventListener('mouseover', () => {
        const v = parseInt(star.dataset.value);
        for (let i = 1; i <= 5; i++) {
            document.getElementById('star-' + i).style.color = i <= v ? '#f59e0b' : '#ddd';
        }
    });
    star.addEventListener('mouseout', () => setStars(currentStar));
});

setStars(5);
</script>
</body>
</html>
