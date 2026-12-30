<?php
$currentRoute = isset($_GET['url']) && is_string($_GET['url'])
    ? trim($_GET['url'], '/')
    : '';
$pageByRoute = [
    'doctor/dashboard' => 'index.php',
    'doctor/lich-hen' => 'lich-hen.php',
    'doctor/ke-don' => 'ke-don-thuoc.php',
    'doctor/khung-gio' => 'khung-gio.php',
    'doctor/ho-so' => 'ho-so.php',
];
$cur = $pageByRoute[$currentRoute] ?? '';
$fullname = $_SESSION['fullname'] ?? 'Bác sĩ';
$pageTitles = [
    'index.php' => 'Tổng quan',
    'lich-hen.php' => 'Lịch hẹn',
    'ke-don-thuoc.php' => 'Kê đơn thuốc',
    'khung-gio.php' => 'Khung giờ',
    'ho-so.php' => 'Hồ sơ chuyên môn',
];
$currentPageTitle = $pageTitles[$cur] ?? 'Không gian làm việc';
?>
<header class="site-header site-header--doctor">
    <div class="header-inner">
        <div class="header-brand">
            <img class="brand-mark" src="/CN/public/images/logo.svg" alt="" width="36" height="36">
            <div class="brand-text">
                <h1><span>Med</span><span>Book</span></h1>
                <span>Dành cho bác sĩ</span>
            </div>
        </div>
        <nav class="site-nav">
            <span class="nav-section-label">Không gian làm việc</span>
            <a href="/CN/bacsi/index.php" class="<?= $cur=='index.php'?'active':'' ?>">
                <i class="fa fa-house"></i> Tổng quan
            </a>
            <a href="/CN/bacsi/lich-hen.php" class="<?= $cur=='lich-hen.php'?'active':'' ?>">
                <i class="fa fa-calendar-check"></i> Lịch hẹn
            </a>
            <a href="/CN/bacsi/ke-don-thuoc.php" class="<?= $cur=='ke-don-thuoc.php'?'active':'' ?>">
                <i class="fa fa-pills"></i> Kê đơn thuốc
            </a>
            <a href="/CN/bacsi/khung-gio.php" class="<?= $cur=='khung-gio.php'?'active':'' ?>">
                <i class="fa fa-clock"></i> Khung giờ
            </a>
            <a href="/CN/bacsi/ho-so.php" class="<?= $cur=='ho-so.php'?'active':'' ?>">
                <i class="fa fa-id-badge"></i> Hồ sơ
            </a>
        </nav>
    </div>
    <div class="role-toolbar">
        <div class="role-breadcrumb">Bác sĩ <span>/</span> <strong><?= htmlspecialchars($currentPageTitle) ?></strong></div>
        <details class="role-account-menu">
            <summary class="role-toolbar-user role-account-trigger">
                <i class="fa fa-circle-user" aria-hidden="true"></i>
                <span><strong><?= htmlspecialchars($fullname) ?></strong><small>Bác sĩ</small></span>
            </summary>
            <div class="role-account-dropdown">
                <a href="/CN/profile.php"><i class="fa fa-user-gear" aria-hidden="true"></i> Hồ sơ cá nhân</a>
                <a href="/CN/logout.php"><i class="fa fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</a>
            </div>
        </details>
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
