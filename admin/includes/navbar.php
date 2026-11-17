<?php
$cur = basename($_SERVER['PHP_SELF']);
$fullname = $_SESSION['fullname'] ?? 'Admin';
$pageTitles = [
    'index.php' => 'Dashboard',
    'bacsi.php' => 'Bác sĩ',
    'benh-nhan.php' => 'Bệnh nhân',
    'chuyenkhoa.php' => 'Chuyên khoa',
    'doanh-thu.php' => 'Doanh thu / Thanh toán',
];
$currentPageTitle = $pageTitles[$cur] ?? 'Quản trị hệ thống';
?>
<header class="site-header site-header--admin">
    <div class="header-inner">
        <div class="header-brand">
            <span class="brand-mark" aria-hidden="true"><i class="fa fa-plus"></i></span>
            <div class="brand-text">
                <h1>MedBook</h1>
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
                <i class="fa fa-chart-line"></i> Doanh thu / Thanh toán
            </a>
            <div class="admin-dashboard-org">
                <div><i class="fa fa-hospital"></i> <span>CƠ SỞ Y TẾ</span></div>
                <p>Bệnh viện<br>Đại học Trà Vinh</p>
            </div>
            <span class="admin-dashboard-copyright">© 2026 MedBook</span>
        </nav>
    </div>
    <div class="role-toolbar">
        <div class="role-breadcrumb"><?= in_array($cur, ['index.php', 'bacsi.php', 'benh-nhan.php', 'chuyenkhoa.php', 'doanh-thu.php'], true) ? 'Quản trị' : 'Quản trị viên' ?> <span>/</span> <strong><?= htmlspecialchars($currentPageTitle) ?></strong></div>
        <div class="admin-dashboard-toolbar-actions">
            <?php if (in_array($cur, ['index.php', 'bacsi.php', 'benh-nhan.php', 'chuyenkhoa.php', 'doanh-thu.php'], true)): ?>
            <span class="admin-dashboard-notification" aria-label="Thông báo"><i class="fa fa-bell" aria-hidden="true"></i></span>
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
