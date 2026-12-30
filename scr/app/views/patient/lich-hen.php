<?php
$persistentFilters = [];
if ($search_query !== '') {
    $persistentFilters['q'] = $search_query;
}
if ($visit_type !== 'all') {
    $persistentFilters['loai'] = $visit_type;
}
$persistentFilters['sort'] = $sort_order;
$buildAppointmentsUrl = static function (array $parameters): string {
    return '?' . http_build_query($parameters);
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Lịch hẹn của tôi - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=34" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="page-shell patient-appointments-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">CHĂM SÓC SỨC KHỎE CỦA BẠN</p>
            <h2 class="page-title">Lịch hẹn của tôi</h2>
            <p class="page-subtitle">Theo dõi lịch khám và kết nối với bác sĩ, tất cả ở một nơi.</p>
        </div>
        <a href="tim-bac-si.php" class="btn btn-primary">
            <i class="fa fa-calendar-plus"></i> Đặt lịch mới
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fa fa-circle-check"></i> Đặt lịch thành công!  
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['huy_ok'])): ?>
    <div class="alert alert-info">
        <i class="fa fa-circle-info"></i> Đã hủy lịch hẹn thành công.
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'danh_gia_ok'): ?>
    <div class="alert alert-success review-success-toast" id="review-success-toast" role="status" aria-live="polite">
        <i class="fa fa-star" aria-hidden="true"></i> Cảm ơn bạn đã gửi đánh giá.
    </div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'da_danh_gia'): ?>
    <div class="alert alert-info" role="status">Lịch hẹn này đã được đánh giá.</div>
    <?php endif; ?>

    <div class="stats-grid stats-grid--three appointment-summary-grid">
        <div class="stat-card blue appointment-summary-card">
            <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
            <div class="appointment-summary-copy">
                <p>Tổng lịch hẹn</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['total']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
        <div class="stat-card green appointment-summary-card">
            <div class="stat-icon"><i class="fa fa-circle-check"></i></div>
            <div class="appointment-summary-copy">
                <p>Sắp tới</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['upcoming']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
        <div class="stat-card appointment-summary-card appointment-summary-card--purple">
            <div class="stat-icon"><i class="fa fa-clock"></i></div>
            <div class="appointment-summary-copy">
                <p>Đã khám</p>
                <div><h3><?= sprintf('%02d', (int)$appointment_stats['completed']) ?></h3><span>lịch hẹn</span></div>
            </div>
        </div>
    </div>

    <div class="appointments-layout">
    <section class="appointments-main">
    <div class="appointment-tabs">
        <?php
        $tabs = [
            'all'      => ['Tất cả', 'fa-list', (int)$appointment_stats['total']],
            'sapden'   => ['Sắp tới', 'fa-clock', (int)$appointment_stats['upcoming']],
            'hoantatnh'=> ['Đã khám', 'fa-check-circle', (int)$appointment_stats['completed']],
            'dahuy'    => ['Đã hủy', 'fa-times-circle', (int)$appointment_stats['cancelled']],
        ];
        foreach ($tabs as $key => $tab):
            $tabUrl = $buildAppointmentsUrl(array_merge(['tab' => $key, 'page' => 1], $persistentFilters));
        ?>
        <a href="<?= htmlspecialchars($tabUrl, ENT_QUOTES, 'UTF-8') ?>"
           class="appointment-tab<?= $filter===$key ? ' active' : '' ?>">
            <?= $tab[0] ?><span><?= $tab[2] ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <form class="appointment-filters" method="GET" action="">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="page" value="1">
        <label class="appointment-search-field" for="appointment-search">
            <span>Tìm lịch hẹn</span>
            <input id="appointment-search" type="search" name="q" maxlength="100"
                   value="<?= htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Mã lịch hẹn hoặc tên bác sĩ">
        </label>
        <label class="appointment-type-field" for="appointment-type">
            <span>Hình thức</span>
            <select id="appointment-type" name="loai">
                <option value="all"<?= $visit_type === 'all' ? ' selected' : '' ?>>Tất cả</option>
                <option value="truc_tuyen"<?= $visit_type === 'truc_tuyen' ? ' selected' : '' ?>>Trực tuyến</option>
                <option value="tai_phong"<?= $visit_type === 'tai_phong' ? ' selected' : '' ?>>Tại phòng</option>
            </select>
        </label>
        <label class="appointment-sort-field" for="appointment-sort">
            <span>Sắp xếp</span>
            <select id="appointment-sort" name="sort">
                <option value="newest"<?= $sort_order === 'newest' ? ' selected' : '' ?>>Mới nhất</option>
                <option value="oldest"<?= $sort_order === 'oldest' ? ' selected' : '' ?>>Cũ nhất</option>
            </select>
        </label>
        <button class="btn btn-primary appointment-filter-submit" type="submit">
            <i class="fa fa-search" aria-hidden="true"></i> Tìm kiếm
        </button>
        <a class="appointment-filter-reset"
           href="<?= htmlspecialchars($buildAppointmentsUrl(['tab' => $filter]), ENT_QUOTES, 'UTF-8') ?>">
            Đặt lại
        </a>
    </form>

    <?php if ($appointment_list_count === 0): ?>
    <div class="empty-state appointment-empty-state">
        <i class="fa fa-calendar-xmark" aria-hidden="true"></i>
        <p><?= $filter !== 'all' || $search_query !== '' || $visit_type !== 'all' || $sort_order !== 'newest'
                ? 'Không tìm thấy lịch hẹn phù hợp.'
                : 'Chưa có lịch hẹn nào.' ?></p>
        <span>Chọn bác sĩ, thời gian và hình thức khám phù hợp để bắt đầu.</span>
        <a href="tim-bac-si.php" class="btn btn-primary"><i class="fa fa-calendar-plus" aria-hidden="true"></i> Đặt lịch mới</a>
    </div>
    <?php else: ?>
    <div class="appointment-list">
    <?php foreach ($lichhen_list as $lh):
        $badge_map = [
            'cho_thanh_toan' => ['warning', 'Chờ thanh toán', 'fa-clock'],
            'cho_xac_nhan' => ['warning', 'Chờ thanh toán', 'fa-clock'],
            'da_xac_nhan'  => ['success', 'Đã xác nhận', 'fa-circle-check'],
            'da_huy'       => ['danger',  'Đã hủy', 'fa-circle-xmark'],
            'hoan_thanh'   => ['primary', 'Đã khám', 'fa-stethoscope'],
        ];
        $b = $badge_map[$lh['trangthai']] ?? ['secondary', $lh['trangthai'], 'fa-circle'];
        $is_upcoming = in_array($lh['trangthai'], ['cho_thanh_toan','cho_xac_nhan','da_xac_nhan']) && strtotime($lh['ngay_kham']) >= strtotime('today');
        $appointmentDate = new DateTimeImmutable($lh['ngay_kham']);
        $weekdayLabels = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
        $dateStateClass = $lh['trangthai'] === 'hoan_thanh'
            ? ' is-completed'
            : ($lh['trangthai'] === 'da_huy' ? ' is-cancelled' : ' is-confirmed');
        $reviewRating = (int)($review_ratings_by_appointment[(int)$lh['id']] ?? 0);
    ?>
    <div class="card appointment-card">
        <div class="card-body">
            <div class="appointment-card-top">
                <div class="appointment-badges">
                        <span class="badge badge-<?= htmlspecialchars($b[0], ENT_QUOTES, 'UTF-8') ?>"><i class="fa <?= htmlspecialchars($b[2], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i> <?= htmlspecialchars($b[1], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge badge-<?= $lh['loai_kham']==='truc_tuyen'?'info':'secondary' ?>">
                            <i class="fa <?= $lh['loai_kham']==='truc_tuyen'?'fa-video':'fa-hospital' ?>" aria-hidden="true"></i>
                            <?= $lh['loai_kham']==='truc_tuyen'?'Trực tuyến':'Tại phòng' ?>
                        </span>
                </div>
                <span class="appointment-code">#<?= htmlspecialchars($lh['ma_lichhen'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="appointment-card-main">
                <time class="appointment-date<?= $dateStateClass ?>" datetime="<?= $appointmentDate->format('Y-m-d') ?>"
                      title="<?= $appointmentDate->format('d/m/Y') ?>"
                      aria-label="Ngày khám <?= $appointmentDate->format('d/m/Y') ?>, <?= $weekdayLabels[(int)$appointmentDate->format('N')] ?>">
                    <span><?= 'T' . $appointmentDate->format('n') ?></span>
                    <strong><?= $appointmentDate->format('d') ?></strong>
                    <small><?= $weekdayLabels[(int)$appointmentDate->format('N')] ?></small>
                </time>
                <div class="appointment-doctor">
                    <h4><?= htmlspecialchars($lh['ten_bacsi'], ENT_QUOTES, 'UTF-8') ?></h4>
                    <p>
                        <?= htmlspecialchars($lh['ten_chuyenkhoa'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        <span aria-hidden="true">·</span>
                        <?= $lh['loai_kham'] === 'truc_tuyen' ? 'Tư vấn qua video' : 'Khám tại bệnh viện' ?>
                    </p>
                    <div class="appointment-time" title="Giờ khám">
                        <i class="fa fa-clock" aria-hidden="true"></i>
                        <strong><?= htmlspecialchars(substr((string)$lh['gio_kham'], 0, 5), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
                <div class="appointment-price-status">
                    <strong><?= number_format($lh['phi_kham'], 0, ',', '.') ?>đ</strong>
                    <?php if ($lh['thanh_toan'] === 'da_thanh_toan'): ?>
                        <span class="payment-state payment-state--paid"><i class="fa fa-check"></i>
                            Đã thanh toán
                        </span>
                    <?php elseif ($lh['thanh_toan'] === 'cho_hoan_tien'): ?>
                        <span class="payment-state"><i class="fa fa-clock"></i> Chờ hoàn tiền</span>
                    <?php elseif ($lh['thanh_toan'] === 'hoan_tien'): ?>
                        <span class="payment-state payment-state--paid"><i class="fa fa-rotate-left"></i> Đã hoàn tiền</span>
                    <?php elseif ($lh['phuong_thuc_thanhtoan'] === 'tien_mat'): ?>
                        <span class="payment-state"><i class="fa fa-hospital"></i> Thanh toán khi khám</span>
                    <?php elseif ($lh['trangthai_thanhtoan'] === 'cho_xu_ly'): ?>
                        <span class="payment-state"><i class="fa fa-clock"></i> Chờ xác nhận thanh toán</span>
                    <?php else: ?>
                        <span class="payment-state"><i class="fa fa-clock"></i> Chưa thanh toán</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="appointment-card-footer">
                <div class="appointment-reasons">
                    <?php if (!empty($lh['trieu_chung'])): ?>
                    <span><span class="appointment-reason-label">Triệu chứng:</span> <?= htmlspecialchars($lh['trieu_chung'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if ($lh['trangthai'] === 'da_huy' && !empty($lh['ly_do_huy'])): ?>
                    <span><span class="appointment-reason-label">Lý do hủy:</span> <?= htmlspecialchars($lh['ly_do_huy'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if (!empty($lh['refund_id'])): ?>
                    <span><span class="appointment-reason-label">Hoàn tiền:</span>
                        <?= $lh['refund_status'] === 'da_hoan_tien' ? 'Đã hoàn tiền' : 'Chờ hoàn tiền' ?>
                        <?php if (!empty($lh['ma_giao_dich_hoan'])): ?>
                            · Mã GD: <code><?= htmlspecialchars($lh['ma_giao_dich_hoan'], ENT_QUOTES, 'UTF-8') ?></code>
                        <?php endif; ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="appointment-actions">
                <?php if ($lh['loai_kham'] === 'truc_tuyen' && $lh['trangthai'] === 'da_xac_nhan' && !empty($lh['link_video'])): ?>
                    <a href="video-call.php?id=<?= $lh['id'] ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
                        <i class="fa fa-video" aria-hidden="true"></i> Vào phòng tư vấn
                    </a>
                <?php endif; ?>

                <?php if ($lh['trangthai'] === 'cho_thanh_toan' && $lh['thanh_toan'] === 'chua_thanh_toan'): ?>
                    <a href="payment.php?id=<?= $lh['id'] ?>" class="btn btn-success btn-sm">
                        <i class="fa fa-credit-card"></i> Thanh toán
                    </a>
                <?php endif; ?>

                <?php if ($lh['trangthai'] === 'hoan_thanh'): ?>
                    <?php if ($reviewRating > 0): ?>
                    <span class="appointment-reviewed-badge" aria-label="Đã đánh giá <?= $reviewRating ?> sao">
                        Đã đánh giá <strong>★<?= $reviewRating ?></strong>
                    </span>
                    <?php else: ?>
                    <button type="button" class="btn btn-warning btn-sm" data-review-open
                            data-appointment-id="<?= (int)$lh['id'] ?>"
                            data-doctor-name="<?= htmlspecialchars($lh['ten_bacsi'], ENT_QUOTES, 'UTF-8') ?>"
                            data-appointment-date="<?= $appointmentDate->format('d/m/Y') ?>"
                            aria-label="Đánh giá bác sĩ cho lịch hẹn #<?= htmlspecialchars($lh['ma_lichhen'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa fa-star" aria-hidden="true"></i> Đánh giá
                    </button>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($is_upcoming): ?>
                    <button class="btn btn-danger btn-sm" type="button" aria-label="Hủy lịch hẹn #<?= htmlspecialchars($lh['ma_lichhen']) ?>" onclick="xacNhanHuy(<?= $lh['id'] ?>)">
                        <i class="fa fa-ban" aria-hidden="true"></i> Hủy lịch
                    </button>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="appointment-list-summary">
        Hiển thị <?= (int)$range_start ?>–<?= (int)$range_end ?> trong tổng số <?= (int)$total_filtered ?> lịch hẹn
    </p>
    <?php if ($page_count > 1): ?>
    <nav class="appointment-pagination" aria-label="Phân trang lịch hẹn">
        <ul>
            <li>
                <?php if ($page > 1):
                    $previousUrl = $buildAppointmentsUrl(array_merge(
                        ['tab' => $filter, 'page' => $page - 1],
                        $persistentFilters
                    ));
                ?>
                <a href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Trang trước">« Trước</a>
                <?php else: ?>
                <span class="is-disabled" aria-disabled="true">« Trước</span>
                <?php endif; ?>
            </li>
            <?php foreach ($pagination_pages as $pageNumber): ?>
                <?php if (!is_int($pageNumber)): ?>
                <li><span class="pagination-ellipsis" aria-label="Các trang bị lược bỏ">…</span></li>
                <?php else:
                    $pageUrl = $buildAppointmentsUrl(array_merge(
                        ['tab' => $filter, 'page' => $pageNumber],
                        $persistentFilters
                    ));
                ?>
                <li>
                    <a href="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>"
                       class="<?= $pageNumber === $page ? 'is-current' : '' ?>"
                       <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>>
                        <?= $pageNumber ?>
                    </a>
                </li>
                <?php endif; ?>
            <?php endforeach; ?>
            <li>
                <?php if ($page < $page_count):
                    $nextUrl = $buildAppointmentsUrl(array_merge(
                        ['tab' => $filter, 'page' => $page + 1],
                        $persistentFilters
                    ));
                ?>
                <a href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Trang sau">Sau »</a>
                <?php else: ?>
                <span class="is-disabled" aria-disabled="true">Sau »</span>
                <?php endif; ?>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
    </section>

    <aside class="appointments-aside">
        <section class="appointment-calendar">
            <h3>Lịch khám của bạn</h3>
            <div class="appointment-calendar-month">
                <strong><?= htmlspecialchars($calendar_month_title) ?></strong>
            </div>
            <div class="appointment-calendar-weekdays">
                <?php foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $weekday): ?>
                    <span><?= $weekday ?></span>
                <?php endforeach; ?>
            </div>
            <div class="appointment-calendar-grid">
                <?php for ($cell = 0; $cell < $calendar_cell_count; $cell++):
                    $calendar_day = $cell - $calendar_start_offset + 1;
                    $is_other_month = $calendar_day < 1 || $calendar_day > $calendar_days_in_month;
                    if ($calendar_day < 1) {
                        $display_day = $calendar_previous_month_days + $calendar_day;
                    } elseif ($calendar_day > $calendar_days_in_month) {
                        $display_day = $calendar_day - $calendar_days_in_month;
                    } else {
                        $display_day = $calendar_day;
                    }
                    $calendar_date = date('Y-m-d', strtotime($calendar_month_start . ' ' . ($calendar_day - 1) . ' days'));
                    $is_today = !$is_other_month && $calendar_day === $calendar_today;
                    $has_appointment = !$is_other_month && isset($calendar_appointment_days[$calendar_day]);
                ?>
                <span class="appointment-calendar-day<?= $is_other_month ? ' is-other-month' : '' ?><?= $is_today ? ' is-today' : '' ?><?= $has_appointment ? ' has-appointment' : '' ?>"
                      aria-label="<?= date('d/m/Y', strtotime($calendar_date)) ?>">
                    <?= $display_day ?>
                </span>
                <?php endfor; ?>
            </div>
            <div class="appointment-calendar-legend">
                <span><i></i> Ngày có lịch hẹn</span>
                <strong><?= htmlspecialchars($calendar_appointment_label) ?></strong>
            </div>
        </section>

        <section class="appointment-prep-card">
            <span class="appointment-prep-icon"><i class="fa fa-video"></i></span>
            <h3>An tâm trước mỗi buổi khám</h3>
            <ul>
                <li><i class="fa fa-check"></i> Chuẩn bị hồ sơ và đơn thuốc cũ</li>
                <li><i class="fa fa-check"></i> Ghi lại triệu chứng cần trao đổi</li>
                <li><i class="fa fa-check"></i> Kiểm tra camera, mic khi khám online</li>
            </ul>
        </section>

        <section class="appointment-contact-card">
            <span><i class="fa fa-phone"></i></span>
            <div>
                <p>Bạn cần hỗ trợ?</p>
                <a href="tel:02943855246">(0294) 3855246</a>
            </div>
        </section>
    </aside>
    </div>
</main>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>

<div id="review-modal" class="review-modal" hidden role="dialog" aria-modal="true" aria-labelledby="review-modal-title" tabindex="-1">
    <div class="review-modal-panel">
        <button type="button" class="review-modal-close" data-review-close aria-label="Đóng cửa sổ đánh giá">
            <i class="fa fa-xmark" aria-hidden="true"></i>
        </button>
        <h2 id="review-modal-title">Đánh giá buổi khám</h2>
        <p class="review-modal-subtitle">Chia sẻ trải nghiệm để giúp chúng tôi cải thiện dịch vụ.</p>
        <div class="review-visit-summary">
            <strong id="review-doctor-name"></strong>
            <span>Ngày khám: <time id="review-appointment-date"></time></span>
        </div>
        <form method="POST" action="danh-gia.php" id="review-form">
            <input type="hidden" name="lichhen" id="review-appointment-id">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <fieldset class="review-rating-fieldset">
                <legend>Chất lượng buổi khám</legend>
                <div class="review-stars" role="radiogroup" aria-label="Chọn số sao đánh giá">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                    <label class="review-star-option" for="review-star-<?= $star ?>" data-star="<?= $star ?>">
                        <input type="radio" name="so_sao" id="review-star-<?= $star ?>" value="<?= $star ?>" aria-label="<?= $star ?> sao" required>
                        <span aria-hidden="true">★</span>
                    </label>
                    <?php endfor; ?>
                </div>
                <p id="review-rating-label" class="review-rating-label" aria-live="polite">Chọn số sao</p>
            </fieldset>
            <label class="review-comment-label" for="review-comment">Nhận xét của bạn <span>(không bắt buộc)</span></label>
            <textarea id="review-comment" name="nhan_xet" maxlength="300" aria-describedby="review-char-count" placeholder="Chia sẻ trải nghiệm của bạn..."></textarea>
            <small id="review-char-count">0/300 ký tự</small>
            <div class="review-modal-actions">
                <button type="button" class="btn btn-outline" data-review-close>Đóng</button>
                <button type="submit" class="btn btn-primary" id="review-submit" disabled>
                    <span class="review-submit-spinner" aria-hidden="true"></span>
                    <i class="fa fa-paper-plane" aria-hidden="true"></i> <span>Gửi đánh giá</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal hủy lịch -->
<div id="modal-huy" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:white; border-radius:14px; padding:28px; width:100%; max-width:420px; margin:20px;">
        <h5 class="fw-bold mb-3"><i class="fa fa-ban text-danger"></i> Hủy lịch hẹn</h5>
        <p class="text-muted">Bạn có chắc muốn hủy lịch hẹn này không?</p>
        <div class="form-group mb-3">
            <label>Lý do hủy:</label>
            <textarea class="form-control" id="ly-do-huy" rows="3" placeholder="Nhập lý do hủy..."></textarea>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-danger flex-fill" type="button" onclick="doHuy()">
                <i class="fa fa-trash"></i> Xác nhận hủy
            </button>
            <button class="btn btn-outline flex-fill" type="button" aria-label="Đóng hộp thoại hủy lịch" onclick="document.getElementById('modal-huy').style.display='none'">
                Đóng
            </button>
        </div>
    </div>
</div>

<script>
let huyId = 0;
function xacNhanHuy(id) {
    huyId = id;
    document.getElementById('modal-huy').style.display = 'flex';
}
function doHuy() {
    const ly_do = encodeURIComponent(document.getElementById('ly-do-huy').value || 'Bệnh nhân hủy');
    window.location.href = 'lich-hen.php?huy=' + huyId + '&ly_do=' + ly_do;
}

(() => {
    const modal = document.getElementById('review-modal');
    const form = document.getElementById('review-form');
    const comment = document.getElementById('review-comment');
    const characterCount = document.getElementById('review-char-count');
    const ratingLabel = document.getElementById('review-rating-label');
    const submitButton = document.getElementById('review-submit');
    const starOptions = [...modal.querySelectorAll('.review-star-option')];
    const ratingInputs = [...modal.querySelectorAll('input[name="so_sao"]')];
    const ratingLabels = ['', 'Rất tệ', 'Không hài lòng', 'Bình thường', 'Hài lòng', 'Tuyệt vời'];
    let activeTrigger = null;
    let hoveredRating = 0;
    let submitting = false;

    const updateStars = () => {
        const selectedInput = modal.querySelector('input[name="so_sao"]:checked');
        const selectedRating = selectedInput ? Number(selectedInput.value) : 0;
        const visibleRating = hoveredRating || selectedRating;
        starOptions.forEach((option) => {
            const value = Number(option.dataset.star);
            option.classList.toggle('is-selected', value <= selectedRating);
            option.classList.toggle('is-hovered', hoveredRating > 0 && value <= hoveredRating);
        });
        ratingLabel.textContent = visibleRating ? ratingLabels[visibleRating] : 'Chọn số sao';
        submitButton.disabled = selectedRating === 0 || submitting;
    };

    const openModal = (trigger) => {
        activeTrigger = trigger;
        submitting = false;
        hoveredRating = 0;
        form.reset();
        document.getElementById('review-appointment-id').value = trigger.dataset.appointmentId;
        document.getElementById('review-doctor-name').textContent = trigger.dataset.doctorName;
        document.getElementById('review-appointment-date').textContent = trigger.dataset.appointmentDate;
        characterCount.textContent = '0/300 ký tự';
        submitButton.classList.remove('is-submitting');
        submitButton.removeAttribute('aria-busy');
        modal.hidden = false;
        document.body.classList.add('review-modal-open');
        updateStars();
        requestAnimationFrame(() => {
            modal.classList.add('is-visible');
            modal.focus();
        });
    };

    const closeModal = () => {
        if (modal.hidden) return;
        modal.hidden = true;
        modal.classList.remove('is-visible');
        document.body.classList.remove('review-modal-open');
        if (activeTrigger) activeTrigger.focus();
        activeTrigger = null;
    };

    document.querySelectorAll('[data-review-open]').forEach((button) => {
        button.addEventListener('click', () => openModal(button));
    });
    document.querySelectorAll('[data-review-close]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusable = [...modal.querySelectorAll('button:not(:disabled), input[type="radio"], textarea')]
            .filter((element) => !element.hidden);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === modal)) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || document.activeElement === modal)) {
            event.preventDefault();
            first.focus();
        }
    });

    starOptions.forEach((option) => {
        const value = Number(option.dataset.star);
        option.addEventListener('mouseenter', () => {
            hoveredRating = value;
            updateStars();
        });
        option.addEventListener('focusin', () => {
            hoveredRating = value;
            updateStars();
        });
        option.addEventListener('focusout', (event) => {
            if (!(event.relatedTarget instanceof Element) || !event.relatedTarget.closest('.review-star-option')) {
                hoveredRating = 0;
                updateStars();
            }
        });
        option.addEventListener('mouseleave', () => {
            hoveredRating = 0;
            updateStars();
        });
    });
    ratingInputs.forEach((input) => input.addEventListener('change', () => {
        hoveredRating = 0;
        updateStars();
    }));
    comment.addEventListener('input', () => {
        characterCount.textContent = `${comment.value.length}/300 ký tự`;
    });
    form.addEventListener('submit', (event) => {
        if (submitting || !modal.querySelector('input[name="so_sao"]:checked')) {
            event.preventDefault();
            updateStars();
            return;
        }
        submitting = true;
        submitButton.disabled = true;
        submitButton.classList.add('is-submitting');
        submitButton.setAttribute('aria-busy', 'true');
    });

    const toast = document.getElementById('review-success-toast');
    if (toast) window.setTimeout(() => toast.remove(), 5000);
})();
</script>
</body>
</html>
