<?php
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$messageMap = [
    'huy_ok' => ['success', 'Đã hủy lịch hẹn và tạo yêu cầu hoàn tiền cho bệnh nhân.'],
    'huy_khong_hop_le' => ['warning', 'Lịch hẹn không còn hợp lệ để hủy.'],
    'huy_loi' => ['danger', 'Không thể hủy lịch hẹn lúc này. Vui lòng thử lại.'],
    'ly_do_loi' => ['danger', 'Lý do hủy phải từ 10 đến 300 ký tự.'],
    'csrf_loi' => ['danger', 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.'],
    'hoan_thanh_loi' => ['danger', 'Không thể cập nhật trạng thái lịch hẹn.'],
    'don_ok' => ['success', 'Đã lưu hồ sơ bệnh án và đơn thuốc.'],
];
$messageKey = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$message = $messageMap[$messageKey] ?? null;
$appointmentCount = count($lichhen_list);
$filterTitles = [
    'all' => 'Tất cả lịch hẹn',
    'sap_toi' => 'Lịch hẹn sắp tới',
    'hom_nay' => 'Lịch hẹn hôm nay',
    'hoan_thanh' => 'Lịch hẹn đã hoàn thành',
    'da_huy' => 'Lịch hẹn đã hủy',
];
$emptyTitles = [
    'all' => 'Chưa có lịch hẹn nào',
    'sap_toi' => 'Chưa có lịch hẹn sắp tới',
    'hom_nay' => 'Hôm nay chưa có lịch hẹn',
    'hoan_thanh' => 'Chưa có lịch hẹn hoàn thành',
    'da_huy' => 'Chưa có lịch hẹn đã hủy',
];
$filterParams = $pagination_params;
$weekdays = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý lịch hẹn - MedBook</title>
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <link rel="stylesheet" href="/CN/style.css?v=33">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../bacsi/includes/navbar.php'; ?>

<main class="page-shell role-page doctor-appointments-page">
    <header class="doctor-appointment-heading">
        <div>
            <p class="doctor-eyebrow">QUẢN LÝ KHÁM BỆNH</p>
            <h1>Quản lý lịch hẹn</h1>
            <p>Theo dõi lịch khám, bệnh nhân và các buổi đã hoàn thành.</p>
        </div>
        <div class="doctor-page-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i>
            <?= $e($weekdays[(int)date('N') - 1]) ?>, <?= $e(date('d/m/Y')) ?>
        </div>
    </header>

    <div class="doctor-appointment-stats">
        <article class="doctor-kpi"><span class="doctor-kpi-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span><div><strong><?= (int)$appointment_summary['today'] ?></strong><span>Hôm nay</span></div></article>
        <article class="doctor-kpi"><span class="doctor-kpi-icon"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span><div><strong><?= (int)$appointment_summary['confirmed'] ?></strong><span>Sắp tới</span></div></article>
        <article class="doctor-kpi"><span class="doctor-kpi-icon"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i></span><div><strong><?= (int)$appointment_summary['completed'] ?></strong><span>Hoàn thành</span></div></article>
        <article class="doctor-kpi"><span class="doctor-kpi-icon"><i class="fa-regular fa-circle-xmark" aria-hidden="true"></i></span><div><strong><?= (int)$appointment_summary['cancelled'] ?></strong><span>Đã hủy</span></div></article>
    </div>

    <?php if ($message): ?>
        <div class="doctor-notice doctor-notice--<?= $e($message[0]) ?><?= $messageKey === 'don_ok' ? ' doctor-toast' : '' ?>" role="status"><?= $e($message[1]) ?></div>
    <?php endif; ?>

    <nav class="doctor-appointment-tabs" aria-label="Lọc trạng thái lịch hẹn">
        <?php
        $tabs = [
            'sap_toi' => ['Sắp tới', 'fa-calendar-check', (int)$appointment_summary['confirmed']],
            'hom_nay' => ['Hôm nay', 'fa-calendar-day', (int)$appointment_summary['today']],
            'hoan_thanh' => ['Hoàn thành', 'fa-stethoscope', (int)$appointment_summary['completed']],
            'da_huy' => ['Đã hủy', 'fa-circle-xmark', (int)$appointment_summary['cancelled']],
            'all' => ['Tất cả', 'fa-calendar-days', (int)$appointment_summary['total']],
        ];
        foreach ($tabs as $key => [$label, $icon, $count]):
            $tabQuery = $filterParams;
            $tabQuery['filter'] = $key;
            unset($tabQuery['page']);
        ?>
            <a class="<?= $filter === $key ? 'is-active' : '' ?>" href="?<?= $e(http_build_query($tabQuery)) ?>">
                <i class="fa-solid <?= $e($icon) ?>" aria-hidden="true"></i><?= $e($label) ?><span><?= $count ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <form method="get" class="doctor-appointment-filters">
        <input type="hidden" name="filter" value="<?= $e($filter) ?>">
        <label class="doctor-filter-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <span class="visually-hidden">Tìm theo tên bệnh nhân hoặc mã lịch hẹn</span>
            <input type="search" name="search" value="<?= $e($search_term) ?>" placeholder="Tìm bệnh nhân, mã lịch hẹn">
            <button type="submit" aria-label="Tìm lịch hẹn"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </label>
        <label class="doctor-filter-select">
            <span class="visually-hidden">Lọc theo ngày khám</span>
            <select name="date">
                <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>Tất cả ngày</option>
                <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Hôm nay</option>
                <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>7 ngày tới</option>
            </select>
        </label>
        <label class="doctor-filter-select">
            <span class="visually-hidden">Lọc theo hình thức khám</span>
            <select name="type">
                <option value="all" <?= $type_filter === 'all' ? 'selected' : '' ?>>Tất cả hình thức</option>
                <option value="tai_phong" <?= $type_filter === 'tai_phong' ? 'selected' : '' ?>>Tại phòng</option>
                <option value="truc_tuyen" <?= $type_filter === 'truc_tuyen' ? 'selected' : '' ?>>Trực tuyến</option>
            </select>
        </label>
        <label class="doctor-filter-select">
            <span class="visually-hidden">Sắp xếp lịch hẹn</span>
            <select name="sort">
                <option value="newest" <?= $sort_order === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="oldest" <?= $sort_order === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
            </select>
        </label>
        <a class="doctor-filter-reset" href="?filter=<?= $e($filter) ?>">Đặt lại</a>
    </form>

    <section class="doctor-appointment-results">
        <div class="doctor-results-heading">
            <h2><?= $e($filterTitles[$filter] ?? $filterTitles['all']) ?></h2>
            <span><?= $appointmentCount ?> lịch trên trang</span>
        </div>
        <?php if ($appointmentCount === 0): ?>
            <div class="doctor-appointment-empty">
                <span><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i></span>
                <h3><?= $e($emptyTitles[$filter] ?? $emptyTitles['all']) ?></h3>
                <p><?= $search_term !== '' || $date_filter !== 'all' || $type_filter !== 'all'
                    ? 'Thử thay đổi từ khóa hoặc bộ lọc để xem thêm lịch hẹn.'
                    : 'Lịch hẹn của bệnh nhân sẽ xuất hiện tại đây.' ?></p>
                <a href="?filter=all">Xem tất cả lịch hẹn</a>
            </div>
        <?php else: ?>
            <div class="doctor-appointment-list">
                <?php foreach ($lichhen_list as $appointment):
                    $statusMap = [
                        'cho_thanh_toan' => ['pending', 'Chờ thanh toán', 'fa-clock'],
                        'cho_xac_nhan' => ['pending', 'Chờ xác nhận', 'fa-clock'],
                        'da_xac_nhan' => ['confirmed', 'Đã xác nhận', 'fa-circle-check'],
                        'da_huy' => ['cancelled', 'Đã hủy', 'fa-circle-xmark'],
                        'hoan_thanh' => ['completed', 'Hoàn thành', 'fa-stethoscope'],
                    ];
                    [$statusClass, $statusLabel, $statusIcon] = $statusMap[$appointment['trangthai']]
                        ?? ['pending', $appointment['trangthai'], 'fa-circle'];
                    $isToday = $appointment['ngay_kham'] === date('Y-m-d');
                    $patientName = (string)$appointment['ten_benhnhan'];
                    $initial = function_exists('mb_substr')
                        ? mb_substr($patientName, 0, 1, 'UTF-8')
                        : substr($patientName, 0, 1);
                    $age = '';
                    if (!empty($appointment['ngaysinh'])) {
                        $age = (new DateTimeImmutable($appointment['ngaysinh']))->diff(new DateTimeImmutable('today'))->y . ' tuổi';
                    }
                    $appointmentDate = new DateTimeImmutable($appointment['ngay_kham']);
                    $isCancelled = $appointment['trangthai'] === 'da_huy';
                    $isVideo = $appointment['loai_kham'] === 'truc_tuyen';
                ?>
                    <article class="doctor-appointment-card <?= $isCancelled ? 'is-cancelled' : '' ?>">
                        <div class="doctor-appointment-date <?= $e($statusClass) ?>">
                            <strong><?= $e($appointmentDate->format('d')) ?></strong>
                            <span><?= $e($appointmentDate->format('m/Y')) ?></span>
                            <time><?= $e(substr((string)$appointment['gio_kham'], 0, 5)) ?></time>
                        </div>
                        <div class="doctor-appointment-person">
                            <div class="doctor-patient-heading">
                                <span class="doctor-patient-avatar" aria-hidden="true"><?= $e($initial) ?></span>
                                <div class="doctor-patient-meta">
                                    <h3><?= $e($patientName) ?></h3>
                                    <p>
                                        <?php if ($age !== ''): ?><span><?= $e($age) ?></span><?php endif; ?>
                                        <?php if (!empty($appointment['gender'])): ?><span><?= $e($appointment['gender']) ?></span><?php endif; ?>
                                        <?php if (!empty($appointment['phone'])): ?><a href="tel:<?= $e($appointment['phone']) ?>"><?= $e($appointment['phone']) ?></a><?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <div class="doctor-appointment-badges">
                                <span class="doctor-badge doctor-badge--<?= $e($statusClass) ?>"><i class="fa-solid <?= $e($statusIcon) ?>" aria-hidden="true"></i><?= $e($statusLabel) ?></span>
                                <span class="doctor-badge doctor-badge--neutral"><i class="fa-solid <?= $isVideo ? 'fa-video' : 'fa-hospital' ?>" aria-hidden="true"></i><?= $isVideo ? 'Trực tuyến' : 'Tại phòng' ?></span>
                                <span class="doctor-appointment-code">#<?= $e($appointment['ma_lichhen']) ?></span>
                                <?php if ($isToday && !$isCancelled): ?><span class="doctor-today-label">Hôm nay</span><?php endif; ?>
                            </div>
                            <?php if (!empty($appointment['trieu_chung'])): ?>
                                <p class="doctor-appointment-symptoms" title="<?= $e($appointment['trieu_chung']) ?>">
                                    <strong>Triệu chứng:</strong> <?= $e($appointment['trieu_chung']) ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($isCancelled && !empty($appointment['ly_do_huy'])): ?>
                                <p class="doctor-cancellation-reason" title="<?= $e($appointment['ly_do_huy']) ?>"><strong>Lý do hủy:</strong> <?= $e($appointment['ly_do_huy']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="doctor-appointment-actions">
                            <div class="doctor-appointment-payment">
                                <strong><?= $e(number_format((float)$appointment['phi_kham'], 0, ',', '.')) ?>đ</strong>
                                <span class="<?= $appointment['thanh_toan'] === 'da_thanh_toan' ? 'is-paid' : 'is-unpaid' ?>">
                                    <?= $appointment['thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chưa thanh toán' ?>
                                </span>
                            </div>
                            <div class="doctor-action-buttons">
                                <?php if ($appointment['trangthai'] === 'da_xac_nhan' && $isVideo && !empty($appointment['link_video'])): ?>
                                    <a class="doctor-action-button is-primary" href="/CN/video-call.php?id=<?= (int)$appointment['id'] ?>"><i class="fa-solid fa-video" aria-hidden="true"></i> Vào phòng video</a>
                                <?php endif; ?>
                                <?php if ($appointment['trangthai'] === 'da_xac_nhan'): ?>
                                    <form method="post" class="doctor-inline-form" onsubmit="return confirm('Hoàn thành buổi khám và chuyển tới kê đơn?')">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                                        <input type="hidden" name="appointment_id" value="<?= (int)$appointment['id'] ?>">
                                        <button class="doctor-action-button is-success" type="submit" name="hoan_thanh" value="1"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i> Khám &amp; Kê đơn</button>
                                    </form>
                                    <button class="doctor-action-button is-danger-outline" type="button" data-cancel-open data-appointment-id="<?= (int)$appointment['id'] ?>"><i class="fa-solid fa-ban" aria-hidden="true"></i> Hủy lịch</button>
                                <?php elseif ($appointment['trangthai'] === 'hoan_thanh'): ?>
                                    <a class="doctor-action-button is-outline" href="/CN/bacsi/ke-don-thuoc.php?lichhen=<?= (int)$appointment['id'] ?>"><i class="fa-solid fa-pills" aria-hidden="true"></i> Xem đơn thuốc</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="doctor-pagination-summary">Hiển thị <?= (int)$range_start ?>–<?= (int)$range_end ?> trong <?= (int)$total_filtered ?> lịch hẹn</div>
            <?php if ($page_count > 1): ?>
                <nav class="doctor-pagination" aria-label="Phân trang lịch hẹn">
                    <?php for ($page = 1; $page <= $page_count; $page++):
                        $pageQuery = $filterParams;
                        $pageQuery['page'] = $page;
                    ?>
                        <a class="<?= $page === $current_page ? 'is-current' : '' ?>" href="?<?= $e(http_build_query($pageQuery)) ?>" <?= $page === $current_page ? 'aria-current="page"' : '' ?>><?= $page ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="doctor-schedule-promo">
        <span class="doctor-schedule-promo-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
        <div><h2>Chủ động sắp xếp lịch làm việc</h2><p>Cập nhật khung giờ trống để bệnh nhân chọn lịch khám phù hợp.</p></div>
        <a href="/CN/bacsi/khung-gio.php">Quản lý khung giờ <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </section>
</main>

<footer class="doctor-appointments-footer"><span>MedBook · Không gian làm việc của bác sĩ</span><a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a></footer>

<div class="doctor-cancel-modal" id="modal-huy" hidden>
    <div class="doctor-cancel-dialog" role="dialog" aria-modal="true" aria-labelledby="cancel-title">
        <button class="doctor-cancel-close" type="button" data-cancel-close aria-label="Đóng hộp thoại"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        <h2 id="cancel-title"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> Hủy lịch hẹn</h2>
        <p>Hệ thống sẽ thông báo cho bệnh nhân và tạo yêu cầu hoàn tiền.</p>
        <form method="post">
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <input type="hidden" name="appointment_id" id="cancel-appointment-id">
            <label for="ly-do-huy">Lý do hủy (10–300 ký tự)</label>
            <textarea name="ly_do_huy" id="ly-do-huy" rows="3" minlength="10" maxlength="300" required></textarea>
            <div class="doctor-cancel-actions">
                <button class="doctor-action-button is-danger" type="submit" name="huy_lich" value="1">Xác nhận hủy</button>
                <button class="doctor-action-button is-outline" type="button" data-cancel-close>Đóng</button>
            </div>
        </form>
    </div>
</div>
<script>
(() => {
    const filterForm = document.querySelector('.doctor-appointment-filters');
    filterForm.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => filterForm.requestSubmit());
    });
    const savedToast = document.querySelector('.doctor-toast');
    if (savedToast) window.setTimeout(() => savedToast.remove(), 5000);
    const modal = document.getElementById('modal-huy');
    const reason = document.getElementById('ly-do-huy');
    const appointmentId = document.getElementById('cancel-appointment-id');
    let opener = null;
    document.querySelectorAll('[data-cancel-open]').forEach((button) => {
        button.addEventListener('click', () => {
            opener = button;
            appointmentId.value = button.dataset.appointmentId;
            modal.hidden = false;
            reason.focus();
        });
    });
    const close = () => {
        modal.hidden = true;
        if (opener) opener.focus();
    };
    document.querySelectorAll('[data-cancel-close]').forEach((button) => button.addEventListener('click', close));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) close();
    });
})();
</script>
</body>
</html>
