<?php
// Navbar bệnh nhân
$role = $_SESSION['role'] ?? 'benhnhan';
$fullname = $_SESSION['fullname'] ?? 'Người dùng';
$cur = basename($_SERVER['PHP_SELF']);
?>
<header class="site-header site-header--patient">
    <div class="header-inner">
        <div class="header-brand">
            <span class="brand-mark" aria-hidden="true"><i class="fa fa-plus"></i></span>
            <div class="brand-text">
                <h1>MedBook</h1>
                <span>Chăm sóc sức khỏe, kết nối an tâm</span>
            </div>
        </div>
        <nav class="site-nav" aria-label="Điều hướng chính">
            <a href="/CN/index.php" class="<?= $cur=='index.php'?'active':'' ?>">
                <i class="fa fa-house"></i> Trang chủ
            </a>
            <a href="/CN/tim-bac-si.php" class="<?= $cur=='tim-bac-si.php'?'active':'' ?>">
                <i class="fa fa-user-doctor"></i> Tìm bác sĩ
            </a>
            <a href="/CN/lich-hen.php" class="<?= $cur=='lich-hen.php'?'active':'' ?>">
                <i class="fa fa-calendar-check"></i> Lịch hẹn
            </a>
            <a href="/CN/ho-so-benh-an.php" class="<?= $cur=='ho-so-benh-an.php'?'active':'' ?>">
                <i class="fa fa-file-medical"></i> Hồ sơ
            </a>
            <span class="nav-notification-icon" aria-hidden="true"><i class="fa fa-bell"></i></span>
            <span class="nav-account-divider" aria-hidden="true"></span>
            <details class="nav-account-menu">
                <summary class="nav-account-link <?= $cur=='profile.php'?'active':'' ?>">
                    <span class="nav-account-avatar" aria-hidden="true"><i class="fa fa-user"></i></span>
                    <span class="nav-account-copy">
                        <strong><?= htmlspecialchars($fullname) ?></strong>
                        <small>Tài khoản bệnh nhân</small>
                    </span>
                </summary>
                <div class="nav-account-dropdown">
                    <a href="/CN/profile.php"><i class="fa fa-user-gear"></i> Hồ sơ cá nhân</a>
                    <a href="/CN/logout.php"><i class="fa fa-right-from-bracket"></i> Đăng xuất</a>
                </div>
            </details>
        </nav>
    </div>
</header>
