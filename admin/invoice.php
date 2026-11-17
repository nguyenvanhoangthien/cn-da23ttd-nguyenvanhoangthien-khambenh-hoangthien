<?php
require_once '../check_admin.php';
require_once '../ketnoi.php';

$id_lichhen = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_lichhen <= 0) { header('Location: doanh-thu.php'); exit(); }

$lh = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT l.*, u_bn.fullname AS ten_benhnhan, u_bn.phone, u_bn.email,
            u_bs.fullname AS ten_bacsi, ck.ten AS ten_ck,
            b.hoc_vi, b.noi_cong_tac
     FROM lichhen l
     LEFT JOIN users u_bn ON l.id_benhnhan = u_bn.id
     LEFT JOIN bacsi b ON l.id_bacsi = b.id
     LEFT JOIN users u_bs ON b.user_id = u_bs.id
     LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
     WHERE l.id = $id_lichhen"
));

if (!$lh) { header('Location: doanh-thu.php'); exit(); }

$tt = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM thanhtoan WHERE id_lichhen=$id_lichhen ORDER BY id DESC LIMIT 1"
));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn – <?= htmlspecialchars($lh['ma_lichhen']) ?></title>
    <link rel="stylesheet" href="/CN/style.css?v=17">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f0f4f8; }
        @media print {
            body { background: white; }
            .no-print { display: none !important; }
            .invoice { box-shadow: none !important; }
        }
        .invoice {
            max-width: 740px; margin: 30px auto; background: white;
            border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.1);
            overflow: hidden; font-size: .92rem;
        }
        .inv-top {
            background: linear-gradient(135deg,#0d6efd,#0a4fcf);
            color: white; padding: 24px 32px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
        }
        .inv-top h3 { margin: 0; color: white; font-size: 1.25rem; }
        .inv-body { padding: 28px 32px; }
        .inv-row { display: flex; justify-content: space-between;
                   padding: 9px 0; border-bottom: 1px solid #f0f4f8; }
        .inv-row:last-child { border-bottom: none; }
        .lbl { color: #666; }
        .val { font-weight: 600; }
        .total-row { background: #f0f6ff; border-radius: 10px; padding: 14px 18px; margin: 16px 0;
                     display: flex; justify-content: space-between; align-items: center; }
        .total-row .amount { font-size: 1.5rem; font-weight: 800; color: #dc2626; }
        .stamp {
            display: inline-block; border: 3px solid #16a34a; color: #16a34a;
            border-radius: 8px; padding: 4px 16px; font-weight: 800; font-size: 1rem;
            transform: rotate(-8deg); letter-spacing: 1px;
        }
        .stamp-pending { border-color: #f59e0b; color: #f59e0b; }
    </style>
</head>
<body>

<!-- Thanh công cụ -->
<div class="no-print" style="max-width:740px;margin:20px auto;padding:0 20px;display:flex;gap:10px;">
    <a href="doanh-thu.php" class="btn btn-outline btn-sm">
        Quay lại
    </a>
    <button onclick="window.print()" class="btn btn-primary btn-sm">
        <i class="fa fa-print"></i> In hóa đơn
    </button>
</div>

<div class="invoice">
    <!-- Header -->
    <div class="inv-top">
        <div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                <img src="/CN/images/logobv.png" alt="Logo"
                     style="height:38px;border-radius:6px;background:white;padding:2px;">
                <strong style="font-size:1rem;">MedBook – Hệ thống Đặt Lịch Khám Bệnh</strong>
            </div>
            <h3><i class="fa fa-file-invoice-dollar"></i> HÓA ĐƠN DỊCH VỤ Y TẾ</h3>
            <div style="font-size:.82rem;opacity:.8;margin-top:4px;">
                Số HĐ: <?= htmlspecialchars($lh['ma_lichhen']) ?>
                &nbsp;·&nbsp;
                Ngày xuất: <?= date('d/m/Y') ?>
            </div>
        </div>
        <div style="text-align:right;">
            <?php if ($lh['thanh_toan'] === 'da_thanh_toan' || ($tt && $tt['trang_thai'] === 'thanh_cong')): ?>
            <div class="stamp">ĐÃ THANH TOÁN</div>
            <?php elseif ($tt && $tt['trang_thai'] === 'cho_xu_ly'): ?>
            <div class="stamp stamp-pending">CHỜ XÁC NHẬN</div>
            <?php else: ?>
            <div class="stamp stamp-pending">CHƯA THANH TOÁN</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="inv-body">

        <!-- Thông tin 2 bên -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div style="background:#f8fbff;border-radius:10px;padding:14px 16px;">
                <div class="fw-bold text-primary mb-2"><i class="fa fa-user"></i> Bệnh nhân</div>
                <div><?= htmlspecialchars($lh['ten_benhnhan']) ?></div>
                <?php if ($lh['phone']): ?>
                <div class="text-muted small"><i class="fa fa-phone"></i> <?= htmlspecialchars($lh['phone']) ?></div>
                <?php endif; ?>
                <?php if ($lh['email']): ?>
                <div class="text-muted small"><i class="fa fa-envelope"></i> <?= htmlspecialchars($lh['email']) ?></div>
                <?php endif; ?>
            </div>
            <div style="background:#f0fff4;border-radius:10px;padding:14px 16px;">
                <div class="fw-bold text-success mb-2"><i class="fa fa-user-doctor"></i> Bác sĩ cung cấp dịch vụ</div>
                <div><?= htmlspecialchars($lh['ten_bacsi']) ?></div>
                <div class="text-muted small"><?= htmlspecialchars($lh['hoc_vi'] ?? '') ?></div>
                <div class="text-muted small"><i class="fa fa-stethoscope"></i> <?= htmlspecialchars($lh['ten_ck'] ?? '') ?></div>
                <div class="text-muted small"><i class="fa fa-hospital"></i> <?= htmlspecialchars($lh['noi_cong_tac'] ?? '') ?></div>
            </div>
        </div>

        <!-- Chi tiết dịch vụ -->
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-calendar" style="color:#0d6efd;width:18px;"></i> Ngày khám</span>
            <span class="val"><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></span>
        </div>
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-clock" style="color:#0d6efd;width:18px;"></i> Giờ khám</span>
            <span class="val"><?= date('H:i', strtotime($lh['gio_kham'])) ?></span>
        </div>
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-stethoscope" style="color:#0d6efd;width:18px;"></i> Hình thức</span>
            <span class="val"><?= $lh['loai_kham']==='truc_tuyen' ? '🎥 Tư vấn trực tuyến' : '🏥 Khám tại phòng' ?></span>
        </div>
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-credit-card" style="color:#0d6efd;width:18px;"></i> Phương thức TT</span>
            <span class="val">Chuyển khoản ngân hàng</span>
        </div>
        <?php if ($tt && !empty($tt['ma_giao_dich'])): ?>
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-hashtag" style="color:#0d6efd;width:18px;"></i> Mã giao dịch</span>
            <span class="val"><?= htmlspecialchars($tt['ma_giao_dich']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($tt && $tt['trang_thai'] === 'thanh_cong'): ?>
        <div class="inv-row">
            <span class="lbl"><i class="fa fa-calendar-check" style="color:#16a34a;width:18px;"></i> Ngày xác nhận</span>
            <span class="val" style="color:#16a34a;"><?= date('d/m/Y H:i', strtotime($tt['created_at'])) ?></span>
        </div>
        <?php endif; ?>

        <!-- Tổng tiền -->
        <div class="total-row">
            <div>
                <div class="fw-bold">Phí dịch vụ khám bệnh</div>
                <div class="text-muted small"><?= htmlspecialchars($lh['ten_ck'] ?? 'Khám bệnh tổng quát') ?></div>
            </div>
            <div class="amount"><?= number_format($lh['phi_kham'],0,',','.') ?>đ</div>
        </div>

        <!-- Chân hóa đơn -->
        <div style="border-top:2px dashed #e0e8f0;margin-top:16px;padding-top:16px;
                    display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;">
            <div class="text-muted small" style="max-width:320px;line-height:1.6;">
                <i class="fa fa-circle-info"></i>
                Hóa đơn được xuất tự động bởi hệ thống MedBook.<br>
                Mọi thắc mắc vui lòng liên hệ: <strong>support@medbook.vn</strong>
            </div>
            <div style="text-align:center;">
                <div class="text-muted small mb-2">Xác nhận của hệ thống</div>
                <div style="border:1.5px solid #dee2e6;border-radius:8px;padding:10px 20px;
                            font-weight:700;color:#0d6efd;font-size:.9rem;">
                    MedBook &nbsp;©&nbsp; <?= date('Y') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div style="max-width:740px;margin:20px auto;padding:0 20px;" class="no-print">
    <div class="alert alert-info d-flex align-items-center gap-2">
        <i class="fa fa-print"></i>
        <span>Nhấn <strong>"In hóa đơn"</strong> ở trên để in hoặc lưu PDF gửi cho bệnh nhân.</span>
    </div>
</div>

</body>
</html>
