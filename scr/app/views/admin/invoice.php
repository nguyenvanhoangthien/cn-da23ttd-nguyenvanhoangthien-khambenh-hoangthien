<?php
$payment = isset($tt) && is_array($tt) ? $tt : null;
$isInvoicePaid = ($lh['thanh_toan'] ?? '') === 'da_thanh_toan'
    || ($payment['trang_thai'] ?? '') === 'thanh_cong';
$invoiceStatus = $isInvoicePaid
    ? 'ĐÃ THANH TOÁN'
    : (($payment['trang_thai'] ?? '') === 'cho_xu_ly' ? 'CHỜ XÁC NHẬN' : 'CHƯA THANH TOÁN');
$invoiceStatusClass = $isInvoicePaid
    ? 'is-paid'
    : (($payment['trang_thai'] ?? '') === 'cho_xu_ly' ? 'is-pending' : 'is-unpaid');
$escapeInvoice = static function ($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$formatInvoiceDate = static function ($value, string $format): string {
    $timestamp = strtotime((string)($value ?? ''));
    return $timestamp === false ? '—' : date($format, $timestamp);
};
$paymentMethods = [
    'qr_ngan_hang' => 'QR ngân hàng – chờ xác nhận chuyển khoản',
    'chuyen_khoan' => 'Chuyển khoản ngân hàng MB BANK',
    'vnpay_sandbox' => 'VNPay',
    'tien_mat' => 'Thanh toán tại cơ sở',
    'gia_lap' => 'Thanh toán mô phỏng',
    'vnpay' => 'VNPay',
];
$invoiceMethod = $paymentMethods[(string)($payment['phuong_thuc'] ?? '')] ?? 'Chưa ghi nhận';
$invoiceTransactionReference = '';
if ($payment) {
    foreach (['ma_giao_dich_ngan_hang', 'ma_giao_dich', 'ma_tham_chieu_cong_thanh_toan'] as $referenceKey) {
        if (!empty($payment[$referenceKey])) {
            $invoiceTransactionReference = (string)$payment[$referenceKey];
            break;
        }
    }
}
$invoiceConfirmationDate = ($payment['trang_thai'] ?? '') === 'thanh_cong'
    ? $formatInvoiceDate($payment['xac_nhan_luc'] ?? $payment['created_at'] ?? '', 'd/m/Y H:i')
    : '—';
$invoiceAmount = (float)($payment['so_tien'] ?? $lh['phi_kham'] ?? 0);
$invoiceBackPath = (($_SESSION['role'] ?? '') === 'admin')
    ? (($_GET['from'] ?? '') === 'thanh-toan' ? 'admin/thanh-toan.php' : 'admin/doanh-thu.php')
    : 'lich-hen.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn – <?= $escapeInvoice($lh['ma_lichhen'] ?? '') ?></title>
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <link rel="stylesheet" href="<?= $escapeInvoice(medbookUrl('style.css?v=32')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body.invoice-page { margin: 0; background: #f0f4f8; color: #162b49; font: 14px/1.5 "Segoe UI", "Be Vietnam Pro", sans-serif; }
        .invoice-tools { width: min(780px, calc(100% - 32px)); display: flex; gap: 10px; margin: 20px auto 12px; }
        .invoice-tools .btn { min-height: 42px; display: inline-flex; align-items: center; gap: 8px; }
        .invoice { width: min(780px, calc(100% - 32px)); margin: 0 auto 28px; overflow: hidden; border: 1px solid #dfe7f1; border-radius: 14px; background: #fff; box-shadow: 0 8px 26px rgba(22, 43, 73, .09); }
        .invoice-header { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding: 22px 28px; background: linear-gradient(135deg, #0d6efd, #0a4fcf); color: #fff; }
        .invoice-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .invoice-brand img { width: 42px; height: 42px; object-fit: contain; border-radius: 8px; background: #fff; padding: 3px; }
        .invoice-brand strong { font-size: 16px; }
        .invoice-title { margin: 0 0 4px; color: #fff; font-size: 20px; line-height: 1.3; }
        .invoice-number { color: rgba(255,255,255,.92); font-size: 13px; }
        .invoice-body { display: grid; gap: 18px; padding: 22px 28px; }
        .invoice-parties { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: stretch; }
        .invoice-party { min-width: 0; padding: 15px 16px; border: 1px solid #e6edf5; border-radius: 10px; background: #f8fbff; }
        .invoice-party--doctor { background: #f4fbf7; }
        .invoice-party h2, .invoice-section-title { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; color: #1965e8; font-size: 16px; font-weight: 700; }
        .invoice-party--doctor h2 { color: #0e806d; }
        .invoice-party p { margin: 4px 0 0; overflow-wrap: anywhere; color: #435873; font-size: 13px; }
        .invoice-party .invoice-party-name { color: #162b49; font-size: 15px; font-weight: 700; }
        .invoice-details { min-width: 0; padding: 15px 16px; border: 1px solid #e6edf5; border-radius: 10px; }
        .invoice-section-title { margin-bottom: 6px; color: #162b49; }
        .invoice-facts-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
        .invoice-fact { min-width: 0; display: grid; grid-template-columns: minmax(110px, .75fr) minmax(0, 1.25fr); align-items: start; gap: 10px; padding: 9px 0; border-bottom: 1px solid #edf1f6; }
        .invoice-fact:nth-last-child(-n+2) { border-bottom: 0; }
        .invoice-fact-label { color: #586d87; font-size: 13px; }
        .invoice-fact-value { min-width: 0; color: #162b49; font-weight: 600; overflow-wrap: anywhere; }
        .invoice-fact-value--reference { font-family: Consolas, "Courier New", monospace; font-size: 12px; word-break: break-all; }
        .invoice-total { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 12px 20px; padding: 17px 18px; border: 1px solid #cfe0fb; border-radius: 12px; background: #f0f6ff; }
        .invoice-total-label { display: block; margin-bottom: 3px; color: #435873; font-size: 13px; font-weight: 600; }
        .invoice-total-amount { color: #1455c0; font-size: 27px; font-weight: 800; line-height: 1.2; }
        .invoice-status { justify-self: end; display: inline-flex; align-items: center; gap: 7px; padding: 8px 11px; border: 1px solid transparent; border-radius: 8px; font-size: 13px; font-weight: 800; text-align: center; }
        .invoice-status.is-paid { border-color: #b7e5d4; background: #e7f7f1; color: #0e806d; }
        .invoice-status.is-pending { border-color: #f5dfad; background: #fff5df; color: #8d5d0c; }
        .invoice-status.is-unpaid { border-color: #dfe6ef; background: #f1f3f6; color: #586d87; }
        .invoice-footer { display: flex; justify-content: space-between; align-items: end; gap: 20px; padding-top: 15px; border-top: 1px dashed #cbd6e4; color: #586d87; font-size: 12px; }
        .invoice-footer p { max-width: 390px; margin: 0; }
        .invoice-system-confirm { min-width: 170px; padding: 10px 14px; border: 1px solid #dfe6ef; border-radius: 9px; color: #1965e8; text-align: center; font-weight: 700; }
        .invoice-system-confirm small { display: block; margin-bottom: 4px; color: #586d87; font-size: 12px; font-weight: 500; }
        @media (max-width: 600px) {
            .invoice-header { align-items: flex-start; padding: 18px; }
            .invoice-body { gap: 14px; padding: 16px; }
            .invoice-parties, .invoice-facts-grid { grid-template-columns: minmax(0, 1fr); }
            .invoice-fact:nth-last-child(-n+2) { border-bottom: 1px solid #edf1f6; }
            .invoice-fact:last-child { border-bottom: 0; }
            .invoice-total { grid-template-columns: minmax(0, 1fr); }
            .invoice-status { justify-self: start; }
            .invoice-footer { align-items: stretch; flex-direction: column; }
        }
        @page { size: A4; margin: 8mm; }
        @media print {
            html, body.invoice-page { width: 100%; margin: 0 !important; background: #fff !important; }
            body.invoice-page { color: #162b49; font-size: 11px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .invoice { width: 100%; max-width: none; margin: 0; overflow: visible; border: 0; border-radius: 0; box-shadow: none; }
            .invoice-header { padding: 12px 16px; }
            .invoice-brand { margin-bottom: 7px; }
            .invoice-brand img { width: 34px; height: 34px; }
            .invoice-title { font-size: 17px; }
            .invoice-number, .invoice-fact-label { font-size: 11px; }
            .invoice-body { gap: 10px; padding: 12px 16px; }
            .invoice-party, .invoice-details { padding: 10px 12px; }
            .invoice-party h2, .invoice-section-title { margin-bottom: 6px; font-size: 13px; }
            .invoice-party p, .invoice-party .invoice-party-name, .invoice-fact-value { font-size: 11px; }
            .invoice-fact { padding: 5px 0; }
            .invoice-total { padding: 10px 12px; }
            .invoice-total-amount { font-size: 22px; }
            .invoice-status { padding: 6px 8px; font-size: 11px; }
            .invoice-footer { padding-top: 9px; font-size: 10px; }
            .invoice-system-confirm { padding: 7px 10px; }
        }
    </style>
</head>
<body class="invoice-page">
<div class="invoice-tools no-print">
    <a href="<?= $escapeInvoice(medbookUrl($invoiceBackPath)) ?>"
       class="btn btn-outline btn-sm">Quay lại</a>
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
        <i class="fa fa-print" aria-hidden="true"></i> In hóa đơn
    </button>
</div>

<main class="invoice">
    <header class="invoice-header">
        <div>
            <div class="invoice-brand">
                <img src="<?= $escapeInvoice(medbookUrl('images/logobv.png')) ?>" alt="Logo MedBook">
                <strong>MedBook – Hệ thống Đặt Lịch Khám Bệnh</strong>
            </div>
            <h1 class="invoice-title"><i class="fa fa-file-invoice-dollar" aria-hidden="true"></i> Hóa đơn dịch vụ y tế</h1>
            <div class="invoice-number">
                Số hóa đơn: <strong><?= $escapeInvoice($lh['ma_lichhen'] ?? '—') ?></strong>
                <span aria-hidden="true">·</span> Ngày xuất: <strong><?= date('d/m/Y') ?></strong>
            </div>
        </div>
    </header>

    <div class="invoice-body">
        <section class="invoice-parties" aria-label="Thông tin bệnh nhân và bác sĩ">
            <article class="invoice-party">
                <h2><i class="fa fa-user" aria-hidden="true"></i> Bệnh nhân</h2>
                <p class="invoice-party-name"><?= $escapeInvoice($lh['ten_benhnhan'] ?? '—') ?></p>
                <?php if (!empty($lh['phone'])): ?>
                <p><i class="fa fa-phone" aria-hidden="true"></i> <?= $escapeInvoice($lh['phone']) ?></p>
                <?php endif; ?>
                <?php if (!empty($lh['email'])): ?>
                <p><i class="fa fa-envelope" aria-hidden="true"></i> <?= $escapeInvoice($lh['email']) ?></p>
                <?php endif; ?>
            </article>
            <article class="invoice-party invoice-party--doctor">
                <h2><i class="fa fa-user-doctor" aria-hidden="true"></i> Bác sĩ</h2>
                <p class="invoice-party-name"><?= $escapeInvoice($lh['ten_bacsi'] ?? '—') ?></p>
                <?php if (!empty($lh['hoc_vi'])): ?><p><?= $escapeInvoice($lh['hoc_vi']) ?></p><?php endif; ?>
                <?php if (!empty($lh['ten_ck'])): ?><p><i class="fa fa-stethoscope" aria-hidden="true"></i> <?= $escapeInvoice($lh['ten_ck']) ?></p><?php endif; ?>
                <?php if (!empty($lh['noi_cong_tac'])): ?><p><i class="fa fa-hospital" aria-hidden="true"></i> <?= $escapeInvoice($lh['noi_cong_tac']) ?></p><?php endif; ?>
            </article>
        </section>

        <section class="invoice-details" aria-labelledby="invoice-appointment-heading">
            <h2 class="invoice-section-title" id="invoice-appointment-heading">Thông tin lịch khám</h2>
            <div class="invoice-facts-grid">
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Ngày khám</span>
                    <span class="invoice-fact-value"><?= $formatInvoiceDate($lh['ngay_kham'] ?? '', 'd/m/Y') ?></span>
                </div>
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Giờ khám</span>
                    <span class="invoice-fact-value"><?= $formatInvoiceDate($lh['gio_kham'] ?? '', 'H:i') ?></span>
                </div>
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Hình thức</span>
                    <span class="invoice-fact-value"><?= ($lh['loai_kham'] ?? '') === 'truc_tuyen' ? 'Tư vấn trực tuyến' : 'Khám tại phòng' ?></span>
                </div>
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Chuyên khoa</span>
                    <span class="invoice-fact-value"><?= $escapeInvoice($lh['ten_ck'] ?? 'Khám bệnh tổng quát') ?></span>
                </div>
            </div>
        </section>

        <section class="invoice-details" aria-labelledby="invoice-payment-heading">
            <h2 class="invoice-section-title" id="invoice-payment-heading">Thông tin thanh toán</h2>
            <div class="invoice-facts-grid">
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Phương thức</span>
                    <span class="invoice-fact-value"><?= $escapeInvoice($invoiceMethod) ?></span>
                </div>
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Mã giao dịch</span>
                    <span class="invoice-fact-value invoice-fact-value--reference"><?= $escapeInvoice($invoiceTransactionReference !== '' ? $invoiceTransactionReference : '—') ?></span>
                </div>
                <div class="invoice-fact">
                    <span class="invoice-fact-label">Ngày xác nhận</span>
                    <span class="invoice-fact-value"><?= $escapeInvoice($invoiceConfirmationDate) ?></span>
                </div>
            </div>
        </section>

        <section class="invoice-total" aria-label="Tổng tiền và trạng thái thanh toán">
            <div>
                <span class="invoice-total-label">Tổng phí dịch vụ khám bệnh</span>
                <strong class="invoice-total-amount"><?= number_format($invoiceAmount, 0, ',', '.') ?>đ</strong>
            </div>
            <span class="invoice-status <?= $invoiceStatusClass ?>">
                <i class="fa <?= $isInvoicePaid ? 'fa-circle-check' : 'fa-clock' ?>" aria-hidden="true"></i>
                <?= $escapeInvoice($invoiceStatus) ?>
            </span>
        </section>

        <footer class="invoice-footer">
            <p>
                <i class="fa fa-circle-info" aria-hidden="true"></i>
                Hóa đơn được xuất tự động bởi MedBook. Mọi thắc mắc vui lòng liên hệ
                <strong>support@medbook.vn</strong>.
            </p>
            <div class="invoice-system-confirm">
                <small>Xác nhận của hệ thống</small>
                MedBook · <?= date('Y') ?>
            </div>
        </footer>
    </div>
</main>
</body>
</html>
