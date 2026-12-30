<?php
$role = $_SESSION['role'] ?? 'benhnhan';
$fullname = (string)($_SESSION['fullname'] ?? 'Người dùng');
$avatar = trim((string)($_SESSION['avatar'] ?? ''));
$currentRoute = isset($_GET['url']) && is_string($_GET['url'])
    ? trim($_GET['url'], '/')
    : '';
$patientNotifications = [];
$unreadNotifications = 0;
$notificationCsrf = '';
$isHome = $currentRoute === 'patient/dashboard';
$isDoctorSearch = $currentRoute === 'patient/tim-bac-si';
$isAppointments = $currentRoute === 'patient/lich-hen';
$isRecords = $currentRoute === 'patient/ho-so-benh-an';

if (!empty($_SESSION['user_id']) && $role === 'benhnhan') {
    require_once __DIR__ . '/../app/models/NotificationModel.php';
    require_once __DIR__ . '/csrf.php';
    $notificationModel = new NotificationModel();
    $patientNotifications = $notificationModel->getLatestForUser((int)$_SESSION['user_id']);
    $unreadNotifications = $notificationModel->countUnreadForUser((int)$_SESSION['user_id']);
    $notificationCsrf = medbookCsrfToken();
}

$userInitial = function_exists('mb_substr')
    ? mb_substr($fullname, 0, 1, 'UTF-8')
    : substr($fullname, 0, 1);
?>
<header class="site-header site-header--patient">
    <div class="header-inner">
        <a class="header-brand" href="/CN/index.php">
            <img class="brand-mark" src="/CN/public/images/logo.svg" alt="" width="44" height="44">
            <span class="brand-text">
                <strong class="patient-brand-wordmark"><span>Med</span><span>Book</span></strong>
                <small>Chăm sóc sức khỏe, kết nối an tâm</small>
            </span>
        </a>

        <nav class="site-nav" id="patient-primary-nav" aria-label="Điều hướng chính">
            <a href="/CN/index.php" class="<?= $isHome ? 'active' : '' ?>"<?= $isHome ? ' aria-current="page"' : '' ?>>
                <i class="fa fa-house" aria-hidden="true"></i><span>Trang chủ</span>
            </a>
            <a href="/CN/tim-bac-si.php" class="<?= $isDoctorSearch ? 'active' : '' ?>"<?= $isDoctorSearch ? ' aria-current="page"' : '' ?>>
                <i class="fa fa-user-doctor" aria-hidden="true"></i><span>Tìm bác sĩ</span>
            </a>
            <a href="/CN/lich-hen.php" class="<?= $isAppointments ? 'active' : '' ?>"<?= $isAppointments ? ' aria-current="page"' : '' ?>>
                <i class="fa fa-calendar-check" aria-hidden="true"></i><span>Lịch hẹn</span>
            </a>
            <a href="/CN/ho-so-benh-an.php" class="<?= $isRecords ? 'active' : '' ?>"<?= $isRecords ? ' aria-current="page"' : '' ?>>
                <i class="fa fa-file-medical" aria-hidden="true"></i><span>Hồ sơ bệnh án</span>
            </a>
            <div class="patient-mobile-drawer">
                <a class="patient-drawer-booking" href="/CN/tim-bac-si.php"><i class="fa fa-calendar-plus" aria-hidden="true"></i> Đặt lịch ngay</a>
                <div class="patient-drawer-account">
                    <strong><?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?></strong>
                    <a href="/CN/profile.php"><i class="fa fa-user-gear" aria-hidden="true"></i> Thông tin cá nhân</a>
                    <a href="/CN/logout.php"><i class="fa fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</a>
                </div>
            </div>
        </nav>

        <div class="patient-header-actions">
            <a href="/CN/tim-bac-si.php" class="patient-booking-cta"><i class="fa fa-calendar-plus" aria-hidden="true"></i> Đặt lịch</a>
            <details class="nav-notification-menu">
                <summary class="nav-notification-icon" aria-label="Thông báo" title="Thông báo">
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="nav-notification-count"><?= min(99, (int)$unreadNotifications) ?></span>
                    <?php endif; ?>
                </summary>
                <div class="nav-notification-dropdown">
                    <strong class="nav-notification-heading">Thông báo gần đây</strong>
                    <?php if (!$patientNotifications): ?>
                        <p class="nav-notification-empty">Bạn chưa có thông báo mới.</p>
                    <?php else: ?>
                        <?php foreach (array_slice($patientNotifications, 0, 5) as $notification): ?>
                            <a class="nav-notification-item<?= (int)$notification['is_read'] === 0 ? ' is-unread' : '' ?>"
                               href="<?= htmlspecialchars($notification['action_url'] ?: '/CN/lich-hen.php', ENT_QUOTES, 'UTF-8') ?>"
                               data-notification-id="<?= (int)$notification['id'] ?>"
                               data-notification-csrf="<?= htmlspecialchars($notificationCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                <strong><?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($notification['action_label'])): ?>
                                    <small><?= htmlspecialchars($notification['action_label'], ENT_QUOTES, 'UTF-8') ?> <i class="fa fa-arrow-right" aria-hidden="true"></i></small>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </details>
            <details class="nav-account-menu">
                <summary class="nav-account-link" aria-haspopup="true" aria-expanded="false" aria-controls="patient-account-dropdown">
                    <?php if ($avatar !== ''): ?>
                        <img class="nav-account-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <?php else: ?>
                        <span class="nav-account-avatar" aria-hidden="true"><?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <span class="nav-account-copy">
                        <strong title="<?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?></strong>
                        <small>Tài khoản bệnh nhân</small>
                    </span>
                </summary>
                <div class="nav-account-dropdown" id="patient-account-dropdown">
                    <a href="/CN/profile.php"><i class="fa fa-user-gear" aria-hidden="true"></i> Thông tin cá nhân</a>
                    <a href="/CN/logout.php"><i class="fa fa-right-from-bracket" aria-hidden="true"></i> Đăng xuất</a>
                </div>
            </details>
            <button class="nav-menu-toggle" type="button" aria-label="Mở menu" aria-controls="patient-primary-nav" aria-expanded="false">
                <i class="fa fa-bars" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>
<button class="patient-nav-backdrop" type="button" aria-label="Đóng menu" tabindex="-1" hidden></button>
<script>
if (!document.querySelector('link[rel="icon"]')) {
    const favicon = document.createElement('link');
    favicon.rel = 'icon';
    favicon.type = 'image/svg+xml';
    favicon.href = '/CN/public/images/favicon.svg';
    document.head.appendChild(favicon);
}

(() => {
    const header = document.querySelector('.site-header--patient');
    const accountMenu = header && header.querySelector('.nav-account-menu');
    if (accountMenu) {
        const accountTrigger = accountMenu.querySelector('summary');
        const syncAccountExpanded = () => {
            accountTrigger.setAttribute('aria-expanded', String(accountMenu.open));
        };
        accountMenu.addEventListener('toggle', syncAccountExpanded);
        document.addEventListener('click', (event) => {
            if (accountMenu.open && !accountMenu.contains(event.target)) {
                accountMenu.open = false;
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && accountMenu.open) {
                accountMenu.open = false;
                accountTrigger.focus();
            }
        });
        syncAccountExpanded();
    }

    const menu = document.getElementById('patient-primary-nav');
    const toggle = header && header.querySelector('.nav-menu-toggle');
    const backdrop = document.querySelector('.patient-nav-backdrop');
    if (!header || !menu || !toggle || !backdrop) return;

    let returnFocus = null;
    const mobileQuery = window.matchMedia('(max-width: 899px)');
    const focusableSelector = 'a[href], button:not([disabled]), summary, input:not([disabled])';
    const setOpen = (open) => {
        const isOpen = open && mobileQuery.matches;
        header.classList.toggle('is-nav-open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Đóng menu' : 'Mở menu');
        toggle.innerHTML = isOpen
            ? '<i class="fa fa-xmark" aria-hidden="true"></i>'
            : '<i class="fa fa-bars" aria-hidden="true"></i>';
        backdrop.hidden = !isOpen;
        document.body.classList.toggle('nav-drawer-open', isOpen);
        if (mobileQuery.matches) {
            menu.inert = !isOpen;
            menu.setAttribute('aria-hidden', String(!isOpen));
        } else {
            menu.inert = false;
            menu.removeAttribute('aria-hidden');
        }
        if (isOpen) {
            returnFocus = toggle;
            header.querySelectorAll('details[open]').forEach((details) => details.removeAttribute('open'));
            window.requestAnimationFrame(() => menu.querySelector('a[href]')?.focus());
        } else if (returnFocus) {
            if (mobileQuery.matches) returnFocus.focus();
            returnFocus = null;
        }
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    backdrop.addEventListener('click', () => setOpen(false));
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a[href]')) setOpen(false);
    });
    document.addEventListener('keydown', (event) => {
        if (!header.classList.contains('is-nav-open')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
            return;
        }
        if (event.key !== 'Tab') return;
        const items = Array.from(menu.querySelectorAll(focusableSelector))
            .filter((item) => item.getClientRects().length > 0 && !item.closest('[hidden]'));
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    const syncViewport = () => {
        if (!mobileQuery.matches) setOpen(false);
        else {
            const isOpen = header.classList.contains('is-nav-open');
            menu.inert = !isOpen;
            menu.setAttribute('aria-hidden', String(!isOpen));
        }
    };
    if (mobileQuery.addEventListener) mobileQuery.addEventListener('change', syncViewport);
    else mobileQuery.addListener(syncViewport);
    syncViewport();

    const updateScrollState = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    updateScrollState();
    window.addEventListener('scroll', updateScrollState, { passive: true });

    menu.querySelectorAll('.nav-notification-item[data-notification-id]').forEach((item) => {
        item.addEventListener('click', () => {
            const body = new URLSearchParams({
                _csrf: item.dataset.notificationCsrf || '',
                notification_id: item.dataset.notificationId || ''
            });
            fetch('<?= htmlspecialchars(medbookUrl('public/index.php?url=api/notification-read'), ENT_QUOTES, 'UTF-8') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                credentials: 'same-origin',
                keepalive: true,
                body: body.toString()
            }).then((response) => {
                if (!response.ok) throw new Error('notification_read_failed');
            }).catch((error) => {
                console.error('Không thể cập nhật trạng thái thông báo.', error);
            });
        });
    });
})();
</script>
