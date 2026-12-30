<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đặt lịch khám - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=33" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="page-shell booking-page">
    <a href="tim-bac-si.php" class="booking-back-link">
        Quay lại danh sách bác sĩ
    </a>

    <div class="page-heading">
        <div>
            <h2 class="page-title">Đặt lịch khám</h2>
            <p class="page-subtitle">Chọn lịch phù hợp và hoàn tất thông tin để gửi yêu cầu khám đến bác sĩ.</p>
        </div>
        <p class="booking-required-note">Các trường có dấu * là bắt buộc.</p>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type ?>">
        <i class="fa fa-circle-exclamation"></i> <?= $msg ?>
    </div>
    <?php endif; ?>

    <div class="row g-4 booking-layout">
        <!-- Thông tin bác sĩ -->
        <div class="col-md-4 booking-doctor">
            <section class="card booking-doctor-card">
                <div class="card-body">
                    <p class="booking-doctor-eyebrow">BÁC SĨ ĐÃ CHỌN</p>
                    <h3><?= htmlspecialchars($bs_data['fullname']) ?></h3>
                    <div class="booking-doctor-credentials">
                        <span><?= htmlspecialchars($bs_data['hoc_vi'] ?? '') ?></span>
                        <span class="badge-verified"><i class="fa fa-circle-check"></i> Đã xác thực</span>
                    </div>

                    <div class="booking-doctor-details">
                        <div><i class="fa fa-eye"></i><span>Chuyên khoa <?= htmlspecialchars($bs_data['ten_chuyenkhoa'] ?? '') ?></span></div>
                        <div><i class="fa fa-hospital"></i><span><?= htmlspecialchars($bs_data['noi_cong_tac'] ?? '') ?></span></div>
                        <div><i class="fa fa-briefcase"></i><span><?= (int)($bs_data['kinh_nghiem'] ?? 0) ?> năm kinh nghiệm</span></div>
                    </div>

                    <div class="booking-fee-card">
                        <span>Phí khám / lượt</span>
                        <strong><?= number_format($bs_data['gia_kham'], 0, ',', '.') ?>đ</strong>
                    </div>

                </div>
            </section>

            <section class="card booking-summary-card">
                <div class="card-body">
                    <h3>Tóm tắt lịch hẹn</h3>
                    <div class="booking-summary-row">
                        <span>Ngày khám</span>
                        <strong id="booking-summary-date"><?= htmlspecialchars($booking_date_label) ?></strong>
                    </div>
                    <div class="booking-summary-row">
                        <span>Giờ khám</span>
                        <strong id="booking-summary-time"><?= htmlspecialchars($booking_time_label) ?></strong>
                    </div>
                    <div class="booking-summary-row">
                        <span>Hình thức</span>
                        <strong id="booking-summary-mode"><?= $booking_visit_type === 'truc_tuyen' ? 'Tư vấn Video' : 'Tại phòng khám' ?></strong>
                    </div>
                    <div class="booking-summary-fee">
                        <strong>Phí khám</strong>
                        <b><?= number_format($bs_data['gia_kham'], 0, ',', '.') ?>đ</b>
                    </div>
                </div>
            </section>

            <section class="booking-payment-note">
                <i class="fa fa-circle-info" aria-hidden="true"></i>
                <div>
                    <h3>Lưu ý thanh toán</h3>
                    <p>Tư vấn video cần thanh toán ngay. Khám tại phòng có thể thanh toán ngay hoặc khi đến khám.</p>
                </div>
            </section>

            <section class="booking-contact-card">
                <i class="fa fa-phone" aria-hidden="true"></i>
                <div>
                    <span>Hỗ trợ đặt lịch</span>
                    <a href="tel:02943855246">(0294) 3855246</a>
                </div>
            </section>
        </div>

        <!-- Form đặt lịch -->
        <div class="col-md-8 booking-form">
            <form method="POST" action="">
                <section class="card booking-step booking-step--schedule">
                    <div class="booking-step-heading">
                        <span class="booking-step-number">1</span>
                        <h3>Thời gian &amp; hình thức khám</h3>
                    </div>
                    <div class="booking-step-body">
                        <div class="booking-schedule-selection">
                            <div class="booking-date-picker">
                                <span class="form-label">Ngày khám *</span>
                                <div class="booking-date-options" id="booking-date-options" role="group" aria-label="Chọn ngày khám"></div>
                                <label class="booking-custom-date-field" id="booking-custom-date-field" for="booking-custom-date" hidden>
                                    Chọn ngày khác
                                </label>
                                <input type="date" class="form-control booking-custom-date" id="booking-custom-date"
                                       min="<?= date('Y-m-d') ?>" hidden>
                                <input type="hidden" id="booking-date" name="ngay_kham"
                                       value="<?= htmlspecialchars($booking_date_value, ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="booking-time-picker">
                                <span class="form-label">Giờ khám *</span>
                                <p class="booking-shift-instruction">Mỗi lượt khám kéo dài 30 phút. Chọn giờ bắt đầu trong ca bác sĩ đã thiết lập.</p>
                                <div class="booking-time-slots" id="booking-time-slots" aria-live="polite">
                                    <p class="booking-slots-message">Chọn ngày khám để xem khung giờ bác sĩ còn trống.</p>
                                </div>
                                <input type="hidden" id="booking-time" name="gio_kham" value="">
                            </div>

                            <div class="booking-date-guidance">
                                <i class="fa fa-circle-info" aria-hidden="true"></i>
                                <span id="booking-date-guidance-text">
                                    <?= $booking_has_date ? 'Ngày ' . htmlspecialchars($booking_date_label) . ' là ' . htmlspecialchars($booking_weekday_label) . '. ' : '' ?>
                                    Chỉ hiển thị giờ bác sĩ đã đăng ký và còn chỗ.
                                </span>
                            </div>

                            <div>
                                <label class="form-label">Hình thức khám *</label>
                                <div class="row g-3 booking-visit-options">
                                    <div class="col-sm-6">
                                        <label class="loai-option">
                                            <input type="radio" name="loai_kham" value="tai_phong" <?= $booking_visit_type === 'tai_phong' ? 'checked' : '' ?>>
                                            <i class="fa fa-hospital booking-visit-icon" aria-hidden="true"></i>
                                            <span class="booking-visit-copy">
                                                <strong>Tại phòng khám</strong>
                                                <small>Khám trực tiếp tại bệnh viện</small>
                                            </span>
                                            <i class="fa fa-circle-check booking-visit-check" aria-hidden="true"></i>
                                        </label>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="loai-option">
                                            <input type="radio" name="loai_kham" value="truc_tuyen" <?= $booking_visit_type === 'truc_tuyen' ? 'checked' : '' ?>>
                                            <i class="fa fa-video booking-visit-icon" aria-hidden="true"></i>
                                            <span class="booking-visit-copy">
                                                <strong>Tư vấn Video</strong>
                                                <small>Gọi video trực tuyến với bác sĩ</small>
                                            </span>
                                            <i class="fa fa-circle-check booking-visit-check" aria-hidden="true"></i>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card booking-step booking-step--payment" id="payment-choice" <?= $booking_visit_type === 'truc_tuyen' ? 'style="display:none;"' : '' ?>>
                    <div class="booking-step-heading">
                        <span class="booking-step-number">2</span>
                        <h3>Thời điểm thanh toán *</h3>
                    </div>
                    <div class="booking-payment-options">
                        <label class="booking-payment-option">
                            <input type="radio" name="thoi_diem_thanh_toan" value="ngay" <?= $thoi_diem_thanh_toan === 'ngay' ? 'checked' : '' ?>>
                            <i class="fa fa-circle-check booking-payment-check" aria-hidden="true"></i>
                            <span>
                                <strong>Thanh toán ngay</strong>
                                <small>Chuyển khoản trước khi khám</small>
                            </span>
                        </label>
                        <label class="booking-payment-option" id="pay-at-clinic-option">
                            <input type="radio" name="thoi_diem_thanh_toan" value="tai_phong" <?= $thoi_diem_thanh_toan === 'tai_phong' ? 'checked' : '' ?>>
                            <i class="fa fa-circle-check booking-payment-check" aria-hidden="true"></i>
                            <span>
                                <strong>Thanh toán khi khám</strong>
                                <small>Thanh toán tại phòng khám</small>
                            </span>
                        </label>
                    </div>
                </section>

                <div class="booking-video-payment-note" id="video-payment-note" <?= $booking_visit_type === 'truc_tuyen' ? '' : 'style="display:none;"' ?>>
                    <i class="fa fa-circle-info" aria-hidden="true"></i>
                    <span>Tư vấn video yêu cầu thanh toán ngay bằng chuyển khoản.</span>
                </div>

                <section class="card booking-step booking-step--details">
                    <div class="booking-step-heading">
                        <span class="booking-step-number">3</span>
                        <h3>Thông tin cho bác sĩ</h3>
                    </div>
                    <div class="booking-details-fields">
                        <label class="form-label" for="booking-symptoms">Triệu chứng / Lý do khám</label>
                        <textarea class="form-control booking-symptoms" id="booking-symptoms" name="trieu_chung" rows="3" placeholder="Mô tả triệu chứng, lý do muốn khám..."><?= htmlspecialchars($booking_symptoms) ?></textarea>
                        <div class="booking-note-label">
                            <label class="form-label" for="booking-note">Ghi chú thêm</label>
                            <span>Không bắt buộc</span>
                        </div>
                        <textarea class="form-control booking-extra-note" id="booking-note" name="ghi_chu" rows="2" placeholder="Ghi chú thêm nếu có..."><?= htmlspecialchars($booking_notes) ?></textarea>
                    </div>
                </section>

                <div class="booking-submit-wrap">
                    <button type="submit" class="booking-submit" disabled>
                        <strong id="booking-submit-label"><?= $thoi_diem_thanh_toan === 'ngay' ? 'Xác nhận đặt lịch và thanh toán' : 'Xác nhận đặt lịch' ?></strong>
                    </button>
                    <p class="booking-submit-help">Chọn ngày phù hợp và giờ khám để tiếp tục.</p>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>

<script>
const paymentChoice = document.getElementById('payment-choice');
const videoPaymentNote = document.getElementById('video-payment-note');
const payAtClinicOption = document.getElementById('pay-at-clinic-option');
const bookingDate = document.getElementById('booking-date');
const bookingTime = document.getElementById('booking-time');
const dateOptions = document.getElementById('booking-date-options');
const customDate = document.getElementById('booking-custom-date');
const customDateField = document.getElementById('booking-custom-date-field');
const timeSlots = document.getElementById('booking-time-slots');
const summaryDate = document.getElementById('booking-summary-date');
const summaryTime = document.getElementById('booking-summary-time');
const summaryMode = document.getElementById('booking-summary-mode');
const dateGuidance = document.getElementById('booking-date-guidance-text');
const bookingSubmit = document.querySelector('.booking-submit');
const bookingSubmitLabel = document.getElementById('booking-submit-label');
const weekdayNames = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
const scheduledWeekdays = <?= json_encode($scheduled_weekdays, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const initialDate = <?= json_encode($booking_date_value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const initialTime = <?= json_encode($booking_time_value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const doctorId = <?= (int)$id_bacsi ?>;
const initialVisitType = document.querySelector('input[name="loai_kham"]:checked');
let slotsRequest = null;
let scheduleWasChanged = false;

const visitType = () => document.querySelector('input[name="loai_kham"]:checked').value;
const dateKey = date => {
    const weekday = date.getDay();
    return weekday === 0 ? 'CN' : String(weekday + 1);
};
const formatDate = dateValue => {
    const [year, month, day] = dateValue.split('-');
    return { day, month, date: new Date(Number(year), Number(month) - 1, Number(day)) };
};

function updateVisitOptionStyles() {
    document.querySelectorAll('.loai-option').forEach(label => {
        label.classList.toggle('is-selected', label.querySelector('input').checked);
    });
}

function updateBookingSummary() {
    if (bookingDate.value) {
        const { day, month, date } = formatDate(bookingDate.value);
        summaryDate.textContent = `${day}/${month}/${date.getFullYear()}`;
        dateGuidance.textContent = `Ngày ${day}/${month}/${date.getFullYear()} là ${weekdayNames[date.getDay()]}. Chỉ hiển thị giờ bác sĩ đã đăng ký và còn chỗ.`;
    } else {
        summaryDate.textContent = 'Chưa chọn';
        dateGuidance.textContent = 'Vui lòng chọn ngày khám để xem lịch bác sĩ.';
    }

    summaryTime.textContent = bookingTime.dataset.label || 'Chưa chọn';
    const canSubmit = Boolean(bookingDate.value && bookingTime.value);
    bookingSubmit.classList.toggle('is-ready', canSubmit);
    bookingSubmit.disabled = !canSubmit;
}

function renderDateOptions() {
    const type = visitType();
    const candidates = [];
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    for (let offset = 0; offset < 60 && candidates.length < 3; offset++) {
        const date = new Date(today);
        date.setDate(today.getDate() + offset);
        const dateValue = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        if ((scheduledWeekdays[dateKey(date)] || []).includes(type)) {
            candidates.push(dateValue);
        }
    }

    if (bookingDate.value && !candidates.includes(bookingDate.value)) {
        candidates.unshift(bookingDate.value);
    }

    dateOptions.replaceChildren();
    candidates.forEach(dateValue => {
        const { day, month, date } = formatDate(dateValue);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'booking-date-option';
        button.dataset.date = dateValue;
        button.classList.toggle('is-selected', bookingDate.value === dateValue);
        button.setAttribute('aria-pressed', bookingDate.value === dateValue ? 'true' : 'false');
        button.innerHTML = `<span class="booking-date-option-weekday">${weekdayNames[date.getDay()]}</span><strong>${day}</strong><span class="booking-date-option-month">Tháng ${month}</span>`;
        button.addEventListener('click', () => selectDate(dateValue));
        dateOptions.appendChild(button);
    });

    const otherDate = document.createElement('button');
    otherDate.type = 'button';
    otherDate.className = 'booking-date-option booking-date-option--other';
    otherDate.textContent = 'Ngày khác';
    otherDate.addEventListener('click', () => {
        customDate.hidden = false;
        customDateField.hidden = false;
        customDate.focus();
        if (customDate.value) {
            selectDate(customDate.value);
        }
    });
    dateOptions.appendChild(otherDate);
}

function selectDate(dateValue) {
    scheduleWasChanged = true;
    bookingDate.value = dateValue;
    customDate.value = dateValue;
    renderDateOptions();
    bookingTime.value = '';
    delete bookingTime.dataset.label;
    updateBookingSummary();
    loadAvailableSlots();
}

function renderShifts(shifts) {
    timeSlots.replaceChildren();
    if (!shifts.length) {
        const emptyMessage = document.createElement('p');
        emptyMessage.className = 'booking-slots-message';
        emptyMessage.textContent = 'Bác sĩ chưa thiết lập ca khám phù hợp trong ngày này.';
        timeSlots.appendChild(emptyMessage);
        return;
    }

    const allSlots = shifts.reduce((all, shift) => all.concat(shift.slots || []), []);
    const restoreSlot = !scheduleWasChanged && initialDate === bookingDate.value
        ? allSlots.find(slot => slot.time === initialTime && slot.available)
        : null;
    if (restoreSlot) {
        bookingTime.value = restoreSlot.time;
        bookingTime.dataset.label = restoreSlot.label;
    }

    shifts.forEach(shift => {
        const section = document.createElement('section');
        section.className = 'booking-shift-card';
        const heading = document.createElement('div');
        heading.className = 'booking-shift-heading';
        const title = document.createElement('h4');
        title.textContent = `Ca ${shift.start} – ${shift.end}`;
        const availableCount = (shift.slots || []).filter(slot => slot.available).length;
        const count = document.createElement('span');
        count.textContent = `${availableCount}/${(shift.slots || []).length} giờ còn trống`;
        const list = document.createElement('div');
        list.className = 'booking-slot-list';

        (shift.slots || []).forEach(slot => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking-time-option';
            button.textContent = slot.label;
            button.setAttribute('aria-pressed', bookingTime.value === slot.time ? 'true' : 'false');
            button.disabled = !slot.available;
            if (!slot.available) {
                button.classList.add('is-unavailable');
                button.title = slot.reason;
            } else {
                button.classList.toggle('is-selected', bookingTime.value === slot.time);
                button.addEventListener('click', () => {
                    scheduleWasChanged = true;
                    bookingTime.value = slot.time;
                    bookingTime.dataset.label = slot.label;
                    timeSlots.querySelectorAll('.booking-time-option').forEach(option => {
                        option.classList.toggle('is-selected', option === button);
                        option.setAttribute('aria-pressed', option === button ? 'true' : 'false');
                    });
                    updateBookingSummary();
                });
            }
            list.appendChild(button);
        });

        heading.append(title, count);
        section.append(heading, list);
        timeSlots.appendChild(section);
    });
}

async function loadAvailableSlots() {
    if (slotsRequest) slotsRequest.abort();
    bookingTime.value = '';
    delete bookingTime.dataset.label;
    updateBookingSummary();

    if (!bookingDate.value) {
        timeSlots.innerHTML = '<p class="booking-slots-message">Chọn ngày khám để xem khung giờ bác sĩ còn trống.</p>';
        return;
    }

    slotsRequest = new AbortController();
    timeSlots.innerHTML = '<p class="booking-slots-message"><span class="patient-loading-spinner" aria-hidden="true"></span>Đang tải khung giờ...</p>';
    try {
        const params = new URLSearchParams({
            bacsi: String(doctorId),
            ngay: bookingDate.value,
            loai: visitType()
        });
        const response = await fetch(`api/booking-slots.php?${params}`, {
            headers: { Accept: 'application/json' },
            signal: slotsRequest.signal
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Không thể tải khung giờ.');
        renderShifts(data.shifts || []);
        updateBookingSummary();
    } catch (error) {
        if (error.name === 'AbortError') return;
        timeSlots.innerHTML = '';
        const errorMessage = document.createElement('p');
        errorMessage.className = 'booking-slots-message booking-slots-message--error';
        errorMessage.textContent = error.message || 'Không thể tải khung giờ. Vui lòng thử lại.';
        timeSlots.appendChild(errorMessage);
    }
}

function updateSubmitLabel() {
    const selectedPayment = document.querySelector('input[name="thoi_diem_thanh_toan"]:checked');
    const payNow = selectedPayment && selectedPayment.value === 'ngay';
    bookingSubmitLabel.textContent = payNow
        ? 'Xác nhận đặt lịch và thanh toán'
        : 'Xác nhận đặt lịch';
}

document.querySelectorAll('input[name="loai_kham"]').forEach(input => {
    input.addEventListener('change', () => {
        const isVideo = input.value === 'truc_tuyen' && input.checked;
        paymentChoice.style.display = isVideo ? 'none' : '';
        videoPaymentNote.style.display = isVideo ? '' : 'none';
        payAtClinicOption.querySelector('input').disabled = isVideo;
        if (isVideo) {
            document.querySelector('input[name="thoi_diem_thanh_toan"][value="ngay"]').checked = true;
        }
        summaryMode.textContent = isVideo ? 'Tư vấn Video' : 'Tại phòng khám';
        updateVisitOptionStyles();
        renderDateOptions();
        selectDate(bookingDate.value);
        updateSubmitLabel();
    });
});

document.querySelectorAll('input[name="thoi_diem_thanh_toan"]').forEach(input => {
    input.addEventListener('change', updateSubmitLabel);
});

customDate.addEventListener('change', () => {
    if (customDate.value) selectDate(customDate.value);
});

bookingDate.form.addEventListener('submit', event => {
    if (!bookingDate.value || !bookingTime.value) {
        event.preventDefault();
        timeSlots.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});

if (initialVisitType && initialVisitType.value === 'truc_tuyen') {
    payAtClinicOption.querySelector('input').disabled = true;
}
renderDateOptions();
if (bookingDate.value) {
    customDate.value = bookingDate.value;
    if (!Array.from(dateOptions.children).some(option => option.dataset.date === bookingDate.value)) {
        customDate.hidden = false;
        customDateField.hidden = false;
    }
}
loadAvailableSlots();
updateBookingSummary();
updateVisitOptionStyles();
updateSubmitLabel();
</script>
</body>
</html>
