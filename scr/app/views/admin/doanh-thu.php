<?php
$currentRevenue = (float)($summary['revenue'] ?? 0);
$previousRevenue = (float)$previous_revenue;
$successfulTransactions = (int)($summary['transactions'] ?? 0);
$averageTransaction = (float)($summary['average_amount'] ?? 0);
$grossRevenue = (float)($summary['gross_revenue'] ?? 0);
$refundedAmount = (float)($summary['refunded'] ?? 0);
if ($previousRevenue > 0) {
    $revenueChange = (($currentRevenue - $previousRevenue) / $previousRevenue) * 100;
    $changeLabel = sprintf('%+.1f%%', $revenueChange);
    $changeClass = $revenueChange > 0 ? 'is-positive' : ($revenueChange < 0 ? 'is-negative' : 'is-neutral');
} elseif ($currentRevenue > 0) {
    $changeLabel = 'Mới phát sinh';
    $changeClass = 'is-positive';
} else {
    $changeLabel = '0.0%';
    $changeClass = 'is-neutral';
}
$specialtyLabels = array_map(static function (array $row): string {
    return (string)$row['specialty'];
}, $specialty_revenue);
$specialtyAmounts = array_map(static function (array $row): float {
    return (float)$row['revenue'];
}, $specialty_revenue);
$specialtyCounts = array_map(static function (array $row): int {
    return (int)$row['transactions'];
}, $specialty_revenue);
$csvUrl = medbookUrl('admin/doanh-thu.php') . '?' . http_build_query([
    'thang' => $thang,
    'nam' => $nam,
    'export' => 'csv',
]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doanh thu - Admin</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(medbookUrl('style.css?v=32'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-revenue-page admin-report-page">
    <header class="page-heading">
        <div>
            <p class="page-eyebrow">BÁO CÁO TÀI CHÍNH</p>
            <h2 class="page-title">Doanh thu</h2>
            <p class="page-subtitle">Tổng hợp các giao dịch đã thanh toán theo tháng và năm.</p>
        </div>
        <div class="admin-report-actions no-print">
            <a class="admin-report-action" href="#" onclick="window.print(); return false;">
                <i class="fa fa-print" aria-hidden="true"></i> In báo cáo
            </a>
            <a class="admin-report-action is-primary" href="<?= htmlspecialchars($csvUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa fa-file-csv" aria-hidden="true"></i> Xuất CSV
            </a>
        </div>
    </header>

    <form method="GET" action="<?= htmlspecialchars(medbookUrl('admin/doanh-thu.php'), ENT_QUOTES, 'UTF-8') ?>" class="admin-report-filter no-print">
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
        <button type="submit"><i class="fa fa-filter" aria-hidden="true"></i> Áp dụng</button>
    </form>

    <section class="admin-report-kpis" aria-label="Chỉ số doanh thu">
        <article class="admin-report-kpi">
            <span class="admin-report-kpi-icon is-green"><i class="fa fa-sack-dollar" aria-hidden="true"></i></span>
            <div>
                <span>Doanh thu ròng tháng <?= (int)$thang ?>/<?= (int)$nam ?></span>
                <strong><?= number_format($currentRevenue, 0, ',', '.') ?>đ</strong>
            </div>
        </article>
        <article class="admin-report-kpi">
            <span class="admin-report-kpi-icon is-blue"><i class="fa fa-chart-line" aria-hidden="true"></i></span>
            <div>
                <span>So với tháng trước</span>
                <strong class="admin-report-change <?= $changeClass ?>"><?= htmlspecialchars($changeLabel, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </article>
        <article class="admin-report-kpi">
            <span class="admin-report-kpi-icon is-purple"><i class="fa fa-receipt" aria-hidden="true"></i></span>
            <div>
                <span>Giao dịch thành công</span>
                <strong><?= number_format($successfulTransactions, 0, ',', '.') ?></strong>
            </div>
        </article>
        <article class="admin-report-kpi">
            <span class="admin-report-kpi-icon is-orange"><i class="fa fa-calculator" aria-hidden="true"></i></span>
            <div>
                <span>Giá trị trung bình/giao dịch</span>
                <strong><?= number_format($averageTransaction, 0, ',', '.') ?>đ</strong>
            </div>
        </article>
        <article class="admin-report-kpi">
            <span class="admin-report-kpi-icon is-purple"><i class="fa fa-rotate-left" aria-hidden="true"></i></span>
            <div>
                <span>Hoàn tiền trong tháng</span>
                <strong><?= number_format($refundedAmount, 0, ',', '.') ?>đ</strong>
            </div>
        </article>
    </section>
    <p class="admin-report-refund-note">
        Đã thu: <?= number_format($grossRevenue, 0, ',', '.') ?>đ
        − Đã hoàn: <?= number_format($refundedAmount, 0, ',', '.') ?>đ
        = Doanh thu ròng: <?= number_format($currentRevenue, 0, ',', '.') ?>đ.
    </p>

    <section class="admin-report-panel admin-report-daily">
        <header class="admin-report-panel-heading">
            <div>
                <h3>Doanh thu theo ngày</h3>
                <p>Tháng <?= (int)$thang ?>/<?= (int)$nam ?> · gồm mọi giao dịch đã thanh toán</p>
            </div>
            <span class="admin-report-panel-icon"><i class="fa fa-chart-column" aria-hidden="true"></i></span>
        </header>
        <div class="admin-report-daily-chart">
            <canvas id="admin-revenue-daily-chart" aria-label="Biểu đồ doanh thu và số giao dịch theo ngày"></canvas>
        </div>
    </section>

    <div class="admin-report-lower-grid">
        <section class="admin-report-panel">
            <header class="admin-report-panel-heading">
                <div>
                    <h3>Doanh thu theo chuyên khoa</h3>
                    <p>Phân bổ giao dịch thành công trong tháng đã chọn.</p>
                </div>
                <span class="admin-report-panel-icon"><i class="fa fa-chart-pie" aria-hidden="true"></i></span>
            </header>
            <?php if ($specialty_revenue): ?>
            <div class="admin-report-specialty-chart">
                <canvas id="admin-revenue-specialty-chart" aria-label="Biểu đồ doanh thu theo chuyên khoa"></canvas>
            </div>
            <?php else: ?>
            <div class="admin-report-empty">
                <i class="fa fa-chart-pie" aria-hidden="true"></i>
                <span>Chưa có doanh thu theo chuyên khoa trong tháng này.</span>
            </div>
            <?php endif; ?>
        </section>

        <section class="admin-report-panel">
            <header class="admin-report-panel-heading">
                <div>
                    <h3>Top 5 bác sĩ theo doanh thu</h3>
                    <p>Giao dịch thành công trong tháng đã chọn.</p>
                </div>
                <span class="admin-report-panel-icon"><i class="fa fa-user-doctor" aria-hidden="true"></i></span>
            </header>
            <?php if ($top_doctors): ?>
            <div class="admin-report-table-wrap">
                <table class="admin-report-top-table">
                    <thead>
                        <tr><th>#</th><th>Bác sĩ</th><th>Chuyên khoa</th><th>Giao dịch</th><th>Doanh thu</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($top_doctors as $index => $doctor): ?>
                        <tr>
                            <td><span class="admin-report-rank"><?= (int)$index + 1 ?></span></td>
                            <td><strong><?= htmlspecialchars($doctor['doctor_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($doctor['specialty'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((int)$doctor['transactions'], 0, ',', '.') ?></td>
                            <td class="admin-report-money"><?= number_format((float)$doctor['revenue'], 0, ',', '.') ?>đ</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="admin-report-empty">
                <i class="fa fa-user-doctor" aria-hidden="true"></i>
                <span>Chưa có giao dịch thành công để xếp hạng.</span>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<footer class="admin-revenue-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>

<script>
const dailyCanvas = document.getElementById('admin-revenue-daily-chart');
if (dailyCanvas && typeof Chart !== 'undefined') {
    new Chart(dailyCanvas, {
        type: 'bar',
        data: {
            labels: <?= json_encode($daily_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            datasets: [{
                label: 'Doanh thu',
                data: <?= json_encode($daily_revenue) ?>,
                transactionCounts: <?= json_encode($daily_counts) ?>,
                backgroundColor: 'rgba(25,101,232,.2)',
                borderColor: '#1965e8',
                borderWidth: 1,
                borderRadius: 5,
                yAxisID: 'y'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {display: false},
                tooltip: {
                    callbacks: {
                        label: context => ' ' + context.parsed.y.toLocaleString('vi-VN') + 'đ · '
                            + (context.dataset.transactionCounts[context.dataIndex] || 0) + ' giao dịch'
                    }
                }
            },
            scales: {
                y: {beginAtZero: true, ticks: {callback: value => value.toLocaleString('vi-VN') + 'đ'}},
                x: {
                    grid: {display: false},
                    ticks: {
                        autoSkip: false,
                        callback: function(value) {
                            const label = this.getLabelForValue(value);
                            return Number(label.split('/')[0]) % 2 === 0 ? label : '';
                        }
                    }
                }
            }
        }
    });
}

const specialtyCanvas = document.getElementById('admin-revenue-specialty-chart');
if (specialtyCanvas && typeof Chart !== 'undefined') {
    new Chart(specialtyCanvas, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($specialtyLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            datasets: [{
                data: <?= json_encode($specialtyAmounts) ?>,
                transactionCounts: <?= json_encode($specialtyCounts) ?>,
                backgroundColor: ['#1965e8', '#22a06b', '#f0a52b', '#8464d8', '#e16b71', '#28a7bb', '#55738f', '#b57a38'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {position: 'bottom', labels: {boxWidth: 12, padding: 14}},
                tooltip: {
                    callbacks: {
                        label: context => ' ' + context.label + ': ' + context.parsed.toLocaleString('vi-VN')
                            + 'đ · ' + (context.dataset.transactionCounts[context.dataIndex] || 0) + ' giao dịch'
                    }
                }
            }
        }
    });
}
</script>
</body>
</html>
