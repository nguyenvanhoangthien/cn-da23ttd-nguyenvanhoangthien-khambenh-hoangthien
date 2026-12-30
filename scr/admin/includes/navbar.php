<?php
$pageByRoute = [
    'admin/dashboard' => 'index.php',
    'admin/bac-si' => 'bacsi.php',
    'admin/benh-nhan' => 'benh-nhan.php',
    'admin/chuyen-khoa' => 'chuyenkhoa.php',
    'admin/doanh-thu' => 'doanh-thu.php',
    'admin/thanh-toan' => 'thanh-toan.php',
];
$cur = $pageByRoute[$_GET['url'] ?? ''] ?? basename($_SERVER['PHP_SELF']);
$fullname = $_SESSION['fullname'] ?? 'Admin';
$pageTitles = [
    'index.php' => 'Dashboard',
    'bacsi.php' => 'Bác sĩ',
    'benh-nhan.php' => 'Bệnh nhân',
    'chuyenkhoa.php' => 'Chuyên khoa',
    'doanh-thu.php' => 'Doanh thu',
    'thanh-toan.php' => 'Thanh toán',
];
$currentPageTitle = $pageTitles[$cur] ?? 'Quản trị hệ thống';
?>
<header class="site-header site-header--admin">
    <div class="header-inner">
        <div class="header-brand">
            <img class="brand-mark" src="/CN/public/images/logo.svg" alt="" width="36" height="36">
            <div class="brand-text">
                <h1><span>Med</span><span>Book</span></h1>
                <span>Dành cho quản trị viên</span>
            </div>
        </div>
        <nav class="site-nav">
            <span class="nav-section-label">Quản trị hệ thống</span>
            <a href="/CN/admin/index.php" class="<?= $cur=='index.php'?'active':'' ?>">
                <i class="fa fa-chart-pie"></i> Dashboard
            </a>
            <a href="/CN/admin/bacsi.php" class="<?= $cur=='bacsi.php'?'active':'' ?>">
                <i class="fa fa-user-doctor"></i> Bác sĩ
            </a>
            <a href="/CN/admin/benh-nhan.php" class="<?= $cur=='benh-nhan.php'?'active':'' ?>">
                <i class="fa fa-users"></i> Bệnh nhân
            </a>
            <a href="/CN/admin/chuyenkhoa.php" class="<?= $cur=='chuyenkhoa.php'?'active':'' ?>">
                <i class="fa fa-list"></i> Chuyên khoa
            </a>
            <a href="/CN/admin/doanh-thu.php" class="<?= $cur=='doanh-thu.php'?'active':'' ?>">
                <i class="fa fa-chart-line"></i> Doanh thu
            </a>
            <a href="/CN/admin/thanh-toan.php" class="<?= $cur=='thanh-toan.php'?'active':'' ?>">
                <i class="fa fa-credit-card"></i> Thanh toán
            </a>
            <div class="admin-dashboard-org">
                <div><i class="fa fa-hospital"></i> <span>CƠ SỞ Y TẾ</span></div>
                <p>Bệnh viện<br>Đại học Trà Vinh</p>
            </div>
            <span class="admin-dashboard-copyright">© 2026 MedBook</span>
        </nav>
    </div>
    <div class="role-toolbar">
        <div class="role-breadcrumb"><?= in_array($cur, ['index.php', 'bacsi.php', 'benh-nhan.php', 'chuyenkhoa.php', 'doanh-thu.php', 'thanh-toan.php'], true) ? 'Quản trị' : 'Quản trị viên' ?> <span>/</span> <strong><?= htmlspecialchars($currentPageTitle, ENT_QUOTES, 'UTF-8') ?></strong></div>
        <div class="admin-dashboard-toolbar-actions">
            <?php if (in_array($cur, ['index.php', 'bacsi.php', 'benh-nhan.php', 'chuyenkhoa.php', 'doanh-thu.php', 'thanh-toan.php'], true)): ?>
            <details class="admin-notifications">
                <summary class="admin-dashboard-notification" aria-label="Thông báo">
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <?php if (!empty($admin_notification_count)): ?>
                    <span class="admin-notification-badge"><?= (int)$admin_notification_count ?></span>
                    <?php endif; ?>
                </summary>
                <div class="admin-notification-panel">
                    <div class="admin-notification-heading">
                        <strong>Thông báo</strong>
                        <span><?= (int)($admin_notification_count ?? 0) ?> mục cần xử lý</span>
                    </div>
                    <?php if (!empty($admin_notifications)): ?>
                        <?php foreach ($admin_notifications as $notification): ?>
                        <a class="admin-notification-item" href="<?= htmlspecialchars($notification['url'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="admin-notification-icon"><i class="fa <?= htmlspecialchars($notification['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                            <span class="admin-notification-copy">
                                <strong><?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <small><?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?></small>
                                <span><?= htmlspecialchars($notification['action'], ENT_QUOTES, 'UTF-8') ?> <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                            </span>
                            <span class="admin-notification-count"><?= (int)$notification['count'] ?></span>
                        </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <p class="admin-notification-empty">Hiện chưa có mục nào cần xử lý.</p>
                    <?php endif; ?>
                </div>
            </details>
            <span class="admin-dashboard-toolbar-divider" aria-hidden="true"></span>
            <?php endif; ?>
            <details class="role-account-menu">
                <summary class="role-toolbar-user role-account-trigger">
                    <i class="fa fa-circle-user" aria-hidden="true"></i>
                    <span><strong><?= htmlspecialchars($fullname) ?></strong><small>Quản trị hệ thống</small></span>
                </summary>
                <div class="role-account-dropdown">
                    <a href="/CN/profile.php"><i class="fa fa-user-gear" aria-hidden="true"></i> Hồ sơ cá nhân</a>
                    <a href="/CN/logout.php"><i class="fa fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</a>
                </div>
            </details>
        </div>
    </div>
</header>
<script>
if (!document.querySelector('link[rel="icon"]')) {
    const favicon = document.createElement('link');
    favicon.rel = 'icon';
    favicon.type = 'image/svg+xml';
    favicon.href = '/CN/public/images/favicon.svg';
    document.head.appendChild(favicon);
}
</script>
