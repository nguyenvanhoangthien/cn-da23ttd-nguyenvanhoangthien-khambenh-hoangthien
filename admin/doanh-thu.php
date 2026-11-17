<?php
require_once '../check_admin.php';
require_once '../ketnoi.php';
require_once 'includes/pagination.php';

// ── Xác nhận thanh toán ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xac_nhan'])) {
    $pid = (int)$_POST['payment_id'];
    if ($pid > 0) {
        // Lấy id_lichhen
        $p = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id_lichhen FROM thanhtoan WHERE id=$pid AND trang_thai='cho_xu_ly'"
        ));
        if ($p) {
            $lid = (int)$p['id_lichhen'];
            mysqli_query($conn, "UPDATE thanhtoan SET trang_thai='thanh_cong' WHERE id=$pid");
            mysqli_query($conn,
                "UPDATE lichhen SET thanh_toan='da_thanh_toan',
                 trangthai = CASE WHEN trangthai='cho_xac_nhan' THEN 'da_xac_nhan' ELSE trangthai END
                 WHERE id=$lid"
            );
        }
    }
    header('Location: doanh-thu.php?ok=1');
    exit();
}

// ── Từ chối thanh toán ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tu_choi'])) {
    $pid = (int)$_POST['payment_id'];
    if ($pid > 0) {
        mysqli_query($conn, "UPDATE thanhtoan SET trang_thai='that_bai' WHERE id=$pid AND trang_thai='cho_xu_ly'");
    }
    header('Location: doanh-thu.php?from_reject=1');
    exit();
}

// ── Lọc tháng/năm ───────────────────────────────────────────────────
$thang = isset($_GET['thang']) && is_numeric($_GET['thang']) ? (int)$_GET['thang'] : (int)date('m');
$nam = isset($_GET['nam']) && is_numeric($_GET['nam']) ? (int)$_GET['nam'] : (int)date('Y');
$max_year = max(2030, (int)date('Y'));
if ($thang < 1 || $thang > 12) {
    $thang = (int)date('m');
}
if ($nam < 2024 || $nam > $max_year) {
    $nam = (int)date('Y');
}
$pending_total_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM thanhtoan WHERE trang_thai='cho_xu_ly'");
$pending_total = (int)mysqli_fetch_assoc($pending_total_result)['total'];
$pending_pagination = medbookAdminPaginationState($pending_total, $_GET['pending_page'] ?? 1);
$history_total_result = mysqli_query($conn, "SELECT COUNT(*) AS total
    FROM thanhtoan
    WHERE MONTH(created_at)=$thang AND YEAR(created_at)=$nam");
$history_total = (int)mysqli_fetch_assoc($history_total_result)['total'];
$history_pagination = medbookAdminPaginationState($history_total, $_GET['history_page'] ?? 1);

// Tổng quan tháng
$tong = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(CASE WHEN trang_thai='thanh_cong' THEN so_tien ELSE 0 END),0) as dt,
            COUNT(*) as so_gd,
            SUM(CASE WHEN trang_thai='cho_xu_ly' THEN 1 ELSE 0 END) as cho_xn,
            SUM(CASE WHEN trang_thai='thanh_cong' THEN 1 ELSE 0 END) as da_xn
     FROM thanhtoan
     WHERE MONTH(created_at)=$thang AND YEAR(created_at)=$nam"
));

// Danh sách giao dịch chờ xác nhận
$cho_xn = mysqli_query($conn,
    "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.gio_kham, l.loai_kham,
            u_bn.fullname AS ten_benhnhan, u_bn.phone AS phone_benhnhan,
            u_bs.fullname AS ten_bacsi
     FROM thanhtoan t
     LEFT JOIN lichhen l ON t.id_lichhen = l.id
     LEFT JOIN users u_bn ON t.id_benhnhan = u_bn.id
     LEFT JOIN bacsi b ON l.id_bacsi = b.id
     LEFT JOIN users u_bs ON b.user_id = u_bs.id
     WHERE t.trang_thai = 'cho_xu_ly'
     ORDER BY t.created_at ASC
     LIMIT {$pending_pagination['per_page']} OFFSET {$pending_pagination['offset']}"
);

// Lịch sử giao dịch tháng
$lich_su = mysqli_query($conn,
    "SELECT t.*, l.ma_lichhen, l.ngay_kham, l.loai_kham,
            u_bn.fullname AS ten_benhnhan,
            u_bs.fullname AS ten_bacsi
     FROM thanhtoan t
     LEFT JOIN lichhen l ON t.id_lichhen = l.id
     LEFT JOIN users u_bn ON t.id_benhnhan = u_bn.id
     LEFT JOIN bacsi b ON l.id_bacsi = b.id
     LEFT JOIN users u_bs ON b.user_id = u_bs.id
     WHERE MONTH(t.created_at)=$thang AND YEAR(t.created_at)=$nam
     ORDER BY t.created_at DESC
     LIMIT {$history_pagination['per_page']} OFFSET {$history_pagination['offset']}"
);

// Dữ liệu biểu đồ
$days = cal_days_in_month(CAL_GREGORIAN, $thang, $nam);
$daily_map = [];
$chart_rows = mysqli_query($conn,
    "SELECT DAY(created_at) as d, SUM(so_tien) as t
     FROM thanhtoan WHERE trang_thai='thanh_cong'
     AND MONTH(created_at)=$thang AND YEAR(created_at)=$nam
     GROUP BY DAY(created_at)"
);
while ($r = mysqli_fetch_assoc($chart_rows)) $daily_map[(int)$r['d']] = (float)$r['t'];
$chart_labels = $chart_data = [];
for ($d = 1; $d <= $days; $d++) {
    $chart_labels[] = "$d/$thang";
    $chart_data[]   = $daily_map[$d] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doanh thu &amp; Thanh toán – Admin</title>
    <link rel="stylesheet" href="/CN/style.css?v=19">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="page-shell role-page admin-revenue-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">TÀI CHÍNH &amp; THANH TOÁN</p>
            <h2 class="page-title">Doanh thu &amp; Thanh toán</h2>
            <p class="page-subtitle">Theo dõi doanh thu, xác nhận giao dịch và tra cứu lịch sử thanh toán.</p>
        </div>
        <a href="#" class="admin-revenue-print no-print" onclick="window.print(); return false;">
            <i class="fa fa-print" aria-hidden="true"></i> In báo cáo
        </a>
    </div>

    <?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success admin-revenue-alert">
        <i class="fa fa-circle-check" aria-hidden="true"></i> Đã xác nhận thanh toán thành công!
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['from_reject'])): ?>
    <div class="alert alert-warning admin-revenue-alert">
        <i class="fa fa-ban" aria-hidden="true"></i> Đã từ chối giao dịch.
    </div>
    <?php endif; ?>

    <div class="stats-grid admin-revenue-stats">
        <div class="stat-card">
            <span class="admin-revenue-stat-icon is-green"><i class="fa fa-sack-dollar"></i></span>
            <div><p>Doanh thu tháng <?= $thang ?></p><strong><?= number_format($tong['dt'], 0, ',', '.') ?>đ</strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-revenue-stat-icon is-blue"><i class="fa fa-receipt"></i></span>
            <div><p>Tổng giao dịch</p><strong><?= (int)$tong['so_gd'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-revenue-stat-icon is-orange"><i class="fa fa-clock"></i></span>
            <div><p>Chờ xác nhận</p><strong><?= (int)$tong['cho_xn'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-revenue-stat-icon is-purple"><i class="fa fa-circle-check"></i></span>
            <div><p>Giao dịch thành công</p><strong><?= (int)$tong['da_xn'] ?></strong></div>
        </div>
    </div>

    <form method="GET" class="admin-revenue-filters no-print">
        <label>
            <span>Tháng</span>
            <select name="thang">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= $thang === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>
            <span>Năm</span>
            <select name="nam">
                <?php for ($y = 2024; $y <= $max_year; $y++): ?>
                <option value="<?= $y ?>" <?= $nam === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <button type="submit"><i class="fa fa-filter" aria-hidden="true"></i> Lọc báo cáo</button>
    </form>

    <section class="admin-revenue-panel admin-revenue-chart-panel no-print">
        <header class="admin-revenue-panel-heading">
            <div>
                <h3>Doanh thu theo ngày</h3>
                <p>Tháng <?= $thang ?>/<?= $nam ?></p>
            </div>
            <span class="admin-revenue-panel-icon"><i class="fa fa-chart-column" aria-hidden="true"></i></span>
        </header>
        <div class="admin-revenue-chart-wrap">
            <canvas id="admin-revenue-chart" aria-label="Biểu đồ doanh thu theo ngày"></canvas>
        </div>
    </section>

    <?php $cnt_cho = $pending_total; ?>
    <section class="admin-revenue-panel admin-revenue-pending">
        <header class="admin-revenue-panel-heading">
            <div>
                <h3>Giao dịch chờ xác nhận</h3>
                <p>Các khoản chuyển khoản cần được kiểm tra và xử lý.</p>
            </div>
            <span class="admin-revenue-count"><?= (int)$cnt_cho ?></span>
        </header>
        <?php if ($cnt_cho === 0): ?>
        <div class="admin-revenue-empty">
            <span><i class="fa fa-circle-check" aria-hidden="true"></i></span>
            <div>
                <strong>Không có giao dịch nào chờ xác nhận.</strong>
                <p>Các yêu cầu thanh toán mới sẽ hiển thị tại đây.</p>
            </div>
        </div>
        <?php else: ?>
        <div class="admin-revenue-pending-list">
            <?php while ($p = mysqli_fetch_assoc($cho_xn)): ?>
            <article class="admin-revenue-payment">
                <div class="admin-revenue-payment-info">
                    <strong><?= htmlspecialchars($p['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($p['phone_benhnhan'] ?? 'Chưa có số điện thoại', ENT_QUOTES, 'UTF-8') ?></span>
                    <div class="admin-revenue-payment-meta">
                        <span class="admin-revenue-visit-type <?= ($p['loai_kham'] ?? '') === 'truc_tuyen' ? 'is-video' : 'is-clinic' ?>">
                            <?= ($p['loai_kham'] ?? '') === 'truc_tuyen' ? 'Video' : 'Tại phòng' ?>
                        </span>
                        <span><i class="fa fa-calendar" aria-hidden="true"></i> <?= !empty($p['ngay_kham']) ? date('d/m/Y', strtotime($p['ngay_kham'])) : 'Chưa có ngày khám' ?></span>
                        <span>BS. <?= htmlspecialchars($p['ten_bacsi'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php if (!empty($p['ma_giao_dich'])): ?>
                    <span class="admin-revenue-transaction-id">Mã GD: <code><?= htmlspecialchars($p['ma_giao_dich'], ENT_QUOTES, 'UTF-8') ?></code></span>
                    <?php endif; ?>
                    <span class="admin-revenue-submitted-at"><i class="fa fa-clock" aria-hidden="true"></i> Gửi lúc <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></span>
                </div>
                <div class="admin-revenue-payment-actions">
                    <strong><?= number_format($p['so_tien'], 0, ',', '.') ?>đ</strong>
                    <div>
                        <form method="POST" onsubmit="return confirm('Xác nhận đã nhận được chuyển khoản?')">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" name="xac_nhan" class="admin-revenue-confirm">
                                <i class="fa fa-check" aria-hidden="true"></i> Xác nhận nhận tiền
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Từ chối giao dịch này?')">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" name="tu_choi" class="admin-revenue-reject">
                                <i class="fa fa-xmark" aria-hidden="true"></i> Từ chối
                            </button>
                        </form>
                        <a href="/CN/admin/invoice.php?id=<?= (int)$p['id_lichhen'] ?>" target="_blank" rel="noopener" class="admin-revenue-invoice">
                            <i class="fa fa-file-invoice" aria-hidden="true"></i> Hóa đơn
                        </a>
                    </div>
                </div>
            </article>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
        <?= medbookAdminPaginationLinks($pending_pagination, [
            'thang' => $thang,
            'nam' => $nam,
            'history_page' => $history_pagination['page'],
        ], 'pending_page') ?>
    </section>

    <?php $history_count = $history_total; ?>
    <section class="admin-revenue-panel admin-revenue-history">
        <header class="admin-revenue-panel-heading">
            <div>
                <h3>Lịch sử giao dịch</h3>
                <p>Danh sách giao dịch trong tháng <?= $thang ?>/<?= $nam ?>.</p>
            </div>
            <span class="admin-revenue-count"><?= (int)$history_count ?></span>
        </header>
        <div class="admin-revenue-history-wrap">
            <table class="admin-revenue-table">
                <thead>
                    <tr>
                        <th>Mã lịch hẹn</th>
                        <th>Bệnh nhân</th>
                        <th>Bác sĩ</th>
                        <th>Ngày</th>
                        <th>Số tiền</th>
                        <th>Mã giao dịch</th>
                        <th>Trạng thái</th>
                        <th class="no-print">Hóa đơn</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($history_count === 0): ?>
                    <tr><td colspan="8" class="admin-revenue-no-history">Không có giao dịch trong tháng này.</td></tr>
                <?php else: ?>
                <?php while ($gd = mysqli_fetch_assoc($lich_su)):
                    $st_map = [
                        'cho_xu_ly' => ['is-warning', 'Chờ xác nhận'],
                        'thanh_cong' => ['is-success', 'Đã xác nhận'],
                        'that_bai' => ['is-danger', 'Từ chối'],
                        'hoan_tien' => ['is-info', 'Hoàn tiền'],
                    ];
                    $st = $st_map[$gd['trang_thai']] ?? ['is-secondary', $gd['trang_thai']];
                ?>
                    <tr>
                        <td class="admin-revenue-appointment-id"><?= htmlspecialchars($gd['ma_lichhen'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($gd['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($gd['ten_bacsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= date('d/m/Y', strtotime($gd['created_at'])) ?></td>
                        <td class="admin-revenue-amount"><?= number_format($gd['so_tien'], 0, ',', '.') ?>đ</td>
                        <td><code><?= htmlspecialchars($gd['ma_giao_dich'] ?? '—', ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><span class="admin-revenue-status <?= htmlspecialchars($st[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($st[1], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="no-print">
                            <a href="/CN/admin/invoice.php?id=<?= (int)$gd['id_lichhen'] ?>" target="_blank" rel="noopener" class="admin-revenue-invoice-icon" aria-label="Xem hóa đơn">
                                <i class="fa fa-file-invoice" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= medbookAdminPaginationLinks($history_pagination, [
            'thang' => $thang,
            'nam' => $nam,
            'pending_page' => $pending_pagination['page'],
        ], 'history_page') ?>
        <div class="admin-revenue-history-footer">
            <?= $history_count > 0
                ? 'Hiển thị ' . (int)$history_pagination['from'] . '–' . (int)$history_pagination['to'] . ' trong ' . (int)$history_count . ' giao dịch'
                : 'Không có kết quả để hiển thị' ?>
        </div>
    </section>
</main>

<footer class="admin-revenue-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>

<script>
new Chart(document.getElementById('admin-revenue-chart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Doanh thu (đ)',
            data: <?= json_encode($chart_data) ?>,
            backgroundColor: 'rgba(25,101,232,.16)',
            borderColor: '#1965e8',
            borderWidth: 1,
            borderRadius: 5,
        }]
    },
    options: {
        maintainAspectRatio: false,
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y.toLocaleString('vi-VN') + 'đ' } }
        },
        scales: {
            y: { beginAtZero: true, ticks: { callback: value => value.toLocaleString('vi-VN') + 'đ' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
</body>
</html>
