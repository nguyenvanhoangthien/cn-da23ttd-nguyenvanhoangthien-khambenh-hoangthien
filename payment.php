<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: /CN/login.php'); exit(); }
if ($_SESSION['role'] !== 'benhnhan') { header('Location: /CN/index.php'); exit(); }

require_once 'ketnoi.php';
$user_id    = (int)$_SESSION['user_id'];
$id_lichhen = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_lichhen <= 0) { header('Location: lich-hen.php'); exit(); }

// Lấy thông tin lịch hẹn + thanh toán
$lh = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT l.*, u_bs.fullname AS ten_bacsi, u_bn.fullname AS ten_benhnhan,
            u_bn.phone AS phone_benhnhan, u_bn.email AS email_benhnhan,
            ck.ten AS ten_ck, b.hoc_vi, b.noi_cong_tac
     FROM lichhen l
     LEFT JOIN bacsi b    ON l.id_bacsi = b.id
     LEFT JOIN users u_bs ON b.user_id = u_bs.id
     LEFT JOIN users u_bn ON l.id_benhnhan = u_bn.id
     LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
     WHERE l.id = $id_lichhen AND l.id_benhnhan = $user_id"
));

if (!$lh) { header('Location: lich-hen.php'); exit(); }

// Lấy bản ghi thanh toán
$tt = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM thanhtoan WHERE id_lichhen=$id_lichhen AND id_benhnhan=$user_id ORDER BY id DESC LIMIT 1"
));

$msg = '';
$msg_type = '';

// XỬ LÝ: Bệnh nhân nhấn "Xác nhận đã chuyển khoản"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xac_nhan_chuyen_khoan'])) {
    $ma_giao_dich = mysqli_real_escape_string($conn, trim($_POST['ma_giao_dich'] ?? ''));

    if (empty($ma_giao_dich)) {
        $msg = 'Vui lòng nhập mã giao dịch sau khi chuyển khoản!';
        $msg_type = 'danger';
    } else {
        if ($tt) {
            // Cập nhật bản ghi cũ
            mysqli_query($conn,
                "UPDATE thanhtoan SET phuong_thuc='chuyen_khoan', ma_giao_dich='$ma_giao_dich',
                 trang_thai='cho_xu_ly' WHERE id={$tt['id']}"
            );
        } else {
            // Tạo mới
            mysqli_query($conn,
                "INSERT INTO thanhtoan (id_lichhen, id_benhnhan, so_tien, phuong_thuc, ma_giao_dich, trang_thai)
                 VALUES ($id_lichhen, $user_id, {$lh['phi_kham']}, 'chuyen_khoan', '$ma_giao_dich', 'cho_xu_ly')"
            );
        }
        // Reload để lấy dữ liệu mới
        header("Location: payment.php?id=$id_lichhen&sent=1");
        exit();
    }
}

// Thông tin ngân hàng (cấu hình đơn giản)
$bank = [
    'ten'        => 'Vietcombank',
    'stk'        => '1234567890',
    'chu_tk'     => 'NGUYEN VAN A',
    'noi_dung'   => 'THANHTOAN ' . $lh['ma_lichhen'],
];
$qr_url = "https://img.vietqr.io/image/VCB-{$bank['stk']}-compact2.jpg?"
        . "amount={$lh['phi_kham']}&addInfo=" . urlencode($bank['noi_dung'])
        . "&accountName=" . urlencode($bank['chu_tk']);

$da_thanh_toan  = ($lh['thanh_toan'] === 'da_thanh_toan') || ($tt && $tt['trang_thai'] === 'thanh_cong');
$cho_xu_ly      = $tt && $tt['trang_thai'] === 'cho_xu_ly';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán – MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        @media print {
            .no-print, .site-header, .site-footer, nav { display: none !important; }
            body { background: white !important; }
            .invoice-box { box-shadow: none !important; border: 1px solid #ddd !important; }
        }
        .invoice-box {
            max-width: 760px; margin: 0 auto;
            background: white; border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,.1);
            overflow: hidden;
        }
        .invoice-header {
            background: linear-gradient(135deg,#0d6efd,#0a4fcf);
            color: white; padding: 28px 32px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;
        }
        .invoice-header h3 { margin: 0; color: white; font-size: 1.3rem; }
        .invoice-header .inv-code { font-size: .85rem; opacity: .8; margin-top: 4px; }
        .invoice-status-badge {
            padding: 8px 20px; border-radius: 50px; font-weight: 700; font-size: .9rem;
            display: inline-flex; align-items: center; gap: 7px;
        }
        .invoice-body { padding: 28px 32px; }
        .inv-row { display: flex; justify-content: space-between; align-items: flex-start;
                   padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: .92rem; }
        .inv-row:last-child { border-bottom: none; }
        .inv-label { color: #666; }
        .inv-val { font-weight: 600; text-align: right; }
        .inv-total { background: #f0f6ff; border-radius: 10px; padding: 16px 20px; margin-top: 16px;
                     display: flex; justify-content: space-between; align-items: center; }
        .inv-total .label { font-weight: 600; color: #333; }
        .inv-total .amount { font-size: 1.5rem; font-weight: 800; color: #dc2626; }

        .bank-box { background: #f8fbff; border: 1.5px solid #bfdbfe;
                    border-radius: 12px; padding: 20px 24px; margin-top: 20px; }
        .bank-row { display: flex; align-items: center; gap: 10px; padding: 7px 0;
                    border-bottom: 1px solid #e8f0fe; font-size: .9rem; }
        .bank-row:last-child { border-bottom: none; }
        .bank-row .lbl { color: #555; min-width: 130px; }
        .bank-row .val { font-weight: 700; color: #1e3a5f; }
        .copy-btn { background: none; border: 1px solid #93c5fd; color: #1d4ed8;
                    padding: 2px 10px; border-radius: 6px; font-size: .78rem; cursor: pointer; margin-left: 8px; }
        .copy-btn:hover { background: #eff6ff; }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<div style="max-width:820px; margin:30px auto; padding:0 20px;">
    <a href="lich-hen.php" class="btn btn-outline no-print mb-3">
        Quay lại lịch hẹn
    </a>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type ?> mb-3">
        <i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($msg) ?>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['sent'])): ?>
    <div class="alert alert-success mb-3">
        <i class="fa fa-circle-check"></i> Đã gửi xác nhận chuyển khoản! Admin sẽ kiểm tra và xác nhận trong vòng 24 giờ.
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════
         HÓA ĐƠN
    ══════════════════════════════════════════ -->
    <div class="invoice-box mb-4">

        <!-- Header hóa đơn -->
        <div class="invoice-header">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                    <img src="/CN/images/logobv.png" alt="Logo" style="height:40px;border-radius:6px;background:white;padding:2px;">
                    <strong style="font-size:1.1rem;">MedBook</strong>
                </div>
                <h3><i class="fa fa-file-invoice-dollar"></i> Hóa đơn thanh toán</h3>
                <div class="inv-code">Mã lịch hẹn: <?= htmlspecialchars($lh['ma_lichhen']) ?></div>
            </div>
            <div>
                <?php if ($da_thanh_toan): ?>
                <div class="invoice-status-badge" style="background:#16a34a;">
                    <i class="fa fa-circle-check"></i> Đã thanh toán
                </div>
                <?php elseif ($cho_xu_ly): ?>
                <div class="invoice-status-badge" style="background:#f59e0b;">
                    <i class="fa fa-clock"></i> Chờ xác nhận
                </div>
                <?php else: ?>
                <div class="invoice-status-badge" style="background:#dc2626;">
                    <i class="fa fa-circle-exclamation"></i> Chưa thanh toán
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Nội dung hóa đơn -->
        <div class="invoice-body">

            <div class="row g-0 mb-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded me-md-2 h-100">
                        <div class="fw-bold mb-2 text-primary"><i class="fa fa-user"></i> Thông tin bệnh nhân</div>
                        <div class="inv-row" style="border:none;padding:4px 0;">
                            <span class="inv-label">Họ tên</span>
                            <span class="inv-val"><?= htmlspecialchars($lh['ten_benhnhan']) ?></span>
                        </div>
                        <div class="inv-row" style="border:none;padding:4px 0;">
                            <span class="inv-label">Điện thoại</span>
                            <span class="inv-val"><?= htmlspecialchars($lh['phone_benhnhan'] ?? '—') ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mt-3 mt-md-0">
                    <div class="p-3 bg-light rounded ms-md-2 h-100">
                        <div class="fw-bold mb-2 text-success"><i class="fa fa-user-doctor"></i> Bác sĩ khám</div>
                        <div class="inv-row" style="border:none;padding:4px 0;">
                            <span class="inv-label">Bác sĩ</span>
                            <span class="inv-val"><?= htmlspecialchars($lh['ten_bacsi']) ?></span>
                        </div>
                        <div class="inv-row" style="border:none;padding:4px 0;">
                            <span class="inv-label">Chuyên khoa</span>
                            <span class="inv-val"><?= htmlspecialchars($lh['ten_ck'] ?? '—') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-calendar" style="color:#0d6efd;width:18px;"></i> Ngày khám</span>
                <span class="inv-val"><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></span>
            </div>
            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-clock" style="color:#0d6efd;width:18px;"></i> Giờ khám</span>
                <span class="inv-val"><?= date('H:i', strtotime($lh['gio_kham'])) ?></span>
            </div>
            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-stethoscope" style="color:#0d6efd;width:18px;"></i> Hình thức</span>
                <span class="inv-val">
                    <?= $lh['loai_kham'] === 'truc_tuyen' ? '🎥 Tư vấn trực tuyến' : '🏥 Khám tại phòng' ?>
                </span>
            </div>
            <?php if ($tt && !empty($tt['phuong_thuc'])): ?>
            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-credit-card" style="color:#0d6efd;width:18px;"></i> Phương thức</span>
                <span class="inv-val">Chuyển khoản ngân hàng</span>
            </div>
            <?php if (!empty($tt['ma_giao_dich'])): ?>
            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-hashtag" style="color:#0d6efd;width:18px;"></i> Mã giao dịch</span>
                <span class="inv-val"><?= htmlspecialchars($tt['ma_giao_dich']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($da_thanh_toan): ?>
            <div class="inv-row">
                <span class="inv-label"><i class="fa fa-calendar-check" style="color:#16a34a;width:18px;"></i> Ngày xác nhận</span>
                <span class="inv-val"><?= date('d/m/Y H:i', strtotime($tt['created_at'])) ?></span>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Tổng tiền -->
            <div class="inv-total">
                <span class="label"><i class="fa fa-money-bill-wave"></i> Tổng phí dịch vụ</span>
                <span class="amount"><?= number_format($lh['phi_kham'], 0, ',', '.') ?>đ</span>
            </div>

            <!-- Nút in hóa đơn -->
            <div class="mt-3 no-print d-flex gap-2">
                <button onclick="window.print()" class="btn btn-outline">
                    <i class="fa fa-print"></i> In hóa đơn
                </button>
                <?php if ($da_thanh_toan): ?>
                <span class="btn btn-success" style="pointer-events:none;">
                    <i class="fa fa-circle-check"></i> Thanh toán hoàn tất
                </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         PHẦN THANH TOÁN (ẩn nếu đã thanh toán)
    ══════════════════════════════════════════ -->
    <?php if (!$da_thanh_toan && $lh['trangthai'] !== 'da_huy'): ?>
    <div class="card no-print" style="border-radius:16px;">
        <div class="card-header" style="background:linear-gradient(135deg,#198754,#0a6640);">
            <i class="fa fa-building-columns"></i> Chuyển khoản ngân hàng
        </div>
        <div class="card-body">

            <?php if ($cho_xu_ly): ?>
            <!-- Đã gửi → chờ admin xác nhận -->
            <div class="alert alert-warning d-flex align-items-center gap-3">
                <i class="fa fa-clock fa-2x"></i>
                <div>
                    <strong>Đang chờ admin xác nhận!</strong><br>
                    Bạn đã gửi mã giao dịch <code><?= htmlspecialchars($tt['ma_giao_dich']) ?></code>.
                    Admin sẽ đối soát và xác nhận trong vòng 24 giờ.
                </div>
            </div>
            <button onclick="location.reload()" class="btn btn-outline">
                <i class="fa fa-rotate-right"></i> Tải lại trạng thái
            </button>

            <?php else: ?>
            <!-- Chưa gửi → hiện thông tin CK + form -->
            <div class="row g-4 align-items-start">
                <div class="col-md-4 text-center">
                    <img src="<?= htmlspecialchars($qr_url) ?>" alt="QR chuyển khoản"
                         class="img-fluid" style="max-width:200px;border-radius:12px;border:3px solid #e0eaff;">
                    <div class="text-muted small mt-2">Quét mã QR để chuyển khoản</div>
                </div>

                <div class="col-md-8">
                    <div class="bank-box">
                        <div class="fw-bold mb-3" style="color:#0d6efd;">
                            <i class="fa fa-building-columns"></i> Thông tin chuyển khoản
                        </div>
                        <div class="bank-row">
                            <span class="lbl">Ngân hàng</span>
                            <span class="val"><?= htmlspecialchars($bank['ten']) ?></span>
                        </div>
                        <div class="bank-row">
                            <span class="lbl">Số tài khoản</span>
                            <span class="val" id="stk"><?= htmlspecialchars($bank['stk']) ?></span>
                            <button class="copy-btn" onclick="copyText('stk')">
                                <i class="fa fa-copy"></i> Copy
                            </button>
                        </div>
                        <div class="bank-row">
                            <span class="lbl">Chủ tài khoản</span>
                            <span class="val"><?= htmlspecialchars($bank['chu_tk']) ?></span>
                        </div>
                        <div class="bank-row">
                            <span class="lbl">Số tiền</span>
                            <span class="val text-danger" style="font-size:1.1rem;">
                                <?= number_format($lh['phi_kham'], 0, ',', '.') ?>đ
                            </span>
                        </div>
                        <div class="bank-row">
                            <span class="lbl">Nội dung CK</span>
                            <span class="val" id="ndck" style="color:#1d4ed8;">
                                <?= htmlspecialchars($bank['noi_dung']) ?>
                            </span>
                            <button class="copy-btn" onclick="copyText('ndck')">
                                <i class="fa fa-copy"></i> Copy
                            </button>
                        </div>
                    </div>

                    <!-- Form xác nhận -->
                    <form method="POST" class="mt-3">
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold">
                                <i class="fa fa-hashtag text-primary"></i>
                                Nhập mã giao dịch sau khi chuyển khoản *
                            </label>
                            <input type="text" class="form-control" name="ma_giao_dich"
                                   placeholder="VD: FT24102612345678"
                                   required maxlength="100">
                            <small class="text-muted">
                                Mã giao dịch hiển thị trong SMS hoặc ứng dụng ngân hàng sau khi chuyển khoản thành công.
                            </small>
                        </div>
                        <button type="submit" name="xac_nhan_chuyen_khoan" class="btn btn-success btn-lg w-100">
                            <i class="fa fa-paper-plane"></i> Xác nhận đã chuyển khoản
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>

<script>
function copyText(id) {
    const text = document.getElementById(id).textContent.trim();
    navigator.clipboard.writeText(text).then(() => {
        const btn = event.target.closest('.copy-btn');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa fa-check"></i> Đã copy';
        btn.style.color = '#16a34a';
        setTimeout(() => { btn.innerHTML = orig; btn.style.color = ''; }, 2000);
    }).catch(() => {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    });
}
</script>
</body>
</html>
