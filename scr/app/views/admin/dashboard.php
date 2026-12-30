<?php
$pending_bs_count = count($pending_bs);
$recent_lh_count = count($recent_lh);
$weekdays = ['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'];
$today_label = $weekdays[(int)date('N') - 1] . ', ' . date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Admin - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=32" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-dashboard-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">TỔNG QUAN HỆ THỐNG</p>
            <h2 class="page-title">Dashboard quản trị</h2>
            <p class="page-subtitle">Theo dõi hoạt động hệ thống, xác thực bác sĩ và tình hình tài chính.</p>
        </div>
        <div class="page-date"><i class="fa fa-calendar"></i> <?= $today_label ?></div>
    </div>

    <div class="stats-grid admin-dashboard-stats">
        <div class="stat-card">
            <span class="admin-dashboard-stat-icon is-blue"><i class="fa fa-user-doctor"></i></span>
            <div><p>Tổng bác sĩ</p><strong><?= $tong_bacsi ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-dashboard-stat-icon is-orange"><i class="fa fa-clock"></i></span>
            <div><p>Chờ xác thực</p><strong><?= $cho_xac_thuc ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-dashboard-stat-icon is-green"><i class="fa fa-users"></i></span>
            <div><p>Bệnh nhân</p><strong><?= $tong_benhnhan ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-dashboard-stat-icon is-purple"><i class="fa fa-calendar-check"></i></span>
            <div><p>Lịch hôm nay</p><strong><?= $lichhen_hom_nay ?></strong></div>
        </div>
    </div>

    <div class="admin-dashboard-overview">
        <section class="admin-dashboard-revenue">
            <div class="admin-dashboard-revenue-heading">
                <span>Doanh thu tháng này</span>
                <i class="fa fa-wallet" aria-hidden="true"></i>
            </div>
            <strong><?= number_format($doanh_thu_thang, 0, ',', '.') ?>đ</strong>
            <span class="admin-dashboard-revenue-period">Tháng <?= date('n/Y') ?></span>
            <a href="<?= htmlspecialchars(medbookUrl('admin/doanh-thu.php'), ENT_QUOTES, 'UTF-8') ?>" class="admin-dashboard-revenue-link">
                Xem báo cáo
            </a>
        </section>

        <section class="admin-dashboard-pending">
            <header>
                <h3>Chờ xác thực</h3>
                <span class="admin-dashboard-pending-count"><?= (int)$cho_xac_thuc ?></span>
                <a href="bacsi.php?filter=cho_duyet">Xem tất cả</a>
            </header>
            <div class="admin-dashboard-pending-list">
                <?php if ($pending_bs_count === 0): ?>
                <div class="admin-dashboard-pending-empty">
                    <span><i class="fa fa-circle-check" aria-hidden="true"></i></span>
                    <div>
                        <strong>Không có bác sĩ chờ xác thực</strong>
                        <p>Hồ sơ mới sẽ hiển thị tại đây.</p>
                    </div>
                </div>
                <?php else: ?>
                <?php foreach ($pending_bs as $bs): ?>
                <div class="admin-dashboard-pending-doctor">
                    <div>
                        <strong><?= htmlspecialchars($bs['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars($bs['ten_ck'] ?? 'Chưa chọn chuyên khoa', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="admin-dashboard-pending-actions">
                        <a href="bacsi.php?xac_thuc=<?= (int)$bs['id'] ?>" aria-label="Xác thực bác sĩ">
                            <i class="fa fa-check" aria-hidden="true"></i>
                        </a>
                        <a href="bacsi.php?tu_choi=<?= (int)$bs['id'] ?>" aria-label="Từ chối bác sĩ">
                            <i class="fa fa-xmark" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="admin-dashboard-appointments">
        <header class="admin-dashboard-section-heading">
            <h3>Lịch hẹn gần đây</h3>
            <span><?= $recent_lh_count ?> lịch hẹn</span>
        </header>
        <div class="admin-dashboard-table-wrap">
            <table class="admin-dashboard-appointment-table">
                <thead>
                    <tr>
                        <th>Bệnh nhân</th>
                        <th>Bác sĩ</th>
                        <th>Ngày khám</th>
                        <th>Hình thức</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recent_lh_count === 0): ?>
                    <tr><td colspan="5" class="admin-dashboard-no-appointments">Chưa có lịch hẹn nào.</td></tr>
                <?php else: ?>
                <?php foreach ($recent_lh as $lh):
                    $badge_map = [
                        'cho_xac_nhan' => ['is-warning', 'Chờ xác nhận'],
                        'da_xac_nhan'  => ['is-success', 'Đã xác nhận'],
                        'da_huy'       => ['is-danger', 'Đã hủy'],
                        'hoan_thanh'   => ['is-primary', 'Hoàn thành'],
                    ];
                    $b = $badge_map[$lh['trangthai']] ?? ['is-secondary', $lh['trangthai']];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($lh['ten_benhnhan'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($lh['ten_bacsi'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= date('d/m/Y', strtotime($lh['ngay_kham'])) ?></td>
                        <td>
                            <span class="admin-dashboard-appointment-type <?= $lh['loai_kham'] === 'truc_tuyen' ? 'is-video' : 'is-clinic' ?>">
                                <i class="fa <?= $lh['loai_kham'] === 'truc_tuyen' ? 'fa-video' : 'fa-hospital' ?>" aria-hidden="true"></i>
                                <?= $lh['loai_kham'] === 'truc_tuyen' ? 'Video' : 'Tại phòng' ?>
                            </span>
                        </td>
                        <td><span class="admin-dashboard-status <?= htmlspecialchars($b[0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($b[1], ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                        <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-dashboard-shortcuts">
        <h3>Truy cập quản trị</h3>
        <div class="admin-dashboard-shortcut-grid">
            <a href="bacsi.php" class="admin-dashboard-shortcut">
                <span class="admin-dashboard-shortcut-icon"><i class="fa fa-user-doctor" aria-hidden="true"></i></span>
                <span><strong>Quản lý bác sĩ</strong><small>Duyệt hồ sơ và quản lý bác sĩ.</small></span>
            </a>
            <a href="benh-nhan.php" class="admin-dashboard-shortcut">
                <span class="admin-dashboard-shortcut-icon"><i class="fa fa-users" aria-hidden="true"></i></span>
                <span><strong>Quản lý bệnh nhân</strong><small>Tra cứu danh sách bệnh nhân.</small></span>
            </a>
            <a href="chuyenkhoa.php" class="admin-dashboard-shortcut">
                <span class="admin-dashboard-shortcut-icon"><i class="fa fa-list" aria-hidden="true"></i></span>
                <span><strong>Quản lý chuyên khoa</strong><small>Quản lý danh mục chuyên khoa.</small></span>
            </a>
        </div>
    </section>
</main>

<footer class="admin-dashboard-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
</body>
</html>
