<?php
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$patientName = (string)($lh['ten_benhnhan'] ?? 'Bệnh nhân');
$initial = function_exists('mb_substr') ? mb_substr($patientName, 0, 1, 'UTF-8') : substr($patientName, 0, 1);
$age = null;
if (!empty($lh['ngaysinh'])) {
    $age = (new DateTimeImmutable($lh['ngaysinh']))->diff(new DateTimeImmutable('today'))->y;
}
$appointmentDate = new DateTimeImmutable($lh['ngay_kham']);
$followUpPreview = null;
if ($form_data['tai_kham'] !== '' && ctype_digit((string)$form_data['tai_kham'])) {
    $followUpPreview = $appointmentDate->modify('+' . (int)$form_data['tai_kham'] . ' days');
}
$fieldError = static function (string $field, ?int $index = null) use ($form_errors): string {
    if ($index !== null) {
        return (string)($form_errors[$field][$index] ?? '');
    }
    return (string)($form_errors[$field] ?? '');
};
$visitType = ($lh['loai_kham'] ?? '') === 'truc_tuyen' ? 'Trực tuyến' : 'Tại phòng';
$medicationSuggestions = [
    'Paracetamol 500 mg',
    'Nước muối sinh lý NaCl 0,9%',
    'Nước mắt nhân tạo',
    'Kem dưỡng ẩm không hương liệu',
    'Cetirizine 10 mg',
    'Omeprazole 20 mg',
];
$dosageSuggestions = [
    '1 viên x 1 lần/ngày sau ăn',
    '1 viên x 2 lần/ngày sau ăn',
    '1 viên x 3 lần/ngày sau ăn',
    'Uống khi cần theo chỉ định',
    'Nhỏ 1–2 giọt mỗi bên mắt',
    'Thoa một lớp mỏng lên vùng da',
    'Súc miệng 2 lần/ngày',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kê đơn thuốc - MedBook</title>
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <link rel="stylesheet" href="/CN/style.css?v=33">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../bacsi/includes/navbar.php'; ?>

<main class="page-shell role-page doctor-prescription-page">
    <header class="doctor-prescription-heading">
        <div>
            <p class="doctor-eyebrow">HỒ SƠ KHÁM BỆNH</p>
            <h1>Kê đơn thuốc</h1>
            <p>Ghi nhận chẩn đoán và hướng dẫn điều trị cho buổi khám.</p>
        </div>
        <a class="doctor-action-button is-outline" href="/CN/bacsi/lich-hen.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại lịch hẹn</a>
    </header>

    <?php if ($msg !== ''): ?>
        <div class="doctor-notice doctor-notice--<?= $e($msg_type ?: 'danger') ?>" role="status"><?= $e($msg) ?></div>
    <?php endif; ?>

    <div class="doctor-prescription-layout">
        <aside class="doctor-prescription-sidebar">
            <section class="doctor-form-card doctor-patient-card">
                <h2><span><i class="fa-solid fa-user" aria-hidden="true"></i></span>Bệnh nhân</h2>
                <div class="doctor-patient-profile">
                    <span class="doctor-patient-avatar" aria-hidden="true"><?= $e($initial) ?></span>
                    <strong><?= $e($patientName) ?></strong>
                </div>
                <dl class="doctor-detail-list">
                    <?php if ($age !== null): ?><div><dt>Tuổi</dt><dd><?= (int)$age ?> tuổi</dd></div><?php endif; ?>
                    <?php if (!empty($lh['gender'])): ?><div><dt>Giới tính</dt><dd><?= $e($lh['gender']) ?></dd></div><?php endif; ?>
                    <?php if (!empty($lh['phone'])): ?><div><dt>Số điện thoại</dt><dd><a href="tel:<?= $e($lh['phone']) ?>"><?= $e($lh['phone']) ?></a></dd></div><?php endif; ?>
                    <div><dt>Ngày, giờ khám</dt><dd><?= $e($appointmentDate->format('d/m/Y')) ?> · <?= $e(substr((string)$lh['gio_kham'], 0, 5)) ?></dd></div>
                    <div><dt>Hình thức</dt><dd><?= $e($visitType) ?></dd></div>
                    <div><dt>Mã lịch hẹn</dt><dd>#<?= $e($lh['ma_lichhen']) ?></dd></div>
                </dl>
            </section>

            <?php if (!empty($lh['trieu_chung'])): ?>
                <section class="doctor-form-card doctor-symptom-card">
                    <h2><span><i class="fa-solid fa-notes-medical" aria-hidden="true"></i></span>Triệu chứng</h2>
                    <p><?= nl2br($e($lh['trieu_chung'])) ?></p>
                </section>
            <?php endif; ?>

            <?php if (!empty($recent_records)): ?>
                <section class="doctor-form-card doctor-history-card">
                    <h2><span><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>3 lần khám gần nhất</h2>
                    <ul>
                        <?php foreach ($recent_records as $record): ?>
                            <li>
                                <span><?= $e(date('d/m/Y', strtotime($record['ngay_kham']))) ?> · <?= $e(substr((string)$record['gio_kham'], 0, 5)) ?></span>
                                <strong><?= $e($record['chan_doan'] ?: 'Chưa ghi nhận chẩn đoán') ?></strong>
                                <a href="/CN/bacsi/ke-don-thuoc.php?lichhen=<?= (int)$record['id'] ?>">Xem hồ sơ</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </aside>

        <form class="doctor-prescription-form" id="prescription-form" method="post" novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <section class="doctor-form-card">
                <h2><span><i class="fa-solid fa-stethoscope" aria-hidden="true"></i></span>Chẩn đoán <em>Bắt buộc</em></h2>
                <label class="doctor-field-label" for="diagnosis">Chẩn đoán của bác sĩ</label>
                <textarea id="diagnosis" name="chan_doan" rows="4" maxlength="2000" required aria-describedby="diagnosis-count diagnosis-error"><?= $e($form_data['chan_doan']) ?></textarea>
                <?php if ($fieldError('chan_doan') !== ''): ?><small class="doctor-field-error" id="diagnosis-error"><?= $e($fieldError('chan_doan')) ?></small><?php endif; ?>
                <div class="doctor-field-footer"><span>Ghi rõ tình trạng được xác định qua thăm khám.</span><span id="diagnosis-count">0/2000</span></div>
            </section>

            <section class="doctor-form-card doctor-medicine-section">
                <div class="doctor-card-heading">
                    <h2><span><i class="fa-solid fa-pills" aria-hidden="true"></i></span>Đơn thuốc</h2>
                    <strong class="doctor-medicine-count" id="medicine-count">0 loại thuốc</strong>
                </div>
                <p class="doctor-section-hint">Chỉ kê thuốc phù hợp với tình trạng và hướng dẫn của bác sĩ.</p>
                <?php if ($fieldError('thuoc_tong') !== ''): ?><p class="doctor-field-error"><?= $e($fieldError('thuoc_tong')) ?></p><?php endif; ?>
                <div class="doctor-medicine-empty" id="medicine-empty" <?= !empty($thuoc_data) ? 'hidden' : '' ?>>
                    <i class="fa-solid fa-prescription-bottle-medical" aria-hidden="true"></i>
                    <strong>Chưa kê thuốc</strong>
                    <span>Thêm thuốc hoặc chọn “Không kê đơn”.</span>
                </div>
                <div class="doctor-medicine-list" id="medicine-list">
                    <?php foreach ($thuoc_data as $index => $medicine): ?>
                        <?php
                        $nameError = $fieldError('thuoc_ten', (int)$index);
                        $doseError = $fieldError('thuoc_lieu', (int)$index);
                        $daysError = $fieldError('thuoc_ngay', (int)$index);
                        ?>
                        <article class="doctor-medicine-row" data-medicine-row>
                            <div class="doctor-medicine-row-heading"><strong>Thuốc <span data-row-number><?= (int)$index + 1 ?></span></strong><button type="button" class="doctor-remove-medicine" data-remove-medicine aria-label="Xóa thuốc <?= (int)$index + 1 ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></div>
                            <label>Tên thuốc<input name="thuoc_ten[]" value="<?= $e($medicine['ten'] ?? '') ?>" list="medicine-suggestions" placeholder="Tên thuốc" autocomplete="off" maxlength="255" data-medicine-name></label>
                            <?php if ($nameError !== ''): ?><small class="doctor-field-error" data-error-for="ten"><?= $e($nameError) ?></small><?php endif; ?>
                            <label>Liều dùng<input name="thuoc_lieu[]" value="<?= $e($medicine['lieu'] ?? '') ?>" list="dosage-suggestions" placeholder="Ví dụ: 1 viên x 2 lần/ngày sau ăn" autocomplete="off" maxlength="255" data-medicine-dose></label>
                            <?php if ($doseError !== ''): ?><small class="doctor-field-error" data-error-for="lieu"><?= $e($doseError) ?></small><?php endif; ?>
                            <label>Số ngày<input name="thuoc_ngay[]" type="number" value="<?= $e($medicine['ngay'] ?? '') ?>" min="1" max="30" placeholder="1–30" data-medicine-days></label>
                            <?php if ($daysError !== ''): ?><small class="doctor-field-error" data-error-for="ngay"><?= $e($daysError) ?></small><?php endif; ?>
                            <label class="doctor-medicine-note">Ghi chú<textarea name="thuoc_ghichu[]" rows="2" maxlength="1000" placeholder="Ghi chú thêm (nếu có)"><?= $e($medicine['ghi_chu'] ?? '') ?></textarea></label>
                            <?php if ($fieldError('thuoc_ghichu', (int)$index) !== ''): ?><small class="doctor-field-error"><?= $e($fieldError('thuoc_ghichu', (int)$index)) ?></small><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="doctor-medicine-tools">
                    <button class="doctor-text-button" type="button" id="add-medicine"><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm thuốc</button>
                    <button class="doctor-text-button" type="button" id="duplicate-medicine"><i class="fa-regular fa-copy" aria-hidden="true"></i> Nhân đôi dòng</button>
                </div>
                <label class="doctor-no-prescription"><input type="checkbox" name="khong_ke_don" value="1" <?= $no_prescription ? 'checked' : '' ?> id="no-prescription"> Không kê đơn thuốc</label>
            </section>

            <section class="doctor-form-card">
                <h2><span><i class="fa-regular fa-lightbulb" aria-hidden="true"></i></span>Lời khuyên &amp; Kết quả</h2>
                <label class="doctor-field-label" for="advice">Lời khuyên của bác sĩ</label>
                <textarea id="advice" name="loi_khuyen" rows="3" placeholder="Hướng dẫn chăm sóc, nghỉ ngơi hoặc theo dõi tại nhà..."><?= $e($form_data['loi_khuyen']) ?></textarea>
                <?php if ($fieldError('loi_khuyen') !== ''): ?><small class="doctor-field-error"><?= $e($fieldError('loi_khuyen')) ?></small><?php endif; ?>
                <label class="doctor-field-label" for="result-notes">Kết quả xét nghiệm</label>
                <textarea id="result-notes" name="ket_qua" rows="3" placeholder="Ghi nhận kết quả nếu có..."><?= $e($form_data['ket_qua']) ?></textarea>
                <?php if ($fieldError('ket_qua') !== ''): ?><small class="doctor-field-error"><?= $e($fieldError('ket_qua')) ?></small><?php endif; ?>
                <div class="doctor-follow-up-field">
                    <label class="doctor-field-label" for="follow-up-days">Tái khám sau (ngày)</label>
                    <input id="follow-up-days" type="number" name="tai_kham" min="0" max="365" value="<?= $e($form_data['tai_kham']) ?>" placeholder="Không bắt buộc">
                    <?php if ($fieldError('tai_kham') !== ''): ?><small class="doctor-field-error"><?= $e($fieldError('tai_kham')) ?></small><?php endif; ?>
                    <p id="follow-up-date"><?= $followUpPreview ? 'Ngày tái khám dự kiến: ' . $followUpPreview->format('d/m/Y') : 'Để trống nếu không cần hẹn tái khám.' ?></p>
                </div>
            </section>

            <div class="doctor-prescription-actionbar">
                <a class="doctor-action-button is-outline" href="/CN/bacsi/lich-hen.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
                <button class="doctor-action-button is-outline" type="button" id="preview-prescription"><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem trước</button>
                <button class="doctor-action-button is-primary doctor-save-button" type="submit" id="save-prescription"><i class="fa-regular fa-floppy-disk" aria-hidden="true"></i><span>Lưu đơn thuốc</span><span class="doctor-save-spinner" aria-hidden="true"></span></button>
            </div>
        </form>
    </div>
</main>

<datalist id="medicine-suggestions">
    <?php foreach ($medicationSuggestions as $suggestion): ?><option value="<?= $e($suggestion) ?>"><?php endforeach; ?>
</datalist>
<datalist id="dosage-suggestions">
    <?php foreach ($dosageSuggestions as $suggestion): ?><option value="<?= $e($suggestion) ?>"><?php endforeach; ?>
</datalist>

<template id="medicine-template">
    <article class="doctor-medicine-row" data-medicine-row>
        <div class="doctor-medicine-row-heading"><strong>Thuốc <span data-row-number></span></strong><button type="button" class="doctor-remove-medicine" data-remove-medicine aria-label="Xóa dòng thuốc"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></div>
        <label>Tên thuốc<input name="thuoc_ten[]" list="medicine-suggestions" placeholder="Tên thuốc" autocomplete="off" maxlength="255" data-medicine-name></label>
        <label>Liều dùng<input name="thuoc_lieu[]" list="dosage-suggestions" placeholder="Ví dụ: 1 viên x 2 lần/ngày sau ăn" autocomplete="off" maxlength="255" data-medicine-dose></label>
        <label>Số ngày<input name="thuoc_ngay[]" type="number" min="1" max="30" placeholder="1–30" data-medicine-days></label>
        <label class="doctor-medicine-note">Ghi chú<textarea name="thuoc_ghichu[]" rows="2" maxlength="1000" placeholder="Ghi chú thêm (nếu có)"></textarea></label>
    </article>
</template>

<div class="doctor-preview-modal" id="prescription-preview" hidden>
    <div class="doctor-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <button class="doctor-cancel-close" type="button" data-preview-close aria-label="Đóng bản xem trước"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        <h2 id="preview-title">Xem trước đơn thuốc</h2>
        <p><strong>Bệnh nhân:</strong> <?= $e($patientName) ?> · <strong>Mã lịch:</strong> #<?= $e($lh['ma_lichhen']) ?></p>
        <h3>Chẩn đoán</h3><p id="preview-diagnosis"></p>
        <h3>Thuốc</h3><div id="preview-medicines"></div>
        <h3>Lời khuyên</h3><p id="preview-advice"></p>
        <button class="doctor-action-button is-primary" type="button" data-preview-close>Đóng xem trước</button>
    </div>
</div>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>
<script>
(() => {
    const form = document.getElementById('prescription-form');
    const list = document.getElementById('medicine-list');
    const empty = document.getElementById('medicine-empty');
    const count = document.getElementById('medicine-count');
    const noPrescription = document.getElementById('no-prescription');
    const diagnosis = document.getElementById('diagnosis');
    const countOutput = document.getElementById('diagnosis-count');
    const followUp = document.getElementById('follow-up-days');
    let dirty = false;

    const refreshRows = () => {
        const rows = [...list.querySelectorAll('[data-medicine-row]')];
        rows.forEach((row, index) => {
            row.querySelector('[data-row-number]').textContent = String(index + 1);
            const remove = row.querySelector('[data-remove-medicine]');
            remove.setAttribute('aria-label', `Xóa thuốc ${index + 1}`);
        });
        count.textContent = `${noPrescription.checked ? 0 : rows.length} loại thuốc`;
        empty.hidden = rows.length > 0;
        list.hidden = noPrescription.checked || rows.length === 0;
        empty.hidden = noPrescription.checked || rows.length > 0;
        document.querySelectorAll('.doctor-medicine-tools').forEach((tools) => {
            tools.hidden = noPrescription.checked;
        });
    };
    const addRow = (values = null) => {
        const template = document.getElementById('medicine-template');
        const row = template.content.firstElementChild.cloneNode(true);
        if (values) {
            row.querySelector('[data-medicine-name]').value = values.ten || '';
            row.querySelector('[data-medicine-dose]').value = values.lieu || '';
            row.querySelector('[data-medicine-days]').value = values.ngay || '';
            row.querySelector('textarea').value = values.ghi_chu || '';
        }
        list.appendChild(row);
        noPrescription.checked = false;
        refreshRows();
        row.querySelector('[data-medicine-name]').focus();
    };

    document.getElementById('add-medicine').addEventListener('click', () => addRow());
    document.getElementById('duplicate-medicine').addEventListener('click', () => {
        const last = list.querySelector('[data-medicine-row]:last-child');
        if (!last) return addRow();
        addRow({
            ten: last.querySelector('[data-medicine-name]').value,
            lieu: last.querySelector('[data-medicine-dose]').value,
            ngay: last.querySelector('[data-medicine-days]').value,
            ghi_chu: last.querySelector('textarea').value
        });
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-medicine]');
        if (!button) return;
        const row = button.closest('[data-medicine-row]');
        const hasValue = [...row.querySelectorAll('input, textarea')].some((field) => field.value.trim() !== '');
        if (hasValue && !window.confirm('Xóa dòng thuốc đã nhập?')) return;
        row.remove();
        refreshRows();
        dirty = true;
    });
    noPrescription.addEventListener('change', () => {
        refreshRows();
        dirty = true;
    });
    const updateDiagnosisCount = () => {
        countOutput.textContent = `${diagnosis.value.length}/2000`;
    };
    diagnosis.addEventListener('input', updateDiagnosisCount);
    updateDiagnosisCount();

    const updateFollowUp = () => {
        const output = document.getElementById('follow-up-date');
        const days = Number.parseInt(followUp.value, 10);
        if (followUp.value === '' || !Number.isInteger(days) || days < 0 || days > 365) {
            output.textContent = 'Để trống nếu không cần hẹn tái khám.';
            return;
        }
        const date = new Date(<?= json_encode($appointmentDate->format('Y-m-d')) ?> + 'T12:00:00');
        date.setDate(date.getDate() + days);
        output.textContent = `Ngày tái khám dự kiến: ${date.toLocaleDateString('vi-VN')}`;
    };
    followUp.addEventListener('input', updateFollowUp);

    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    window.addEventListener('beforeunload', (event) => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
    form.addEventListener('submit', (event) => {
        const rows = [...list.querySelectorAll('[data-medicine-row]')];
        if (!diagnosis.value.trim()) {
            event.preventDefault();
            diagnosis.focus();
            diagnosis.setCustomValidity('Vui lòng nhập chẩn đoán.');
            diagnosis.reportValidity();
            return;
        }
        diagnosis.setCustomValidity('');
        rows.forEach((row) => {
            row.querySelectorAll('input, textarea').forEach((field) => field.setCustomValidity(''));
            row.querySelectorAll('[data-client-error]').forEach((error) => error.remove());
        });
        const showFieldError = (field, message) => {
            field.setCustomValidity(message);
            const error = document.createElement('small');
            error.className = 'doctor-field-error';
            error.dataset.clientError = 'true';
            error.textContent = message;
            field.closest('label').after(error);
        };
        const names = new Set();
        let invalid = null;
        if (!noPrescription.checked) rows.forEach((row) => {
            const name = row.querySelector('[data-medicine-name]');
            const dose = row.querySelector('[data-medicine-dose]');
            const days = row.querySelector('[data-medicine-days]');
            const anyValue = [name, dose, days, row.querySelector('textarea')].some((field) => field.value.trim() !== '');
            if (!anyValue) return;
            const normalized = name.value.trim().toLocaleLowerCase('vi');
            if (!name.value.trim()) {
                showFieldError(name, 'Nhập tên thuốc.');
                invalid = invalid || name;
            } else if (names.has(normalized)) {
                showFieldError(name, 'Tên thuốc bị trùng trong đơn.');
                invalid = invalid || name;
            }
            if (!dose.value.trim()) {
                showFieldError(dose, 'Nhập liều dùng.');
                invalid = invalid || dose;
            }
            if (!/^\d+$/.test(days.value) || Number(days.value) < 1 || Number(days.value) > 30) {
                showFieldError(days, 'Số ngày phải từ 1 đến 30.');
                invalid = invalid || days;
            }
            if (normalized) names.add(normalized);
        });
        if (invalid) {
            event.preventDefault();
            invalid.focus();
            invalid.reportValidity();
            return;
        }
        dirty = false;
        const saveButton = document.getElementById('save-prescription');
        saveButton.disabled = true;
        saveButton.classList.add('is-saving');
    });

    const preview = document.getElementById('prescription-preview');
    const previewMedicines = document.getElementById('preview-medicines');
    const closePreview = () => { preview.hidden = true; };
    document.getElementById('preview-prescription').addEventListener('click', () => {
        document.getElementById('preview-diagnosis').textContent = diagnosis.value || 'Chưa nhập chẩn đoán.';
        document.getElementById('preview-advice').textContent = document.getElementById('advice').value || 'Chưa có lời khuyên.';
        previewMedicines.replaceChildren();
        const rows = [...list.querySelectorAll('[data-medicine-row]')];
        if (!rows.length || noPrescription.checked) {
            previewMedicines.textContent = 'Không kê đơn thuốc.';
        } else {
            rows.forEach((row) => {
                const name = row.querySelector('[data-medicine-name]').value.trim();
                if (!name) return;
                const item = document.createElement('p');
                item.textContent = `${name} — ${row.querySelector('[data-medicine-dose]').value}; ${row.querySelector('[data-medicine-days]').value} ngày`;
                previewMedicines.appendChild(item);
            });
        }
        preview.hidden = false;
        preview.querySelector('[data-preview-close]').focus();
    });
    document.querySelectorAll('[data-preview-close]').forEach((button) => button.addEventListener('click', closePreview));
    preview.addEventListener('click', (event) => { if (event.target === preview) closePreview(); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !preview.hidden) closePreview();
    });
    refreshRows();
})();
</script>
</body>
</html>
