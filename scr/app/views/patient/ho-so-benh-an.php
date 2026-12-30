<?php
$hoso_list = is_array($hoso_list ?? null) ? $hoso_list : [];
$record_stats = is_array($record_stats ?? null)
    ? $record_stats
    : ['total' => count($hoso_list), 'specialties' => 0, 'latest_visit' => null];
$patient = is_array($patient ?? null) ? $patient : [];
$escapeRecord = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$getRecordQuery = static function (string $key): string {
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$recordDateTimestamp = static function (array $record): int {
    $date = trim((string)($record['ngay_kham'] ?? ''));
    $time = trim((string)($record['gio_kham'] ?? '00:00:00'));
    $timestamp = strtotime($date . ' ' . $time);
    return $timestamp === false ? 0 : $timestamp;
};
$recordComparator = static function (array $left, array $right, string $direction) use ($recordDateTimestamp): int {
    $dateComparison = $recordDateTimestamp($right) <=> $recordDateTimestamp($left);
    if ($direction === 'oldest') {
        $dateComparison *= -1;
    }
    if ($dateComparison !== 0) {
        return $dateComparison;
    }

    $leftId = (int)($left['id_lichhen'] ?? 0);
    $rightId = (int)($right['id_lichhen'] ?? 0);
    return $direction === 'oldest' ? $leftId <=> $rightId : $rightId <=> $leftId;
};

$specialtyOptions = [];
$yearOptions = [];
foreach ($hoso_list as $record) {
    $specialtyName = trim((string)($record['ten_chuyenkhoa'] ?? ''));
    if ($specialtyName !== '') {
        $specialtyOptions[$specialtyName] = $specialtyName;
    }

    $visitYear = substr((string)($record['ngay_kham'] ?? ''), 0, 4);
    if (preg_match('/^\d{4}$/', $visitYear)) {
        $yearOptions[$visitYear] = (int)$visitYear;
    }
}
natcasesort($specialtyOptions);
$specialtyOptions = array_values($specialtyOptions);
rsort($yearOptions, SORT_NUMERIC);
$yearOptions = array_values($yearOptions);

$recordSearch = $getRecordQuery('q');
$recordSearch = function_exists('mb_substr')
    ? mb_substr($recordSearch, 0, 100, 'UTF-8')
    : substr($recordSearch, 0, 100);
$selectedSpecialty = $getRecordQuery('specialty');
if (!in_array($selectedSpecialty, $specialtyOptions, true)) {
    $selectedSpecialty = '';
}
$selectedYear = $getRecordQuery('year');
if (!in_array($selectedYear, array_map('strval', $yearOptions), true)) {
    $selectedYear = '';
}
$recordSort = $getRecordQuery('sort');
if (!in_array($recordSort, ['newest', 'oldest'], true)) {
    $recordSort = 'newest';
}

$allRecords = $hoso_list;
usort($allRecords, static function (array $left, array $right) use ($recordComparator): int {
    return $recordComparator($left, $right, 'newest');
});
$latestRecord = $allRecords[0] ?? null;

$filteredRecords = array_values(array_filter($hoso_list, static function (array $record) use ($recordSearch, $selectedSpecialty, $selectedYear): bool {
    if ($selectedSpecialty !== '' && (string)($record['ten_chuyenkhoa'] ?? '') !== $selectedSpecialty) {
        return false;
    }
    if ($selectedYear !== '' && substr((string)($record['ngay_kham'] ?? ''), 0, 4) !== $selectedYear) {
        return false;
    }
    if ($recordSearch === '') {
        return true;
    }

    $haystack = implode(' ', [
        (string)($record['ten_bacsi'] ?? ''),
        (string)($record['ten_chuyenkhoa'] ?? ''),
        (string)($record['chan_doan'] ?? ''),
    ]);
    return function_exists('mb_stripos')
        ? mb_stripos($haystack, $recordSearch, 0, 'UTF-8') !== false
        : stripos($haystack, $recordSearch) !== false;
}));
usort($filteredRecords, static function (array $left, array $right) use ($recordComparator, $recordSort): int {
    return $recordComparator($left, $right, $recordSort);
});

$recordsPerPage = 5;
$filteredRecordCount = count($filteredRecords);
$recordPageCount = max(1, (int)ceil($filteredRecordCount / $recordsPerPage));
$pageValue = $getRecordQuery('page');
$requestedPage = preg_match('/^[1-9]\d*$/', $pageValue) ? (int)$pageValue : 1;
$currentPage = min($requestedPage, $recordPageCount);
$visibleRecords = array_slice($filteredRecords, ($currentPage - 1) * $recordsPerPage, $recordsPerPage);
$rangeStart = $filteredRecordCount > 0 ? (($currentPage - 1) * $recordsPerPage) + 1 : 0;
$rangeEnd = min($currentPage * $recordsPerPage, $filteredRecordCount);
$groupedVisibleRecords = [];
foreach ($visibleRecords as $record) {
    $timestamp = $recordDateTimestamp($record);
    $monthKey = $timestamp > 0 ? date('m/Y', $timestamp) : 'unknown';
    $groupedVisibleRecords[$monthKey][] = $record;
}
$recordPageParams = array_filter([
    'q' => $recordSearch,
    'specialty' => $selectedSpecialty,
    'year' => $selectedYear,
    'sort' => $recordSort,
], static function (string $value): bool {
    return $value !== '';
});
$recordPageUrl = static function (int $page) use ($recordPageParams): string {
    return 'ho-so-benh-an.php?' . http_build_query($recordPageParams + ['page' => $page]);
};

$patientAge = null;
if (!empty($patient['ngaysinh'])) {
    $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$patient['ngaysinh']);
    $today = new DateTimeImmutable('today');
    if ($birthDate instanceof DateTimeImmutable && $birthDate <= $today) {
        $patientAge = $birthDate->diff($today)->y;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hồ sơ bệnh án - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=37" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="page-shell patient-records-page<?= $detail ? ' record-detail-page' : '' ?>">

    <?php if ($detail): ?>
    <?php
    $appointmentTimestamp = strtotime((string)($detail['ngay_kham'] ?? '') . ' ' . (string)($detail['gio_kham'] ?? ''));
    $appointmentDate = $appointmentTimestamp !== false ? date('d/m/Y', $appointmentTimestamp) : '—';
    $appointmentTime = $appointmentTimestamp !== false ? date('H:i', $appointmentTimestamp) : '—';
    $consultationType = strtolower((string)($detail['loai_kham'] ?? ''));
    $isVideoConsultation = in_array($consultationType, ['truc_tuyen', 'video', 'online'], true)
        || strpos($consultationType, 'video') !== false;
    $doctorName = trim((string)($detail['ten_bacsi'] ?? 'Bác sĩ'));
    $doctorInitial = function_exists('mb_substr')
        ? mb_substr($doctorName !== '' ? $doctorName : 'B', 0, 1, 'UTF-8')
        : substr($doctorName !== '' ? $doctorName : 'B', 0, 1);
    $patientName = trim((string)($patient['fullname'] ?? ($_SESSION['fullname'] ?? '')));
    $patientBirthDate = !empty($patient['ngaysinh'])
        ? DateTimeImmutable::createFromFormat('!Y-m-d', (string)$patient['ngaysinh'])
        : false;
    $patientAge = $patientBirthDate instanceof DateTimeImmutable && $patientBirthDate <= new DateTimeImmutable('today')
        ? $patientBirthDate->diff(new DateTimeImmutable('today'))->y
        : null;
    $prescriptions = json_decode((string)($detail['don_thuoc'] ?? ''), true);
    $prescriptions = is_array($prescriptions) ? $prescriptions : [];
    $followUpDays = max(0, (int)($detail['tai_kham_sau'] ?? 0));
    $followUpDate = $appointmentTimestamp !== false && $followUpDays > 0
        ? (new DateTimeImmutable(date('Y-m-d', $appointmentTimestamp)))->modify('+' . $followUpDays . ' days')
        : null;
    $doctorId = (int)($detail['id_bacsi'] ?? 0);
    $feeAvailable = isset($detail['phi_kham']) && is_numeric($detail['phi_kham']);
    ?>
    <div class="record-detail-print-heading" aria-hidden="true">
        <img src="/CN/public/images/logo.svg" alt="MedBook">
        <div>
            <strong>Hồ sơ bệnh án điện tử</strong>
            <span>In ngày <?= date('d/m/Y') ?></span>
        </div>
    </div>

    <div class="record-detail-toolbar no-print">
        <a href="ho-so-benh-an.php" class="record-detail-back">
            <i class="fa fa-arrow-left" aria-hidden="true"></i> Quay lại hồ sơ
        </a>
        <div class="record-detail-actions">
            <button type="button" class="record-detail-button" onclick="window.print()" aria-label="In hồ sơ bệnh án">
                <i class="fa fa-print" aria-hidden="true"></i><span>In hồ sơ</span>
            </button>
            <button type="button" class="record-detail-button record-detail-button--primary" onclick="window.print()" aria-label="Tải hồ sơ bệnh án dưới dạng PDF">
                <i class="fa fa-download" aria-hidden="true"></i><span>Tải PDF</span>
            </button>
        </div>
    </div>

    <header class="record-detail-heading">
        <p>HỒ SƠ SỨC KHỎE CỦA BẠN</p>
        <h1>Hồ sơ bệnh án điện tử</h1>
        <div class="record-detail-badges">
            <span class="record-detail-id">#<?= $escapeRecord($detail['ma_lichhen'] ?? '') ?></span>
            <span class="record-detail-badge"><i class="fa <?= $isVideoConsultation ? 'fa-video' : 'fa-hospital' ?>" aria-hidden="true"></i><?= $isVideoConsultation ? 'Trực tuyến' : 'Tại phòng' ?></span>
            <span class="record-detail-badge record-detail-badge--complete"><i class="fa fa-circle-check" aria-hidden="true"></i>Đã khám</span>
        </div>
    </header>

    <div class="record-detail-layout">
        <aside class="record-detail-aside" aria-label="Thông tin buổi khám, bác sĩ và bệnh nhân">
            <section class="record-detail-card record-visit-card">
                <h2><span><i class="fa fa-calendar-check" aria-hidden="true"></i></span>Thông tin buổi khám</h2>
                <dl class="record-detail-facts">
                    <div><dt>Ngày khám</dt><dd><?= $escapeRecord($appointmentDate) ?></dd></div>
                    <div><dt>Giờ khám</dt><dd><?= $escapeRecord($appointmentTime) ?></dd></div>
                    <div><dt>Hình thức</dt><dd><?= $isVideoConsultation ? 'Trực tuyến' : 'Tại phòng' ?></dd></div>
                    <div><dt>Mã lịch hẹn</dt><dd class="record-detail-mono">#<?= $escapeRecord($detail['ma_lichhen'] ?? '') ?></dd></div>
                    <div><dt>Trạng thái</dt><dd><span class="record-detail-status"><i class="fa fa-circle-check" aria-hidden="true"></i>Đã khám</span></dd></div>
                    <div>
                        <dt>Phí khám đã thanh toán</dt>
                        <dd><?= $feeAvailable ? $escapeRecord(number_format((float)$detail['phi_kham'], 0, ',', '.') . ' đ') : '—' ?></dd>
                    </div>
                </dl>
            </section>

            <section class="record-detail-card record-doctor-card">
                <h2><span><i class="fa fa-user-doctor" aria-hidden="true"></i></span>Bác sĩ</h2>
                <div class="record-detail-person">
                    <span class="record-detail-avatar" aria-hidden="true"><?= $escapeRecord($doctorInitial) ?></span>
                    <div>
                        <strong><?= $escapeRecord($doctorName) ?></strong>
                        <?php if (!empty($detail['hoc_vi'])): ?><span><?= $escapeRecord($detail['hoc_vi']) ?></span><?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($detail['ten_chuyenkhoa'])): ?><p class="record-detail-secondary"><i class="fa fa-stethoscope" aria-hidden="true"></i><?= $escapeRecord($detail['ten_chuyenkhoa']) ?></p><?php endif; ?>
                <?php if (!empty($detail['noi_cong_tac'])): ?><p class="record-detail-secondary"><i class="fa fa-hospital" aria-hidden="true"></i><?= $escapeRecord($detail['noi_cong_tac']) ?></p><?php endif; ?>
                <div class="record-detail-card-actions">
                    <?php if ($doctorId > 0): ?>
                        <a href="bac-si-detail.php?id=<?= $doctorId ?>" class="record-detail-link">Xem bác sĩ</a>
                        <a href="dat-lich.php?bacsi=<?= $doctorId ?>" class="record-detail-link record-detail-link--primary">Đặt lịch lại</a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="record-detail-card record-patient-card">
                <h2><span><i class="fa fa-user" aria-hidden="true"></i></span>Bệnh nhân</h2>
                <dl class="record-detail-facts">
                    <div><dt>Họ tên</dt><dd><?= $escapeRecord($patientName !== '' ? $patientName : '—') ?></dd></div>
                    <div><dt>Ngày sinh</dt><dd><?= $patientBirthDate instanceof DateTimeImmutable ? $escapeRecord($patientBirthDate->format('d/m/Y')) : '—' ?></dd></div>
                    <div><dt>Tuổi</dt><dd><?= $patientAge !== null ? (int)$patientAge . ' tuổi' : '—' ?></dd></div>
                    <div><dt>Số điện thoại</dt><dd><?= $escapeRecord($patient['phone'] ?? '—') ?></dd></div>
                </dl>
            </section>

            <?php if ($followUpDays > 0 && $followUpDate instanceof DateTimeImmutable): ?>
                <section class="record-detail-card record-follow-up-card">
                    <h2><span><i class="fa fa-calendar-plus" aria-hidden="true"></i></span>Tái khám</h2>
                    <strong>Sau <?= $followUpDays ?> ngày</strong>
                    <p>Dự kiến ngày <?= $escapeRecord($followUpDate->format('d/m/Y')) ?></p>
                    <?php if ($doctorId > 0): ?>
                        <a href="dat-lich.php?bacsi=<?= $doctorId ?>" class="record-detail-link record-detail-link--primary">Đặt lịch tái khám</a>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </aside>

        <div class="record-detail-main">
            <section class="record-detail-card record-clinical-card">
                <h2><span><i class="fa fa-notes-medical" aria-hidden="true"></i></span>Triệu chứng / Lý do khám</h2>
                <div class="record-detail-prose"><?= nl2br($escapeRecord(trim((string)($detail['trieu_chung'] ?? '')) ?: 'Chưa ghi nhận thông tin.')) ?></div>
            </section>

            <section class="record-detail-card record-diagnosis-card">
                <h2><span><i class="fa fa-stethoscope" aria-hidden="true"></i></span>Chẩn đoán</h2>
                <div class="record-detail-diagnosis"><?= nl2br($escapeRecord(trim((string)($detail['chan_doan'] ?? '')) ?: 'Chưa có thông tin chẩn đoán.')) ?></div>
            </section>

            <section class="record-detail-card record-prescription-card">
                <h2>
                    <span><i class="fa fa-pills" aria-hidden="true"></i></span>
                    Đơn thuốc <small><?= count($prescriptions) ?> loại thuốc</small>
                </h2>
                <?php if ($prescriptions): ?>
                    <div class="record-prescription-table-wrap">
                        <table class="record-prescription-table">
                            <thead><tr><th scope="col">#</th><th scope="col">Tên thuốc</th><th scope="col">Liều dùng</th><th scope="col">Số ngày</th><th scope="col">Ghi chú</th></tr></thead>
                            <tbody>
                            <?php foreach ($prescriptions as $index => $medicine):
                                $medicine = is_array($medicine) ? $medicine : [];
                                $medicineName = trim((string)($medicine['ten'] ?? ''));
                                $medicineDose = trim((string)($medicine['lieu'] ?? ''));
                                $medicineDays = trim((string)($medicine['ngay'] ?? ''));
                                $medicineNote = trim((string)($medicine['ghi_chu'] ?? ''));
                            ?>
                                <tr>
                                    <td data-label="#"><?= (int)$index + 1 ?></td>
                                    <td data-label="Tên thuốc"><strong><?= $escapeRecord($medicineName !== '' ? $medicineName : '—') ?></strong></td>
                                    <td data-label="Liều dùng"><?= $escapeRecord($medicineDose !== '' ? $medicineDose : '—') ?></td>
                                    <td data-label="Số ngày"><?= $medicineDays !== '' ? $escapeRecord($medicineDays) . ' ngày' : '—' ?></td>
                                    <td data-label="Ghi chú"><?= $escapeRecord($medicineNote !== '' ? $medicineNote : '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="record-detail-empty-prescription">Không kê đơn</p>
                <?php endif; ?>
            </section>

            <?php if (trim((string)($detail['loi_khuyen'] ?? '')) !== ''): ?>
                <section class="record-detail-card record-advice-card">
                    <h2><span><i class="fa fa-lightbulb" aria-hidden="true"></i></span>Lời khuyên của bác sĩ</h2>
                    <div class="record-detail-prose"><?= nl2br($escapeRecord(trim((string)$detail['loi_khuyen']))) ?></div>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($getRecordQuery('print') === '1'): ?>
    <script>window.addEventListener('load', function () { window.print(); });</script>
    <?php endif; ?>
    <?php else: ?>
    <div class="page-heading record-page-heading">
        <div>
            <p class="page-eyebrow">CHĂM SÓC SỨC KHỎE CỦA BẠN</p>
            <h1 class="page-title">Hồ sơ bệnh án</h1>
            <p class="page-subtitle">Lịch sử khám và thông tin sức khỏe được lưu trữ an toàn tại một nơi.</p>
        </div>
        <a href="dat-lich.php" class="btn btn-primary record-booking-cta">
            <i class="fa fa-plus" aria-hidden="true"></i> Đặt lịch mới
        </a>
    </div>

    <div class="record-stats-grid" aria-label="Thống kê hồ sơ bệnh án">
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--blue" aria-hidden="true"><i class="fa fa-folder-open"></i></span>
            <div class="record-stat-copy">
                <p>Tổng hồ sơ</p>
                <strong><?= (int)($record_stats['total'] ?? 0) ?></strong>
            </div>
        </article>
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--green" aria-hidden="true"><i class="fa fa-stethoscope"></i></span>
            <div class="record-stat-copy">
                <p>Chuyên khoa đã khám</p>
                <strong><?= (int)($record_stats['specialties'] ?? 0) ?></strong>
            </div>
        </article>
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--purple" aria-hidden="true"><i class="fa fa-calendar-check"></i></span>
            <div class="record-stat-copy">
                <p>Lần khám gần nhất</p>
                <strong><?= !empty($record_stats['latest_visit']) ? $escapeRecord(date('d/m/Y', strtotime($record_stats['latest_visit']))) : '—' ?></strong>
            </div>
        </article>
    </div>

    <form class="records-toolbar" method="get" action="ho-so-benh-an.php" role="search">
        <label class="record-filter-search">
            <span class="visually-hidden">Tìm bác sĩ, chuyên khoa hoặc chẩn đoán</span>
            <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= $escapeRecord($recordSearch) ?>" maxlength="100" placeholder="Tên bác sĩ, chuyên khoa, chẩn đoán...">
        </label>
        <label>
            <span class="visually-hidden">Lọc theo chuyên khoa</span>
            <select name="specialty">
                <option value="">Tất cả chuyên khoa</option>
                <?php foreach ($specialtyOptions as $specialtyOption): ?>
                    <option value="<?= $escapeRecord($specialtyOption) ?>"<?= $selectedSpecialty === $specialtyOption ? ' selected' : '' ?>><?= $escapeRecord($specialtyOption) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span class="visually-hidden">Lọc theo năm khám</span>
            <select name="year">
                <option value="">Tất cả năm</option>
                <?php foreach ($yearOptions as $yearOption): ?>
                    <option value="<?= (int)$yearOption ?>"<?= $selectedYear === (string)$yearOption ? ' selected' : '' ?>><?= (int)$yearOption ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span class="visually-hidden">Sắp xếp hồ sơ</span>
            <select name="sort">
                <option value="newest"<?= $recordSort === 'newest' ? ' selected' : '' ?>>Mới nhất</option>
                <option value="oldest"<?= $recordSort === 'oldest' ? ' selected' : '' ?>>Cũ nhất</option>
            </select>
        </label>
        <button class="record-filter-submit" type="submit" aria-label="Áp dụng bộ lọc"><i class="fa fa-magnifying-glass" aria-hidden="true"></i><span>Tìm</span></button>
        <a class="record-filter-reset" href="ho-so-benh-an.php">Xóa lọc</a>
    </form>

    <div class="records-layout">
        <section class="records-main" aria-labelledby="record-list-title">
            <div class="record-list-heading">
                <div>
                    <h2 id="record-list-title">Lịch sử khám</h2>
                    <p>Các lần thăm khám đã hoàn thành.</p>
                </div>
                <span><?= (int)$filteredRecordCount ?> hồ sơ</span>
            </div>

            <?php if ($filteredRecordCount === 0): ?>
                <div class="record-empty-state">
                    <span class="record-empty-icon" aria-hidden="true"><i class="fa fa-folder-open"></i></span>
                    <?php if (empty($hoso_list)): ?>
                        <h3>Bạn chưa có hồ sơ bệnh án</h3>
                        <p>Hồ sơ sẽ được lưu tại đây sau khi hoàn thành buổi khám.</p>
                        <a href="dat-lich.php" class="record-action record-action-primary">Đặt lịch khám</a>
                    <?php else: ?>
                        <h3>Không tìm thấy hồ sơ phù hợp</h3>
                        <p>Hãy thử thay đổi từ khóa hoặc bộ lọc.</p>
                        <a href="ho-so-benh-an.php" class="record-action record-action-outline">Xóa lọc</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="record-timeline">
                    <?php foreach ($groupedVisibleRecords as $monthKey => $monthRecords): ?>
                        <section class="record-month-group">
                            <h3 class="record-month-title"><?= $monthKey === 'unknown' ? 'Tháng không xác định' : 'Tháng ' . $escapeRecord($monthKey) ?></h3>
                            <div class="record-month-items">
                    <?php foreach ($monthRecords as $record):
                        $timestamp = $recordDateTimestamp($record);
                        $doctorName = trim((string)($record['ten_bacsi'] ?? 'Bác sĩ'));
                        $doctorInitial = function_exists('mb_substr')
                            ? mb_substr($doctorName !== '' ? $doctorName : 'B', 0, 1, 'UTF-8')
                            : substr($doctorName !== '' ? $doctorName : 'B', 0, 1);
                        $consultationType = strtolower((string)($record['loai_kham'] ?? ''));
                        $isVideoConsultation = strpos($consultationType, 'video') !== false
                            || strpos($consultationType, 'truc_tuyen') !== false
                            || strpos($consultationType, 'online') !== false;
                        $diagnosis = trim((string)($record['chan_doan'] ?? '')) ?: 'Chưa có thông tin';
                        $resultNote = trim((string)($record['ket_qua_xet_nghiem'] ?? ''));
                        if ($resultNote === '') {
                            $resultNote = trim((string)($record['loi_khuyen'] ?? ''));
                        }
                        $prescriptions = json_decode((string)($record['don_thuoc'] ?? ''), true);
                        $prescriptionCount = is_array($prescriptions)
                            ? count($prescriptions)
                            : (empty($record['don_thuoc']) ? 0 : 1);
                        $appointmentId = (int)($record['id_lichhen'] ?? 0);
                    ?>
                            <article class="record-timeline-card">
                                <span class="record-timeline-dot" aria-hidden="true"></span>
                                <div class="record-card">
                                    <div class="record-card-top">
                                        <div class="record-doctor">
                                            <span class="record-doctor-avatar" aria-hidden="true"><?= $escapeRecord($doctorInitial) ?></span>
                                            <div class="record-doctor-copy">
                                                <strong title="<?= $escapeRecord($doctorName) ?>"><?= $escapeRecord($doctorName) ?></strong>
                                                <span><?= $escapeRecord($record['ten_chuyenkhoa'] ?? 'Chưa cập nhật chuyên khoa') ?></span>
                                            </div>
                                        </div>
                                        <div class="record-visit-meta">
                                            <strong><?= $timestamp > 0 ? $escapeRecord(date('d/m/Y', $timestamp)) : '—' ?></strong>
                                            <span><?= $timestamp > 0 ? $escapeRecord(date('H:i', $timestamp)) : '' ?></span>
                                            <span class="record-modality<?= $isVideoConsultation ? ' is-online' : '' ?>">
                                                <i class="fa <?= $isVideoConsultation ? 'fa-video' : 'fa-hospital' ?>" aria-hidden="true"></i>
                                                <?= $isVideoConsultation ? 'Trực tuyến' : 'Tại phòng' ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="record-clinical-info">
                                        <div class="record-clinical-row">
                                            <span>Chẩn đoán</span>
                                            <strong title="<?= $escapeRecord($diagnosis) ?>"><?= $escapeRecord($diagnosis) ?></strong>
                                        </div>
                                        <?php if ($resultNote !== ''): ?>
                                            <div class="record-clinical-row record-result-row">
                                                <span>Ghi chú/kết quả</span>
                                                <p><?= nl2br($escapeRecord($resultNote)) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($prescriptionCount > 0): ?>
                                        <span class="record-prescription-chip"><i class="fa fa-pills" aria-hidden="true"></i> Có đơn thuốc (<?= $prescriptionCount ?> loại)</span>
                                    <?php endif; ?>

                                    <div class="record-card-actions">
                                        <a class="record-action record-action-primary" href="ho-so-benh-an.php?id=<?= $appointmentId ?>">
                                            <i class="fa fa-file-medical" aria-hidden="true"></i> Xem chi tiết
                                        </a>
                                        <a class="record-action record-action-outline" href="ho-so-benh-an.php?id=<?= $appointmentId ?>&amp;print=1" target="_blank" rel="noopener" aria-label="In hoặc lưu PDF hồ sơ bệnh án">
                                            <i class="fa fa-print" aria-hidden="true"></i> In/Tải PDF
                                        </a>
                                    </div>
                                </div>
                            </article>
                    <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>

                <div class="record-pagination-summary">
                    <span>Hiển thị <?= $rangeStart ?>–<?= $rangeEnd ?> trong <?= $filteredRecordCount ?> hồ sơ</span>
                    <?php if ($recordPageCount > 1): ?>
                        <nav class="record-pagination" aria-label="Phân trang hồ sơ">
                            <?php if ($currentPage > 1): ?>
                                <a href="<?= $escapeRecord($recordPageUrl($currentPage - 1)) ?>" aria-label="Trang trước">« Trước</a>
                            <?php endif; ?>
                            <?php for ($pageNumber = 1; $pageNumber <= $recordPageCount; $pageNumber++): ?>
                                <a href="<?= $escapeRecord($recordPageUrl($pageNumber)) ?>"<?= $pageNumber === $currentPage ? ' class="is-current" aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                            <?php endfor; ?>
                            <?php if ($currentPage < $recordPageCount): ?>
                                <a href="<?= $escapeRecord($recordPageUrl($currentPage + 1)) ?>" aria-label="Trang sau">Sau »</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="records-aside" aria-label="Thông tin sức khỏe và hỗ trợ">
            <section class="record-aside-card record-health-summary">
                <h2><i class="fa fa-heart-pulse" aria-hidden="true"></i> Tóm tắt sức khỏe</h2>
                <dl>
                    <div><dt>Họ tên</dt><dd><?= $escapeRecord($patient['fullname'] ?? ($_SESSION['fullname'] ?? '')) ?></dd></div>
                    <?php if ($patientAge !== null): ?>
                        <div><dt>Tuổi</dt><dd><?= (int)$patientAge ?> tuổi</dd></div>
                    <?php endif; ?>
                    <?php if (!empty($patient['gender'])): ?>
                        <div><dt>Giới tính</dt><dd><?= $escapeRecord($patient['gender']) ?></dd></div>
                    <?php endif; ?>
                    <?php foreach (['nhom_mau' => 'Nhóm máu', 'di_ung' => 'Dị ứng'] as $optionalField => $optionalLabel): ?>
                        <?php if (!empty($patient[$optionalField])): ?>
                            <div><dt><?= $escapeRecord($optionalLabel) ?></dt><dd><?= $escapeRecord($patient[$optionalField]) ?></dd></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </dl>
                <a href="profile.php" class="record-action record-action-outline">Cập nhật thông tin</a>
            </section>

            <section class="record-aside-card record-latest-visit">
                <h2><i class="fa fa-calendar-check" aria-hidden="true"></i> Lần khám gần nhất</h2>
                <?php if ($latestRecord): ?>
                    <strong><?= $escapeRecord($latestRecord['ten_bacsi'] ?? 'Bác sĩ') ?></strong>
                    <span><?= !empty($latestRecord['ngay_kham']) ? $escapeRecord(date('d/m/Y', strtotime($latestRecord['ngay_kham']))) : '—' ?></span>
                    <p><?= $escapeRecord($latestRecord['chan_doan'] ?? 'Chưa có thông tin chẩn đoán') ?></p>
                    <a href="ho-so-benh-an.php?id=<?= (int)($latestRecord['id_lichhen'] ?? 0) ?>" class="record-action record-action-primary">Xem</a>
                <?php else: ?>
                    <p>Chưa có lịch sử khám.</p>
                <?php endif; ?>
            </section>

            <section class="record-aside-card record-privacy-note">
                <i class="fa fa-lock" aria-hidden="true"></i>
                <div><strong>Lưu ý bảo mật</strong><p>Chỉ chia sẻ hồ sơ với người bạn tin tưởng.</p></div>
            </section>

            <section class="record-aside-card record-support-note">
                <i class="fa fa-headset" aria-hidden="true"></i>
                <div><strong>Cần hỗ trợ?</strong><a href="tel:02943855246">(0294) 3855246</a></div>
            </section>
        </aside>
    </div>
    <?php endif; ?>

</main>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
</body>
</html>
