<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý bệnh nhân - Admin</title>
    <link rel="stylesheet" href="/CN/style.css?v=32" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-patients-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN TRỊ NGƯỜI DÙNG</p>
            <h2 class="page-title">Quản lý bệnh nhân</h2>
            <p class="page-subtitle">Tra cứu thông tin liên hệ, hoạt động khám và trạng thái tài khoản bệnh nhân.</p>
        </div>
    </div>

    <div class="stats-grid admin-patient-stats">
        <div class="stat-card">
            <span class="admin-patient-stat-icon is-blue"><i class="fa fa-users"></i></span>
            <div><p>Tổng bệnh nhân</p><strong><?= (int)$patient_summary['total'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-patient-stat-icon is-green"><i class="fa fa-shield-halved"></i></span>
            <div><p>Tài khoản hoạt động</p><strong><?= (int)$patient_summary['active_users'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-patient-stat-icon is-purple"><i class="fa fa-calendar-check"></i></span>
            <div><p>Tổng lịch hẹn</p><strong><?= (int)$patient_summary['appointments'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-patient-stat-icon is-cyan"><i class="fa fa-circle-check"></i></span>
            <div><p>Đã khám</p><strong><?= (int)$patient_summary['completed'] ?></strong></div>
        </div>
    </div>

    <form method="GET" action="" class="admin-patient-filters">
        <label class="admin-patient-search">
            <span>Tìm kiếm</span>
            <span class="admin-patient-search-field">
                <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="search" placeholder="Tìm theo tên, email hoặc số điện thoại" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </span>
        </label>
        <label class="admin-patient-status-filter">
            <span>Trạng thái tài khoản</span>
            <span class="admin-patient-select-field">
                <select name="status">
                    <option value="">Tất cả trạng thái</option>
                    <option value="hoatdong" <?= $status_filter === 'hoatdong' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="khoa" <?= $status_filter === 'khoa' ? 'selected' : '' ?>>Bị khóa</option>
                </select>
            </span>
        </label>
        <button type="submit" class="admin-patient-submit">
            <i class="fa fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm
        </button>
    </form>

    <section class="admin-patient-list">
        <header class="admin-patient-list-heading">
            <h3>Danh sách bệnh nhân</h3>
            <span><?= (int)$patient_count ?> bệnh nhân</span>
        </header>
        <div class="admin-patient-table-wrap">
            <table class="admin-patient-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Họ tên</th>
                        <th>Email / SĐT</th>
                        <th>Giới tính</th>
                        <th>Ngày đăng ký</th>
                        <th>Lịch hẹn</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($patient_count === 0): ?>
                    <tr><td colspan="8" class="admin-patient-empty">Không có bệnh nhân phù hợp với tìm kiếm và bộ lọc.</td></tr>
                <?php else: ?>
                <?php $i = $patient_pagination['offset'] + 1; foreach ($list as $bn):
                    $account_active = $bn['trangthai'] === 'hoatdong';
                ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td>
                            <div class="admin-patient-name"><?= htmlspecialchars($bn['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="admin-patient-username"><?= htmlspecialchars($bn['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td>
                            <div class="admin-patient-email"><?= htmlspecialchars($bn['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="admin-patient-phone"><?= htmlspecialchars($bn['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td><?= htmlspecialchars($bn['gender'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= date('d/m/Y', strtotime($bn['created_at'])) ?></td>
                        <td>
                            <div class="admin-patient-appointment-counts">
                                <span class="is-total"><?= (int)$bn['so_lichhen'] ?> tổng</span>
                                <span class="is-completed"><?= (int)$bn['da_kham'] ?> đã khám</span>
                            </div>
                        </td>
                        <td>
                            <span class="admin-patient-account <?= $account_active ? 'is-active' : 'is-locked' ?>">
                                <?= $account_active ? 'Hoạt động' : 'Bị khóa' ?>
                            </span>
                        </td>
                        <td>
                            <a href="?toggle=<?= (int)$bn['id'] ?>" class="admin-patient-toggle" aria-label="<?= $account_active ? 'Khóa tài khoản bệnh nhân' : 'Mở khóa tài khoản bệnh nhân' ?>" title="<?= $account_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>"
                               onclick="return confirm('<?= $account_active ? 'Khóa' : 'Mở khóa' ?> tài khoản bệnh nhân này?')">
                                <i class="fa <?= $account_active ? 'fa-lock' : 'fa-lock-open' ?>" aria-hidden="true"></i>
                                <span><?= $account_active ? 'Khóa' : 'Mở khóa' ?></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= medbookAdminPaginationLinks($patient_pagination, [
            'url' => 'admin/benh-nhan',
            'search' => $search,
            'status' => $status_filter,
        ]) ?>
        <div class="admin-patient-list-footer">
            <?php if ($patient_count > 0): ?>
            Hiển thị <?= (int)$patient_pagination['from'] ?>–<?= (int)$patient_pagination['to'] ?> trong tổng số <?= (int)$patient_count ?> bệnh nhân
            <?php else: ?>
            Không có kết quả để hiển thị
            <?php endif; ?>
        </div>
    </section>

    <aside class="admin-patient-notice">
        <span><i class="fa fa-shield-halved" aria-hidden="true"></i></span>
        <div>
            <h3>Lưu ý khi quản lý tài khoản bệnh nhân</h3>
            <p>Đối chiếu tên, email và số điện thoại trước khi khóa tài khoản. Chỉ sử dụng thông tin bệnh nhân cho công việc quản trị được phép.</p>
        </div>
    </aside>
</main>

<footer class="admin-patients-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
</body>
</html>
