<?php
require_once '../check_admin.php';
require_once '../ketnoi.php';
require_once 'includes/pagination.php';

// Khóa/mở tài khoản
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT trangthai FROM users WHERE id=$uid AND role='benhnhan'"));
    if ($cur) {
        $new = $cur['trangthai'] === 'hoatdong' ? 'khoa' : 'hoatdong';
        mysqli_query($conn, "UPDATE users SET trangthai='$new' WHERE id=$uid");
    }
    header("Location: benh-nhan.php");
    exit();
}

$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
if (!in_array($status_filter, ['', 'hoatdong', 'khoa'], true)) {
    $status_filter = '';
}

$conditions = ["u.role='benhnhan'"];
if ($search !== '') {
    $safe_search = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(u.fullname LIKE '%$safe_search%' OR u.email LIKE '%$safe_search%' OR u.phone LIKE '%$safe_search%')";
}
if ($status_filter !== '') {
    $conditions[] = "u.trangthai='$status_filter'";
}
$where = 'WHERE ' . implode(' AND ', $conditions);

$patient_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users u $where");
$patient_count = (int)mysqli_fetch_assoc($patient_count_result)['total'];
$patient_pagination = medbookAdminPaginationState($patient_count, $_GET['page'] ?? 1);
$list = mysqli_query($conn, "SELECT u.*,
    COUNT(l.id) as so_lichhen,
    SUM(CASE WHEN l.trangthai='hoan_thanh' THEN 1 ELSE 0 END) as da_kham
    FROM users u
    LEFT JOIN lichhen l ON u.id = l.id_benhnhan
    $where
    GROUP BY u.id
    ORDER BY u.created_at DESC
    LIMIT {$patient_pagination['per_page']} OFFSET {$patient_pagination['offset']}");
$patient_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
    COUNT(DISTINCT u.id) AS total,
    SUM(CASE WHEN u.trangthai = 'hoatdong' THEN 1 ELSE 0 END) AS active_users,
    COUNT(l.id) AS appointments,
    SUM(CASE WHEN l.trangthai = 'hoan_thanh' THEN 1 ELSE 0 END) AS completed
    FROM users u LEFT JOIN lichhen l ON u.id = l.id_benhnhan
    WHERE u.role = 'benhnhan'"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý bệnh nhân - Admin</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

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
                <?php $i = $patient_pagination['offset'] + 1; while ($bn = mysqli_fetch_assoc($list)):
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
                <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= medbookAdminPaginationLinks($patient_pagination, [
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
