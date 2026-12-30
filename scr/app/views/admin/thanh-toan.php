<?php
$methodLabels = [
    'qr_ngan_hang' => 'QR ngân hàng',
    'chuyen_khoan' => 'Chuyển khoản',
    'vnpay_sandbox' => 'VNPay',
    'vnpay' => 'VNPay',
    'tien_mat' => 'Tiền mặt',
    'gia_lap' => 'Thanh toán mô phỏng',
];
$statusLabels = [
    'cho_xu_ly' => ['is-warning', 'fa-clock', 'Chờ xác nhận'],
    'thanh_cong' => ['is-success', 'fa-circle-check', 'Đã thanh toán'],
    'that_bai' => ['is-danger', 'fa-circle-xmark', 'Thất bại'],
    'het_han' => ['is-secondary', 'fa-hourglass-end', 'Hết hạn'],
    'cho_hoan_tien' => ['is-warning', 'fa-clock', 'Chờ hoàn tiền'],
    'hoan_tien' => ['is-info', 'fa-rotate-left', 'Đã hoàn tiền'],
];
$paymentPageUrl = static function (string $tab) use (
    $thang,
    $nam,
    $history_search,
    $history_status,
    $history_method,
    $sort_order
): string {
    return medbookUrl('admin/thanh-toan.php') . '?' . http_build_query([
        'tab' => $tab,
        'thang' => $thang,
        'nam' => $nam,
        'search' => $history_search,
        'trang_thai' => $history_status,
        'phuong_thuc' => $history_method,
        'sort' => $sort_order,
    ]);
};
$paymentFormUrl = $paymentPageUrl('pending');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - Admin</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(medbookUrl('style.css?v=32'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-revenue-page admin-payment-page">
    <header class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN LÝ GIAO DỊCH</p>
            <h2 class="page-title">Thanh toán</h2>
            <p class="page-subtitle">Theo dõi giao dịch và xử lý các yêu cầu chuyển khoản.</p>
        </div>
    </header>

    <?php if ($action_error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($action_error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success"><i class="fa fa-circle-check" aria-hidden="true"></i> Đã xác nhận thanh toán thành công.</div>
    <?php endif; ?>
    <?php if (isset($_GET['from_reject'])): ?>
    <div class="alert alert-warning"><i class="fa fa-circle-info" aria-hidden="true"></i> Đã từ chối giao dịch.</div>
    <?php endif; ?>
    <?php if (isset($_GET['refund_ok'])): ?>
    <div class="alert alert-success"><i class="fa fa-circle-check" aria-hidden="true"></i> Đã xác nhận hoàn tiền.</div>
    <?php endif; ?>

    <section class="admin-payment-kpis" aria-label="Thống kê thanh toán">
        <article class="admin-payment-kpi">
            <span class="is-orange"><i class="fa fa-clock" aria-hidden="true"></i></span>
            <div><small>Chờ xác nhận</small><strong><?= (int)$payment_stats['cho_xac_nhan'] ?></strong></div>
        </article>
        <article class="admin-payment-kpi">
            <span class="is-green"><i class="fa fa-circle-check" aria-hidden="true"></i></span>
            <div><small>Thành công</small><strong><?= (int)$payment_stats['thanh_cong'] ?></strong></div>
        </article>
        <article class="admin-payment-kpi">
            <span class="is-red"><i class="fa fa-circle-xmark" aria-hidden="true"></i></span>
            <div><small>Thất bại</small><strong><?= (int)$payment_stats['that_bai'] ?></strong></div>
        </article>
        <article class="admin-payment-kpi">
            <span class="is-blue"><i class="fa fa-rotate-left" aria-hidden="true"></i></span>
            <div>
                <small>Hết hạn / Hoàn tiền</small>
                <strong><?= (int)$payment_stats['het_han'] + (int)$payment_stats['hoan_tien'] + (int)$payment_stats['cho_hoan_tien'] ?></strong>
                <small class="admin-payment-kpi-detail"><?= (int)$payment_stats['het_han'] ?> hết hạn · <?= (int)$payment_stats['hoan_tien'] ?> đã hoàn · <?= (int)$payment_stats['cho_hoan_tien'] ?> chờ hoàn</small>
            </div>
        </article>
    </section>

    <form method="GET" action="<?= htmlspecialchars(medbookUrl('admin/thanh-toan.php'), ENT_QUOTES, 'UTF-8') ?>" class="admin-payment-filters no-print">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="pending_page" value="1">
        <input type="hidden" name="history_page" value="1">
        <label>
            <span>Tháng</span>
            <select name="thang">
                <?php for ($month = 1; $month <= 12; $month++): ?>
                <option value="<?= $month ?>" <?= $thang === $month ? 'selected' : '' ?>>Tháng <?= $month ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>
            <span>Năm</span>
            <select name="nam">
                <?php for ($year = 2024; $year <= $max_year; $year++): ?>
                <option value="<?= $year ?>" <?= $nam === $year ? 'selected' : '' ?>><?= $year ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label class="admin-payment-search">
            <span>Tìm kiếm</span>
            <input type="search" name="search" value="<?= htmlspecialchars($history_search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Mã lịch hẹn, bệnh nhân, mã giao dịch">
        </label>
        <label>
            <span>Trạng thái</span>
            <select name="trang_thai">
                <option value="all" <?= $history_status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="cho_xu_ly" <?= $history_status === 'cho_xu_ly' ? 'selected' : '' ?>>Chờ xác nhận</option>
                <option value="thanh_cong" <?= $history_status === 'thanh_cong' ? 'selected' : '' ?>>Thành công</option>
                <option value="that_bai" <?= $history_status === 'that_bai' ? 'selected' : '' ?>>Thất bại</option>
                <option value="het_han" <?= $history_status === 'het_han' ? 'selected' : '' ?>>Hết hạn</option>
                <option value="cho_hoan_tien" <?= $history_status === 'cho_hoan_tien' ? 'selected' : '' ?>>Chờ hoàn tiền</option>
                <option value="hoan_tien" <?= $history_status === 'hoan_tien' ? 'selected' : '' ?>>Đã hoàn tiền</option>
            </select>
        </label>
        <label>
            <span>Phương thức</span>
            <select name="phuong_thuc">
                <option value="all" <?= $history_method === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="qr" <?= $history_method === 'qr' ? 'selected' : '' ?>>Chuyển khoản / QR</option>
                <option value="vnpay" <?= $history_method === 'vnpay' ? 'selected' : '' ?>>VNPay</option>
            </select>
        </label>
        <label>
            <span>Sắp xếp</span>
            <select name="sort">
                <option value="newest" <?= $sort_order === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="oldest" <?= $sort_order === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
            </select>
        </label>
        <button type="submit"><i class="fa fa-filter" aria-hidden="true"></i> Áp dụng</button>
        <a class="admin-payment-clear" href="<?= htmlspecialchars(medbookUrl('admin/thanh-toan.php'), ENT_QUOTES, 'UTF-8') ?>">
            <i class="fa fa-rotate-left" aria-hidden="true"></i> Xóa lọc
        </a>
    </form>

    <div class="admin-payment-tabs" role="tablist" aria-label="Danh sách thanh toán">
        <a id="pending-tab" role="tab" aria-controls="pending-panel"
           aria-selected="<?= $active_tab === 'pending' ? 'true' : 'false' ?>"
           class="<?= $active_tab === 'pending' ? 'is-active' : '' ?>"
           href="<?= htmlspecialchars($paymentPageUrl('pending'), ENT_QUOTES, 'UTF-8') ?>">
            Chờ xác nhận <span><?= (int)$pending_total ?></span>
        </a>
        <a id="history-tab" role="tab" aria-controls="history-panel"
           aria-selected="<?= $active_tab === 'history' ? 'true' : 'false' ?>"
           class="<?= $active_tab === 'history' ? 'is-active' : '' ?>"
           href="<?= htmlspecialchars($paymentPageUrl('history'), ENT_QUOTES, 'UTF-8') ?>">
            Lịch sử giao dịch
        </a>
    </div>

    <section id="pending-panel" class="admin-payment-panel <?= $active_tab === 'pending' ? 'is-active' : '' ?>"
             role="tabpanel" aria-labelledby="pending-tab" <?= $active_tab === 'pending' ? '' : 'hidden' ?>>
        <header class="admin-payment-panel-heading">
            <div>
                <h3>Chờ xác nhận</h3>
                <p>Hiển thị <?= count($pending_payments) ?> trong <?= (int)$pending_total ?> giao dịch.</p>
            </div>
        </header>
        <?php if (!$pending_payments): ?>
        <div class="admin-payment-empty">
            <i class="fa fa-circle-check" aria-hidden="true"></i>
            <div><strong>Không có giao dịch chờ xác nhận.</strong><p>Các yêu cầu mới sẽ hiển thị tại đây.</p></div>
        </div>
        <?php else: ?>
        <div class="admin-payment-table-wrap">
            <table class="admin-payment-table admin-payment-pending-table">
                <thead>
                    <tr><th>Bệnh nhân</th><th>Bác sĩ</th><th>Ngày</th><th>Số tiền</th><th>Mã GD</th><th>Hành động</th></tr>
                </thead>
                <tbody>
                <?php foreach ($pending_payments as $payment):
                    $reference = (string)($payment['ma_giao_dich_ngan_hang'] ?? '');
                    if ($reference === '') {
                        $reference = (string)($payment['ma_giao_dich'] ?? $payment['ma_tham_chieu_cong_thanh_toan'] ?? '');
                    }
                    $amount = number_format((float)($payment['so_tien'] ?? 0), 0, ',', '.') . 'đ';
                    $isVnpay = ($payment['moi_truong'] ?? '') === 'thu_nghiem'
                        && ($payment['phuong_thuc'] ?? '') === 'vnpay_sandbox';
                ?>
                    <tr>
                        <td data-label="Bệnh nhân">
                            <strong><?= htmlspecialchars($payment['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($payment['phone_benhnhan'] ?? 'Chưa có số điện thoại', ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td data-label="Bác sĩ"><?= htmlspecialchars($payment['ten_bacsi'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Ngày"><?= !empty($payment['ngay_kham']) ? htmlspecialchars(date('d/m/Y', strtotime($payment['ngay_kham'])), ENT_QUOTES, 'UTF-8') : 'Chưa có ngày' ?></td>
                        <td data-label="Số tiền" class="admin-payment-amount"><?= $amount ?></td>
                        <td data-label="Mã GD"><code><?= htmlspecialchars($reference !== '' ? $reference : '—', ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td data-label="Hành động">
                            <div class="admin-payment-row-actions">
                            <?php if ($isVnpay): ?>
                                <?php
                                $queryReference = (string)($payment['ma_tham_chieu_cong_thanh_toan'] ?? $payment['ma_giao_dich'] ?? '');
                                $queryToken = $sandbox_query_tokens[(int)$payment['id']] ?? '';
                                ?>
                                <?php if ($queryReference !== '' && $queryToken !== ''): ?>
                                <button type="button" class="admin-payment-button is-confirm admin-payment-query"
                                        data-endpoint="<?= htmlspecialchars(medbookUrl('api/payment-status.php'), ENT_QUOTES, 'UTF-8') ?>"
                                        data-transaction="<?= htmlspecialchars($queryReference, ENT_QUOTES, 'UTF-8') ?>"
                                        data-token="<?= htmlspecialchars($queryToken, ENT_QUOTES, 'UTF-8') ?>"
                                        data-result-id="payment-query-result-<?= (int)$payment['id'] ?>">
                                    <i class="fa fa-rotate" aria-hidden="true"></i> Kiểm tra trạng thái
                                </button>
                                <span class="admin-payment-query-result" id="payment-query-result-<?= (int)$payment['id'] ?>" aria-live="polite"></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <button type="button" class="admin-payment-button is-confirm" data-open-confirm
                                        data-payment-id="<?= (int)$payment['id'] ?>"
                                        data-patient="<?= htmlspecialchars($payment['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        data-amount="<?= htmlspecialchars($amount, ENT_QUOTES, 'UTF-8') ?>"
                                        data-reference="<?= htmlspecialchars($payment['ma_giao_dich_ngan_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa fa-check" aria-hidden="true"></i> Xác nhận
                                </button>
                            <?php endif; ?>
                                <button type="button" class="admin-payment-button is-reject" data-open-reject
                                        data-payment-id="<?= (int)$payment['id'] ?>"
                                        data-patient="<?= htmlspecialchars($payment['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa fa-xmark" aria-hidden="true"></i> Từ chối
                                </button>
                                <?php if ((int)($payment['id_lichhen'] ?? 0) > 0): ?>
                                <a href="<?= htmlspecialchars(medbookUrl('admin/invoice.php?id=' . (int)$payment['id_lichhen'] . '&from=thanh-toan'), ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener" class="admin-payment-icon-button" aria-label="Xem hóa đơn">
                                    <i class="fa fa-file-invoice" aria-hidden="true"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?= medbookAdminPaginationLinks($pending_pagination, [
            'url' => 'admin/thanh-toan',
            'tab' => 'pending',
            'thang' => $thang,
            'nam' => $nam,
            'search' => $history_search,
            'trang_thai' => $history_status,
            'phuong_thuc' => $history_method,
            'sort' => $sort_order,
            'history_page' => $history_pagination['page'],
        ], 'pending_page') ?>
    </section>

    <section id="history-panel" class="admin-payment-panel <?= $active_tab === 'history' ? 'is-active' : '' ?>"
             role="tabpanel" aria-labelledby="history-tab" <?= $active_tab === 'history' ? '' : 'hidden' ?>>
        <header class="admin-payment-panel-heading">
            <div>
                <h3>Lịch sử giao dịch</h3>
                <p>Hiển thị <?= count($history_payments) ?> trong <?= (int)$history_total ?> giao dịch.</p>
            </div>
        </header>
        <?php if (!$history_payments): ?>
        <div class="admin-payment-empty">
            <i class="fa fa-receipt" aria-hidden="true"></i>
            <div><strong>Không tìm thấy giao dịch.</strong><p>Thử đổi tháng hoặc bộ lọc để xem thêm kết quả.</p></div>
        </div>
        <?php else: ?>
        <div class="admin-payment-table-wrap">
            <table class="admin-payment-table admin-payment-history-table">
                <thead>
                    <tr><th>Mã lịch hẹn</th><th>Bệnh nhân</th><th>Bác sĩ</th><th>Ngày</th><th>Số tiền</th><th>Phương thức</th><th>Mã giao dịch</th><th>Trạng thái</th><th>Hóa đơn</th><th>Hoàn tiền</th></tr>
                </thead>
                <tbody>
                <?php foreach ($history_payments as $payment):
                    $status = $statusLabels[$payment['trang_thai'] ?? ''] ?? ['is-secondary', 'fa-circle-info', 'Không xác định'];
                    if (($payment['trang_thai'] ?? '') === 'thanh_cong') {
                        $status = ['is-success', 'fa-circle-check', 'Đã thanh toán'];
                    }
                    $reference = (string)($payment['ma_giao_dich_ngan_hang'] ?? '');
                    if ($reference === '') {
                        $reference = (string)($payment['ma_giao_dich'] ?? $payment['ma_tham_chieu_cong_thanh_toan'] ?? '');
                    }
                ?>
                    <tr>
                        <td data-label="Mã lịch hẹn" class="admin-payment-appointment-code">
                            <code><?= htmlspecialchars($payment['ma_lichhen'] ?? '—', ENT_QUOTES, 'UTF-8') ?></code>
                        </td>
                        <td data-label="Bệnh nhân"><?= htmlspecialchars($payment['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Bác sĩ"><?= htmlspecialchars($payment['ten_bacsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Ngày">
                            <?= !empty($payment['ngay_kham'])
                                ? htmlspecialchars(
                                    date('d/m/Y', strtotime($payment['ngay_kham'])) . ' '
                                    . date('H:i', strtotime($payment['gio_kham'] ?? '00:00:00')),
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                                : '—' ?>
                        </td>
                        <td data-label="Số tiền" class="admin-payment-amount"><?= number_format((float)($payment['so_tien'] ?? 0), 0, ',', '.') ?>đ</td>
                        <td data-label="Phương thức"><?= htmlspecialchars($methodLabels[$payment['phuong_thuc'] ?? ''] ?? 'Chưa ghi nhận', ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Mã giao dịch"><code><?= htmlspecialchars($reference !== '' ? $reference : '—', ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td data-label="Trạng thái">
                            <span class="admin-payment-status <?= htmlspecialchars($status[0], ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fa <?= htmlspecialchars($status[1], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                <?= htmlspecialchars($status[2], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td data-label="Hóa đơn">
                            <?php if ((int)($payment['id_lichhen'] ?? 0) > 0): ?>
                            <a href="<?= htmlspecialchars(medbookUrl('admin/invoice.php?id=' . (int)$payment['id_lichhen'] . '&from=thanh-toan'), ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank" rel="noopener" class="admin-payment-icon-button" aria-label="Xem hóa đơn">
                                <i class="fa fa-file-invoice" aria-hidden="true"></i>
                            </a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td data-label="Hoàn tiền">
                            <?php if (($payment['trang_thai'] ?? '') === 'cho_hoan_tien' && !empty($payment['refund_id'])): ?>
                            <button type="button" class="admin-payment-button is-confirm"
                                    data-open-refund
                                    data-refund-id="<?= (int)$payment['refund_id'] ?>"
                                    data-refund-amount="<?= htmlspecialchars(number_format((float)$payment['refund_amount'], 0, ',', '.') . 'đ', ENT_QUOTES, 'UTF-8') ?>"
                                    data-appointment-code="<?= htmlspecialchars($payment['ma_lichhen'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fa fa-rotate-left" aria-hidden="true"></i> Xác nhận đã hoàn
                            </button>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?= medbookAdminPaginationLinks($history_pagination, [
            'url' => 'admin/thanh-toan',
            'tab' => 'history',
            'thang' => $thang,
            'nam' => $nam,
            'search' => $history_search,
            'trang_thai' => $history_status,
            'phuong_thuc' => $history_method,
            'sort' => $sort_order,
            'pending_page' => $pending_pagination['page'],
        ], 'history_page') ?>
    </section>
</main>

<div class="admin-payment-modal" id="payment-confirm-modal" hidden>
    <section class="admin-payment-modal-card" role="dialog" aria-modal="true" aria-labelledby="payment-confirm-title">
        <button type="button" class="admin-payment-modal-close" data-close-payment-modal aria-label="Đóng">
            <i class="fa fa-xmark" aria-hidden="true"></i>
        </button>
        <h3 id="payment-confirm-title">Xác nhận chuyển khoản</h3>
        <p id="payment-confirm-description"></p>
        <form method="POST" action="<?= htmlspecialchars($paymentFormUrl, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="payment_id" id="payment-confirm-id">
            <input type="hidden" name="tab" value="pending">
            <label for="payment-confirm-reference">Mã giao dịch ngân hàng</label>
            <input type="text" name="ma_giao_dich_ngan_hang" id="payment-confirm-reference" maxlength="100" required autocomplete="off">
            <div class="admin-payment-modal-actions">
                <button type="button" class="admin-payment-modal-cancel" data-close-payment-modal>Đóng</button>
                <button type="submit" class="admin-payment-button is-confirm" name="xac_nhan">
                    <i class="fa fa-check" aria-hidden="true"></i> Xác nhận
                </button>
            </div>
        </form>
    </section>
</div>

<div class="admin-payment-modal" id="refund-confirm-modal" hidden>
    <section class="admin-payment-modal-card" role="dialog" aria-modal="true" aria-labelledby="refund-confirm-title">
        <button type="button" class="admin-payment-modal-close" data-close-payment-modal aria-label="Đóng">
            <i class="fa fa-xmark" aria-hidden="true"></i>
        </button>
        <h3 id="refund-confirm-title">Xác nhận đã hoàn tiền</h3>
        <p id="refund-confirm-description"></p>
        <form method="POST" action="<?= htmlspecialchars($paymentPageUrl('history'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="refund_id" id="refund-confirm-id">
            <input type="hidden" name="tab" value="history">
            <label for="refund-confirm-reference">Mã giao dịch hoàn tiền</label>
            <input type="text" name="ma_giao_dich_hoan" id="refund-confirm-reference" maxlength="100" required autocomplete="off">
            <div class="admin-payment-modal-actions">
                <button type="button" class="admin-payment-modal-cancel" data-close-payment-modal>Đóng</button>
                <button type="submit" class="admin-payment-button is-confirm" name="xac_nhan_hoan_tien">
                    <i class="fa fa-check" aria-hidden="true"></i> Xác nhận đã hoàn
                </button>
            </div>
        </form>
    </section>
</div>

<div class="admin-payment-modal" id="payment-reject-modal" hidden>
    <section class="admin-payment-modal-card" role="dialog" aria-modal="true" aria-labelledby="payment-reject-title">
        <button type="button" class="admin-payment-modal-close" data-close-payment-modal aria-label="Đóng">
            <i class="fa fa-xmark" aria-hidden="true"></i>
        </button>
        <h3 id="payment-reject-title">Từ chối giao dịch</h3>
        <p id="payment-reject-description"></p>
        <form method="POST" action="<?= htmlspecialchars($paymentFormUrl, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="payment_id" id="payment-reject-id">
            <input type="hidden" name="tab" value="pending">
            <label for="payment-reject-reason">Lý do từ chối</label>
            <textarea name="ly_do_tu_choi" id="payment-reject-reason" rows="3" maxlength="500" required></textarea>
            <div class="admin-payment-modal-actions">
                <button type="button" class="admin-payment-modal-cancel" data-close-payment-modal>Đóng</button>
                <button type="submit" class="admin-payment-button is-reject" name="tu_choi">
                    <i class="fa fa-xmark" aria-hidden="true"></i> Từ chối
                </button>
            </div>
        </form>
    </section>
</div>

<footer class="admin-revenue-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>

<script>
document.querySelectorAll('.admin-payment-query').forEach(button => {
    button.addEventListener('click', async () => {
        const result = document.getElementById(button.dataset.resultId);
        button.disabled = true;
        result.textContent = 'Đang kiểm tra trạng thái...';
        try {
            const query = new URLSearchParams({
                txn: button.dataset.transaction,
                token: button.dataset.token
            });
            const response = await fetch(button.dataset.endpoint + '?' + query.toString(), {
                cache: 'no-store',
                credentials: 'same-origin'
            });
            const data = await response.json();
            if (!response.ok) throw new Error('status_check_failed');
            if (data.status === 'thanh_cong') {
                result.textContent = 'Đã xác nhận thanh toán.';
                window.location.reload();
                return;
            }
            if (data.verification === 'querydr_throttled') {
                result.textContent = 'Vui lòng đợi vài giây trước khi thử lại.';
            } else if (data.verification === 'querydr_unavailable') {
                result.textContent = 'Chưa thể xác minh lúc này; giao dịch vẫn đang chờ.';
            } else if (data.status === 'het_han') {
                result.textContent = 'Giao dịch đã hết hạn.';
            } else if (data.status === 'that_bai') {
                result.textContent = 'Giao dịch đã được xác định là thất bại.';
            } else {
                result.textContent = 'Chưa có xác nhận thành công; giao dịch vẫn đang chờ.';
            }
        } catch (error) {
            result.textContent = 'Không thể kiểm tra trạng thái lúc này.';
        } finally {
            button.disabled = false;
        }
    });
});

let activePaymentModalTrigger = null;
const openPaymentModal = modal => {
    modal.hidden = false;
    const field = modal.querySelector('input:not([type="hidden"]),textarea');
    if (field) field.focus();
};
const closePaymentModal = modal => {
    modal.hidden = true;
    if (activePaymentModalTrigger) activePaymentModalTrigger.focus();
};

document.querySelectorAll('[data-open-confirm]').forEach(button => {
    button.addEventListener('click', () => {
        activePaymentModalTrigger = button;
        document.getElementById('payment-confirm-id').value = button.dataset.paymentId;
        document.getElementById('payment-confirm-reference').value = button.dataset.reference || '';
        document.getElementById('payment-confirm-description').textContent =
            'Xác nhận đã nhận chuyển khoản của ' + button.dataset.patient + ' (' + button.dataset.amount + ')?';
        openPaymentModal(document.getElementById('payment-confirm-modal'));
    });
});

document.querySelectorAll('[data-open-reject]').forEach(button => {
    button.addEventListener('click', () => {
        activePaymentModalTrigger = button;
        document.getElementById('payment-reject-id').value = button.dataset.paymentId;
        document.getElementById('payment-reject-reason').value = '';
        document.getElementById('payment-reject-description').textContent =
            'Nhập lý do từ chối giao dịch của ' + button.dataset.patient + '.';
        openPaymentModal(document.getElementById('payment-reject-modal'));
    });
});

document.querySelectorAll('[data-open-refund]').forEach(button => {
    button.addEventListener('click', () => {
        activePaymentModalTrigger = button;
        document.getElementById('refund-confirm-id').value = button.dataset.refundId;
        document.getElementById('refund-confirm-reference').value = '';
        document.getElementById('refund-confirm-description').textContent =
            'Xác nhận đã chuyển ' + button.dataset.refundAmount + ' cho lịch ' + button.dataset.appointmentCode + '?';
        openPaymentModal(document.getElementById('refund-confirm-modal'));
    });
});

document.querySelectorAll('[data-close-payment-modal]').forEach(button => {
    button.addEventListener('click', () => closePaymentModal(button.closest('.admin-payment-modal')));
});

document.querySelectorAll('.admin-payment-modal').forEach(modal => {
    modal.addEventListener('click', event => {
        if (event.target === modal) closePaymentModal(modal);
    });
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.admin-payment-modal:not([hidden])')
            .forEach(closePaymentModal);
    }
});
</script>
</body>
</html>
