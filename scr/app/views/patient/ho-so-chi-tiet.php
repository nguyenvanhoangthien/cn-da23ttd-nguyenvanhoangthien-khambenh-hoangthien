<?php
/**
 * VIEW: Chi tiết hồ sơ bệnh án
 * Nhận: $detail, $patient
 */
$pageTitle = 'Hồ sơ bệnh án – MedBook';
$BASE = '/CN/public/index.php';

if (!$detail): ?>
<div class="empty-state" style="max-width:600px;margin:40px auto;background:white;border-radius:12px;box-shadow:var(--shadow);">
    <i class="fa fa-folder-open"></i><p>Không tìm thấy hồ sơ bệnh án này.</p>
    <a href="<?=$BASE?>?url=patient/ho-so-benh-an">Quay lại</a>
</div>
<?php return; endif; ?>

<style>@media print{.no-print,.site-header,.site-footer,nav{display:none!important}}</style>

<div style="max-width:900px;margin:30px auto;padding:0 20px;">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="<?=$BASE?>?url=patient/ho-so-benh-an" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Quay lại</a>
        <button onclick="window.print()" class="btn btn-outline no-print"><i class="fa fa-print"></i> In hồ sơ</button>
    </div>
    <div class="prescription-box">
        <div class="prescription-header">
            <div>
                <h4 style="color:#0d6efd;margin:0;"><i class="fa fa-file-medical"></i> HỒ SƠ BỆNH ÁN ĐIỆN TỬ</h4>
                <small class="text-muted">Mã: #<?=htmlspecialchars($detail['ma_lichhen'])?></small>
            </div>
            <div style="text-align:right;">
                <div><strong>Ngày khám:</strong> <?=date('d/m/Y',strtotime($detail['ngay_kham']))?></div>
                <div><strong>Giờ:</strong> <?=date('H:i',strtotime($detail['gio_kham']))?></div>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div style="background:#f0f6ff;border-radius:10px;padding:16px;">
                    <h6 class="fw-bold text-primary mb-2"><i class="fa fa-user-doctor"></i> Bác sĩ khám</h6>
                    <div><strong><?=htmlspecialchars($detail['ten_bacsi'])?></strong></div>
                    <div class="text-muted small"><?=htmlspecialchars($detail['hoc_vi']??'')?></div>
                    <div class="text-muted small"><i class="fa fa-stethoscope"></i> <?=htmlspecialchars($detail['ten_chuyenkhoa']??'')?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div style="background:#f0fff4;border-radius:10px;padding:16px;">
                    <h6 class="fw-bold text-success mb-2"><i class="fa fa-user"></i> Bệnh nhân</h6>
                    <?php $bn = $patient ?? []; ?>
                    <div><strong><?=htmlspecialchars($bn['fullname'] ?? '')?></strong></div>
                    <?php if (!empty($bn['ngaysinh'])): ?><div class="text-muted small"><?=date('d/m/Y',strtotime($bn['ngaysinh']))?></div><?php endif; ?>
                </div>
            </div>
        </div>
        <?php if (!empty($detail['trieu_chung'])): ?>
        <div class="mb-3"><h6 class="fw-bold"><i class="fa fa-notes-medical text-warning"></i> Triệu chứng</h6>
        <p style="background:#fffbeb;padding:12px;border-radius:8px;margin:0;"><?=nl2br(htmlspecialchars($detail['trieu_chung']))?></p></div>
        <?php endif; ?>
        <div class="mb-3"><h6 class="fw-bold"><i class="fa fa-magnifying-glass text-primary"></i> Chẩn đoán</h6>
        <p style="background:#f0f6ff;padding:12px;border-radius:8px;margin:0;"><?=nl2br(htmlspecialchars($detail['chan_doan']??'—'))?></p></div>
        <?php if (!empty($detail['don_thuoc'])): ?>
        <?php $thuoc = json_decode($detail['don_thuoc'],true); ?>
        <?php if (is_array($thuoc) && count($thuoc)): ?>
        <div class="mb-3"><h6 class="fw-bold"><i class="fa fa-pills text-danger"></i> Đơn thuốc</h6>
        <table class="table table-bordered table-sm" style="font-size:.9rem;">
            <thead style="background:#fee2e2;"><tr><th>#</th><th>Tên thuốc</th><th>Liều dùng</th><th>Số ngày</th><th>Ghi chú</th></tr></thead>
            <tbody><?php foreach($thuoc as $i=>$t): ?><tr><td><?=$i+1?></td><td><strong><?=htmlspecialchars($t['ten']??'')?></strong></td><td><?=htmlspecialchars($t['lieu']??'')?></td><td><?=htmlspecialchars($t['ngay']??'')?> ngày</td><td><?=htmlspecialchars($t['ghi_chu']??'')?></td></tr><?php endforeach; ?></tbody>
        </table></div>
        <?php endif; endif; ?>
        <?php if (!empty($detail['loi_khuyen'])): ?>
        <div class="mb-3"><h6 class="fw-bold"><i class="fa fa-lightbulb text-warning"></i> Lời khuyên</h6>
        <div style="background:#fffbeb;border-left:4px solid #f59e0b;padding:14px;border-radius:0 8px 8px 0;"><?=nl2br(htmlspecialchars($detail['loi_khuyen']))?></div></div>
        <?php endif; ?>
        <?php if ($detail['tai_kham_sau']): ?>
        <div style="background:#d1fae5;padding:12px 16px;border-radius:8px;display:inline-flex;align-items:center;gap:8px;">
            <i class="fa fa-calendar-plus" style="color:#065f46;"></i>
            <strong style="color:#065f46;">Tái khám sau <?=$detail['tai_kham_sau']?> ngày</strong>
        </div>
        <?php endif; ?>
    </div>
</div>
