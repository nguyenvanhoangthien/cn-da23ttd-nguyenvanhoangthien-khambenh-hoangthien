<?php
$msg_map = [
    'xac_thuc_ok' => ['success', 'Đã xác thực bác sĩ!'],
    'tu_choi_ok' => ['danger', 'Đã từ chối bác sĩ.'],
];
$message_key = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$m = $msg_map[$message_key] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý bác sĩ - Admin</title>
    <link rel="stylesheet" href="/CN/style.css?v=32" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../admin/includes/navbar.php'; ?>

<main class="page-shell role-page admin-doctors-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN TRỊ ĐỘI NGŨ Y TẾ</p>
            <h2 class="page-title">Quản lý bác sĩ</h2>
            <p class="page-subtitle">Theo dõi hồ sơ chuyên môn, trạng thái xác thực và tài khoản bác sĩ.</p>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
    <?php $msg_map = ['xac_thuc_ok'=>['success','Đã xác thực bác sĩ!'],'tu_choi_ok'=>['danger','Đã từ chối bác sĩ.']]; ?>
    <?php $m = $msg_map[$_GET['msg']] ?? null; if ($m): ?>
    <div class="alert alert-<?= $m[0] ?>"><i class="fa fa-circle-check"></i> <?= $m[1] ?></div>
    <?php endif; endif; ?>

    <div class="stats-grid admin-doctor-stats">
        <div class="stat-card blue">
            <span class="admin-doctor-stat-icon is-blue"><i class="fa fa-user-doctor"></i></span>
            <div><p>Tổng bác sĩ</p><strong><?= (int)$doctor_summary['total'] ?></strong></div>
        </div>
        <div class="stat-card orange">
            <span class="admin-doctor-stat-icon is-orange"><i class="fa fa-clock"></i></span>
            <div><p>Chờ xác thực</p><strong><?= (int)$doctor_summary['pending'] ?></strong></div>
        </div>
        <div class="stat-card green">
            <span class="admin-doctor-stat-icon is-green"><i class="fa fa-circle-check"></i></span>
            <div><p>Đã xác thực</p><strong><?= (int)$doctor_summary['verified'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="admin-doctor-stat-icon is-purple"><i class="fa fa-shield-halved"></i></span>
            <div><p>Tài khoản hoạt động</p><strong><?= (int)$doctor_summary['active_users'] ?></strong></div>
        </div>
    </div>

    <div class="admin-doctor-tab-row">
        <nav class="admin-doctor-tabs" aria-label="Lọc theo trạng thái xác thực">
        <?php
        $filters = [
            'all' => ['Tất cả', (int)$doctor_summary['total']],
            'cho_duyet' => ['Chờ xác thực', (int)$doctor_summary['pending']],
            'da_xac_thuc' => ['Đã xác thực', (int)$doctor_summary['verified']],
        ];
        $filter_params = [
            'search' => $search,
            'specialty' => $specialty_filter,
            'account' => $account_filter,
        ];
        foreach ($filters as $k => [$v, $count]):
            $filter_query = $filter_params;
            $filter_query['filter'] = $k;
        ?>
        <a href="?<?= htmlspecialchars(http_build_query($filter_query), ENT_QUOTES, 'UTF-8') ?>" class="admin-doctor-tab<?= $filter === $k ? ' is-active' : '' ?>">
            <?= $v ?><span><?= $count ?></span>
        </a>
        <?php endforeach; ?>
        </nav>
        <span class="admin-doctor-list-count"><?= (int)$bacsi_count ?> bác sĩ trong danh sách</span>
    </div>

    <form method="GET" class="admin-doctor-filters">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
        <label class="admin-doctor-search">
            <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm tên bác sĩ hoặc email">
        </label>
        <label class="admin-doctor-select">
            <span class="visually-hidden">Lọc theo chuyên khoa</span>
            <select name="specialty" onchange="this.form.submit()">
                <option value="0">Tất cả chuyên khoa</option>
                <?php foreach ($chuyenkhoa_list as $chuyenkhoa): ?>
                <option value="<?= (int)$chuyenkhoa['id'] ?>" <?= $specialty_filter === (int)$chuyenkhoa['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($chuyenkhoa['ten'], ENT_QUOTES, 'UTF-8') ?>
                </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="admin-doctor-select">
            <span class="visually-hidden">Lọc theo trạng thái tài khoản</span>
            <select name="account" onchange="this.form.submit()">
                <option value="">Tất cả tài khoản</option>
                <option value="hoatdong" <?= $account_filter === 'hoatdong' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="khoa" <?= $account_filter === 'khoa' ? 'selected' : '' ?>>Bị khóa</option>
            </select>
        </label>
        <a href="bacsi.php" class="admin-doctor-reset">Đặt lại</a>
    </form>

    <section class="admin-doctor-list">
        <header class="admin-doctor-list-heading">
            <h3>Danh sách bác sĩ</h3>
            <span><?= (int)$bacsi_count ?> bác sĩ</span>
        </header>
        <div class="admin-doctor-table-wrap">
            <table class="admin-doctor-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Bác sĩ</th>
                        <th>Chuyên khoa</th>
                        <th>Nơi công tác</th>
                        <th>Giá khám</th>
                        <th>Xác thực</th>
                        <th>Tài khoản</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($bacsi_count === 0): ?>
                    <tr><td colspan="8" class="admin-doctor-empty">Không có bác sĩ phù hợp với bộ lọc.</td></tr>
                <?php else: ?>
                <?php $i = $bacsi_pagination['offset'] + 1; foreach ($bacsi_list as $bs):
                    $xt_map = [
                        'cho_duyet' => ['is-warning', 'Chờ xác thực', 'fa-clock'],
                        'da_xac_thuc' => ['is-success', 'Đã xác thực', 'fa-circle-check'],
                        'tu_choi' => ['is-danger', 'Từ chối', 'fa-circle-xmark'],
                    ];
                    $xt = $xt_map[$bs['xac_thuc']] ?? ['is-secondary', $bs['xac_thuc'], 'fa-circle'];
                    $account_active = ($bs['user_status'] ?? '') === 'hoatdong';
                ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td>
                            <div class="admin-doctor-name"><?= htmlspecialchars($bs['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="admin-doctor-email"><?= htmlspecialchars($bs['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="admin-doctor-degree"><?= htmlspecialchars($bs['hoc_vi'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td><?= htmlspecialchars($bs['ten_ck'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(mb_substr($bs['noi_cong_tac'] ?? '—', 0, 30, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="admin-doctor-fee"><?= number_format($bs['gia_kham'] ?? 0, 0, ',', '.') ?>đ</td>
                        <td>
                            <span class="admin-doctor-status <?= htmlspecialchars($xt[0], ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fa <?= htmlspecialchars($xt[2], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                <?= htmlspecialchars($xt[1], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <span class="admin-doctor-account <?= $account_active ? 'is-active' : 'is-locked' ?>">
                                <?= $account_active ? 'Hoạt động' : 'Bị khóa' ?>
                            </span>
                        </td>
                        <td>
                            <div class="admin-doctor-actions<?= $bs['xac_thuc'] === 'cho_duyet' ? ' is-pending' : '' ?>">
                                <?php if ($bs['xac_thuc'] === 'cho_duyet'): ?>
                                <a href="?xac_thuc=<?= (int)$bs['id'] ?>" class="admin-doctor-action is-verify" aria-label="Xác thực bác sĩ" title="Xác thực bác sĩ"
                                   onclick="return confirm('Xác thực bác sĩ này?')">
                                    <i class="fa fa-check" aria-hidden="true"></i><span>Xác thực</span>
                                </a>
                                <a href="?tu_choi=<?= (int)$bs['id'] ?>" class="admin-doctor-action is-reject" aria-label="Từ chối bác sĩ" title="Từ chối bác sĩ"
                                   onclick="return confirm('Từ chối bác sĩ này?')">
                                    <i class="fa fa-xmark" aria-hidden="true"></i><span>Từ chối</span>
                                </a>
                                <?php endif; ?>
                                <a href="?toggle_status=<?= (int)$bs['uid'] ?>" class="admin-doctor-action is-toggle" aria-label="<?= $account_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" title="<?= $account_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>"
                                   onclick="return confirm('<?= $account_active ? 'Khóa' : 'Mở khóa' ?> tài khoản bác sĩ này?')">
                                    <i class="fa <?= $account_active ? 'fa-lock' : 'fa-lock-open' ?>" aria-hidden="true"></i>
                                    <span><?= $account_active ? 'Khóa' : 'Mở khóa' ?></span>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= medbookAdminPaginationLinks($bacsi_pagination, [
            'url' => 'admin/bac-si',
            'filter' => $filter,
            'search' => $search,
            'specialty' => $specialty_filter,
            'account' => $account_filter,
        ]) ?>
        <div class="admin-doctor-list-footer">
            <?php if ($bacsi_count > 0): ?>
            Hiển thị <?= (int)$bacsi_pagination['from'] ?>–<?= (int)$bacsi_pagination['to'] ?> trong tổng số <?= (int)$bacsi_count ?> bác sĩ
            <?php else: ?>
            Không có kết quả để hiển thị
            <?php endif; ?>
        </div>
    </section>

    <aside class="admin-doctor-notice">
        <span><i class="fa fa-circle-info" aria-hidden="true"></i></span>
        <div>
            <h3>Lưu ý khi quản lý tài khoản</h3>
            <p>Đối chiếu họ tên và email trước khi khóa tài khoản bác sĩ. Trạng thái xác thực và trạng thái tài khoản được hiển thị riêng.</p>
        </div>
    </aside>
</main>

<footer class="admin-doctors-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
</body>
</html>
