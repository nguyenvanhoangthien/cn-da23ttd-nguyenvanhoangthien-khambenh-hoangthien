<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Trang chủ - MedBook</title>
    <link rel="icon" type="image/svg+xml" href="/CN/public/images/favicon.svg">
    <link rel="stylesheet" href="/CN/style.css?v=34" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="patient-home-page">

<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<!-- HERO -->
<section class="hero patient-hero-carousel" aria-label="Thông tin và dịch vụ MedBook">
    <div class="patient-hero-window">
        <div class="patient-hero-track">
            <article class="patient-hero-slide" aria-label="1 trong 3">
                <div class="patient-hero-inner">
                    <div class="hero-copy">
                        <p class="hero-eyebrow">KHÔNG GIAN SỨC KHỎE CỦA BẠN</p>
                        <p class="hero-greeting">Xin chào, <?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?>!</p>
                        <h2>Chăm sóc sức khỏe dễ dàng hơn</h2>
                        <p class="hero-description">Tìm bác sĩ phù hợp và chủ động chăm sóc sức khỏe cùng MedBook.</p>
                    </div>
                </div>
            </article>
            <article class="patient-hero-slide" aria-label="2 trong 3" aria-hidden="true" inert>
                <div class="patient-hero-inner">
                    <div class="hero-copy">
                        <p class="hero-eyebrow">CHĂM SÓC SỨC KHỎE TỪ XA</p>
                        <h2>Tư vấn video cùng bác sĩ</h2>
                        <p class="hero-description">Trao đổi trực tiếp với bác sĩ ngay tại nhà, thuận tiện dù bạn ở bất cứ đâu.</p>
                    </div>
                </div>
            </article>
            <article class="patient-hero-slide" aria-label="3 trong 3" aria-hidden="true" inert>
                <div class="patient-hero-inner">
                    <div class="hero-copy">
                        <p class="hero-eyebrow">CHỦ ĐỘNG CHĂM SÓC SỨC KHỎE</p>
                        <h2>Đặt lịch nhanh, thanh toán online</h2>
                        <p class="hero-description">Chọn bác sĩ và khung giờ phù hợp, thanh toán tiện lợi trên MedBook.</p>
                    </div>
                </div>
            </article>
        </div>
        <div class="patient-hero-dots" role="group" aria-label="Chọn slide">
            <button type="button" aria-label="Slide 1" aria-current="true"></button>
            <button type="button" aria-label="Slide 2" aria-current="false"></button>
            <button type="button" aria-label="Slide 3" aria-current="false"></button>
        </div>
    </div>

    <form class="patient-hero-search" id="patient-hero-search" action="tim-bac-si.php" method="GET" role="search">
        <label class="visually-hidden" for="patient-hero-search-input">Tìm bác sĩ hoặc chuyên khoa</label>
        <i class="fa fa-magnifying-glass" aria-hidden="true"></i>
        <input id="patient-hero-search-input" type="search" name="search" placeholder="Tìm bác sĩ, chuyên khoa..." autocomplete="off">
        <input type="hidden" name="q" value="">
        <button type="submit"><i class="fa fa-magnifying-glass" aria-hidden="true"></i><span>Tìm</span></button>
    </form>

    <ul class="patient-hero-benefits" aria-label="Lợi ích khi sử dụng MedBook">
        <li><i class="fa fa-circle-check" aria-hidden="true"></i> Đặt lịch nhanh</li>
        <li><i class="fa fa-circle-check" aria-hidden="true"></i> Tư vấn video</li>
        <li><i class="fa fa-circle-check" aria-hidden="true"></i> Thanh toán online</li>
    </ul>

    <div class="patient-hero-metrics" aria-label="Tổng quan lịch hẹn">
        <span><i class="fa fa-calendar-check" aria-hidden="true"></i><strong><?= (int)$tong_lichhen ?></strong><span>Tổng lịch hẹn</span></span>
        <span><i class="fa fa-clock" aria-hidden="true"></i><strong><?= (int)$cho_xac_nhan ?></strong><span>Chờ thanh toán</span></span>
        <span><i class="fa fa-calendar-day" aria-hidden="true"></i><strong><?= (int)$sap_den ?></strong><span>Lịch sắp tới</span></span>
        <span><i class="fa fa-stethoscope" aria-hidden="true"></i><strong><?= (int)$da_kham ?></strong><span>Đã khám</span></span>
    </div>

    <nav class="patient-hero-shortcuts" aria-label="Thao tác nhanh">
        <h2>Thao tác nhanh</h2>
        <div class="patient-hero-shortcut-grid">
            <a href="tim-bac-si.php" class="patient-hero-shortcut">
                <span><i class="fa fa-user-doctor" aria-hidden="true"></i></span><strong>Tìm &amp; đặt lịch bác sĩ</strong>
            </a>
            <a href="tim-bac-si.php?loai=truc_tuyen" class="patient-hero-shortcut">
                <span><i class="fa fa-video" aria-hidden="true"></i></span><strong>Đặt lịch tư vấn video</strong>
            </a>
            <a href="lich-hen.php" class="patient-hero-shortcut">
                <span><i class="fa fa-list-check" aria-hidden="true"></i></span><strong>Xem danh sách lịch hẹn</strong>
            </a>
            <a href="ho-so-benh-an.php" class="patient-hero-shortcut">
                <span><i class="fa fa-file-medical" aria-hidden="true"></i></span><strong>Hồ sơ bệnh án</strong>
            </a>
            <a href="lich-hen.php?tab=sapden" class="patient-hero-shortcut">
                <span><i class="fa fa-credit-card" aria-hidden="true"></i></span><strong>Thanh toán</strong>
            </a>
            <a href="profile.php" class="patient-hero-shortcut">
                <span><i class="fa fa-id-card" aria-hidden="true"></i></span><strong>Thông tin cá nhân</strong>
            </a>
        </div>
    </nav>
</section>

<?php
$upcomingHome = array_slice($upcoming, 0, 4);
$nearestUpcomingIndex = null;
foreach ($upcomingHome as $index => $appointment) {
    $appointmentTimestamp = strtotime($appointment['ngay_kham'] . ' ' . $appointment['gio_kham']);
    if ($appointmentTimestamp !== false && $appointmentTimestamp >= time()) {
        $nearestUpcomingIndex = $index;
        break;
    }
}
?>
<main class="patient-dashboard">
    <section class="patient-home-upcoming home-reveal" data-home-reveal aria-labelledby="home-upcoming-title">
        <div class="home-section-heading">
            <div>
                <h2 id="home-upcoming-title">Lịch hẹn sắp tới</h2>
                <p>Theo dõi nhanh các buổi khám và tư vấn đã đặt.</p>
            </div>
            <a href="lich-hen.php" class="home-section-link">Xem tất cả <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
        </div>

        <?php if (!empty($upcomingHome)): ?>
        <div class="home-appointment-list">
            <?php foreach ($upcomingHome as $index => $lh): ?>
                <?php
                $appointmentTimestamp = strtotime($lh['ngay_kham'] . ' ' . $lh['gio_kham']);
                $isNearest = $index === $nearestUpcomingIndex;
                $badgeMap = [
                    'cho_thanh_toan' => ['pending', 'Chờ thanh toán', 'fa-clock'],
                    'cho_xac_nhan' => ['pending', 'Chờ thanh toán', 'fa-clock'],
                    'da_xac_nhan' => ['confirmed', 'Đã xác nhận', 'fa-circle-check'],
                ];
                $status = $badgeMap[$lh['trangthai']] ?? ['default', (string)$lh['trangthai'], 'fa-circle-info'];
                $doctorName = (string)($lh['ten_bacsi'] ?? 'Bác sĩ');
                ?>
                <article class="home-appointment-row<?= $isNearest ? ' is-nearest' : '' ?>" data-home-reveal>
                    <div class="home-appointment-doctor">
                        <span class="home-doctor-initial" aria-hidden="true"><?= htmlspecialchars(mb_substr($doctorName, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span>
                            <strong><?= htmlspecialchars($doctorName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($lh['ten_chuyenkhoa'] ?? 'Chuyên khoa', ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                    </div>
                    <div class="home-appointment-datetime">
                        <?php if ($isNearest): ?>
                            <span class="home-next-label"><i class="fa fa-bolt" aria-hidden="true"></i> Sắp diễn ra</span>
                        <?php endif; ?>
                        <strong><?= htmlspecialchars(date('d/m/Y', strtotime($lh['ngay_kham'])), ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars(date('H:i', strtotime($lh['gio_kham'])), ENT_QUOTES, 'UTF-8') ?></small>
                        <?php if ($isNearest && $appointmentTimestamp !== false): ?>
                            <small class="home-countdown" data-countdown-until="<?= (int)$appointmentTimestamp ?>"></small>
                        <?php endif; ?>
                    </div>
                    <div class="home-appointment-type">
                        <?php if (($lh['loai_kham'] ?? '') === 'truc_tuyen'): ?>
                            <span class="home-type-badge is-video"><i class="fa fa-video" aria-hidden="true"></i> Trực tuyến</span>
                        <?php else: ?>
                            <span class="home-type-badge"><i class="fa fa-hospital" aria-hidden="true"></i> Tại phòng</span>
                        <?php endif; ?>
                    </div>
                    <div class="home-appointment-status">
                        <span class="home-status-badge is-<?= htmlspecialchars($status[0], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa <?= htmlspecialchars($status[2], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                            <?= htmlspecialchars($status[1], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="home-appointment-action">
                        <?php if (($lh['loai_kham'] ?? '') === 'truc_tuyen' && ($lh['trangthai'] ?? '') === 'da_xac_nhan' && !empty($lh['link_video'])): ?>
                            <a href="video-call.php?id=<?= (int)$lh['id'] ?>" class="home-appointment-button is-primary"><i class="fa fa-video" aria-hidden="true"></i> Vào phòng</a>
                        <?php else: ?>
                            <a href="lich-hen.php?id=<?= (int)$lh['id'] ?>" class="home-appointment-button">Chi tiết</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="home-empty-state">
                <span class="home-empty-icon" aria-hidden="true"><i class="fa fa-calendar-days"></i></span>
                <strong>Bạn chưa có lịch hẹn sắp tới</strong>
                <p>Chọn bác sĩ và thời gian phù hợp để chủ động chăm sóc sức khỏe.</p>
                <a href="tim-bac-si.php" class="home-empty-cta">Đặt lịch ngay</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="specialties home-reveal" data-home-reveal aria-labelledby="home-specialties-title">
        <div class="home-section-heading">
            <div>
                <h2 id="home-specialties-title">Khám theo chuyên khoa</h2>
                <p>Tìm đúng chuyên môn, kết nối với bác sĩ phù hợp.</p>
            </div>
            <a href="tim-bac-si.php" class="home-section-link">Xem tất cả chuyên khoa <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <ul class="home-specialty-grid">
        <?php foreach ($chuyenkhoa as $ck): ?>
            <?php $doctorCount = (int)($ck['so_bacsi'] ?? 0); ?>
            <li class="<?= $doctorCount === 0 ? 'is-coming-soon' : '' ?>" data-home-reveal>
                <a class="specialty-link" href="tim-bac-si.php?chuyenkhoa=<?= (int)$ck['id'] ?>">
                    <span class="specialty-icon"><i class="fa <?= htmlspecialchars($ck['icon'] ?? 'fa-stethoscope', ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i></span>
                    <span class="specialty-copy">
                        <strong><?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= $doctorCount > 0 ? $doctorCount . ' bác sĩ' : 'Sắp có bác sĩ' ?></small>
                        <span class="home-specialty-description"><?= htmlspecialchars($ck['mota'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                    <i class="fa fa-arrow-right home-specialty-arrow" aria-hidden="true"></i>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>

    <section class="home-featured-doctors home-reveal" data-home-reveal aria-labelledby="home-featured-title">
        <div class="home-section-heading">
            <div>
                <h2 id="home-featured-title">Bác sĩ nổi bật</h2>
                <p>Đội ngũ bác sĩ được người bệnh tin tưởng và lựa chọn.</p>
            </div>
            <a href="tim-bac-si.php" class="home-section-link">Xem tất cả bác sĩ <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <?php if (!empty($featuredDoctors)): ?>
        <div class="home-featured-grid">
            <?php foreach ($featuredDoctors as $doctor): ?>
                <?php
                $featuredName = (string)($doctor['fullname'] ?? 'Bác sĩ');
                $avatar = trim((string)($doctor['avatar'] ?? ''));
                ?>
                <article class="home-featured-card" data-home-reveal>
                    <div class="home-featured-profile">
                        <?php if ($avatar !== ''): ?>
                            <img class="home-featured-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh <?= htmlspecialchars($featuredName, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php else: ?>
                            <span class="home-featured-avatar is-initial" aria-label="Bác sĩ <?= htmlspecialchars($featuredName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(mb_substr($featuredName, 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <div>
                            <h3><?= htmlspecialchars($featuredName, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($doctor['ten_chuyenkhoa'] ?? 'Bác sĩ đa khoa', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                    <div class="home-featured-facts">
                        <span><i class="fa fa-briefcase-medical" aria-hidden="true"></i> <?= (int)($doctor['kinh_nghiem'] ?? 0) ?> năm kinh nghiệm</span>
                        <?php if ((int)($doctor['so_luot_danh_gia'] ?? 0) > 0): ?>
                            <span class="home-featured-rating"><i class="fa fa-star" aria-hidden="true"></i> <?= htmlspecialchars(number_format((float)($doctor['diem_danh_gia'] ?? 0), 1), ENT_QUOTES, 'UTF-8') ?> <small>(<?= (int)$doctor['so_luot_danh_gia'] ?> đánh giá)</small></span>
                        <?php else: ?>
                            <span class="home-featured-no-rating">Chưa có đánh giá</span>
                        <?php endif; ?>
                    </div>
                    <div class="home-featured-price">
                        <small>Phí khám</small>
                        <strong><?= htmlspecialchars(number_format((float)($doctor['gia_kham'] ?? 0), 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?> đ</strong>
                    </div>
                    <div class="home-featured-actions">
                        <a href="bac-si-detail.php?id=<?= (int)$doctor['id'] ?>" class="home-appointment-button">Xem chi tiết</a>
                        <a href="dat-lich.php?bacsi=<?= (int)$doctor['id'] ?>" class="home-appointment-button is-primary">Đặt lịch</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
            <div class="home-empty-state home-featured-empty">
                <span class="home-empty-icon" aria-hidden="true"><i class="fa fa-user-doctor"></i></span>
                <strong>Danh sách bác sĩ đang được cập nhật</strong>
                <p>Vui lòng quay lại sau hoặc tìm bác sĩ theo chuyên khoa.</p>
                <a href="tim-bac-si.php" class="home-empty-cta">Tìm bác sĩ</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="home-booking-steps home-reveal" data-home-reveal aria-labelledby="home-steps-title">
        <div class="home-section-heading">
            <div>
                <h2 id="home-steps-title">Đặt lịch chỉ với 3 bước</h2>
                <p>Chủ động chọn cách chăm sóc phù hợp với bạn.</p>
            </div>
        </div>
        <div class="home-steps-grid">
            <article class="home-step-card" data-home-reveal>
                <span class="home-step-number">1</span>
                <span class="home-step-icon"><i class="fa fa-user-doctor" aria-hidden="true"></i></span>
                <h3>Chọn bác sĩ &amp; khung giờ</h3>
                <p>Tìm chuyên khoa và chọn lịch phù hợp.</p>
            </article>
            <article class="home-step-card" data-home-reveal>
                <span class="home-step-number">2</span>
                <span class="home-step-icon"><i class="fa fa-credit-card" aria-hidden="true"></i></span>
                <h3>Thanh toán trực tuyến</h3>
                <p>Hoàn tất đặt lịch nhanh chóng, thuận tiện.</p>
            </article>
            <article class="home-step-card" data-home-reveal>
                <span class="home-step-number">3</span>
                <span class="home-step-icon"><i class="fa fa-heart-pulse" aria-hidden="true"></i></span>
                <h3>Đến khám hoặc tư vấn video</h3>
                <p>Gặp bác sĩ tại phòng khám hoặc ngay tại nhà.</p>
            </article>
        </div>
    </section>

    <section class="home-support-card home-reveal" data-home-reveal aria-labelledby="home-support-title">
        <div class="home-support-main">
            <span class="home-support-icon" aria-hidden="true"><i class="fa fa-headset"></i></span>
            <div class="home-support-copy">
                <h2 id="home-support-title">Cần hỗ trợ khi đặt lịch?</h2>
                <p>Đội ngũ MedBook sẵn sàng hỗ trợ bạn sử dụng dịch vụ.</p>
                <small><i class="fa fa-clock" aria-hidden="true"></i> Giờ hỗ trợ: giờ hành chính</small>
            </div>
        </div>
        <div class="home-support-contact">
            <a href="tel:02943855246" class="home-support-phone">(0294) 3855246</a>
            <div class="home-support-actions">
                <a href="tel:02943855246" class="home-support-button is-primary"><i class="fa fa-phone" aria-hidden="true"></i> Gọi ngay</a>
                <a href="mailto:support@medbook.vn" class="home-support-button"><i class="fa fa-envelope" aria-hidden="true"></i> Gửi email</a>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
<script>
(() => {
    const searchForm = document.querySelector('#patient-hero-search');
    if (searchForm) {
        searchForm.addEventListener('submit', () => {
            const searchInput = searchForm.querySelector('input[name="search"]');
            const queryInput = searchForm.querySelector('input[name="q"]');
            if (searchInput && queryInput) queryInput.value = searchInput.value.trim();
        });
    }

    const carousel = document.querySelector('.patient-hero-carousel');
    if (!carousel) return;

    const track = carousel.querySelector('.patient-hero-track');
    const slides = Array.from(carousel.querySelectorAll('.patient-hero-slide'));
    const dots = Array.from(carousel.querySelectorAll('.patient-hero-dots button'));
    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeIndex = 0;
    let timer = null;
    let pointerStartX = null;
    let isHovered = false;
    let hasFocus = false;

    const showSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;
        track.style.transform = `translateX(-${activeIndex * 100}%)`;
        slides.forEach((slide, i) => {
            const active = i === activeIndex;
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active;
            dots[i].setAttribute('aria-current', String(active));
        });
    };

    const stopTimer = () => {
        window.clearInterval(timer);
        timer = null;
    };
    const syncTimer = () => {
        stopTimer();
        if (motionQuery.matches || document.hidden || isHovered || hasFocus) return;
        timer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
    };

    dots.forEach((dot, index) => dot.addEventListener('click', () => {
        showSlide(index);
        syncTimer();
    }));

    carousel.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'touch') return;
        isHovered = true;
        syncTimer();
    });
    carousel.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'touch') return;
        isHovered = false;
        syncTimer();
    });
    carousel.addEventListener('focusin', () => {
        hasFocus = true;
        syncTimer();
    });
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            hasFocus = false;
            syncTimer();
        }
    });
    carousel.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'touch') return;
        pointerStartX = event.clientX;
    });
    carousel.addEventListener('pointerup', (event) => {
        if (pointerStartX === null) return;
        const distance = event.clientX - pointerStartX;
        pointerStartX = null;
        if (Math.abs(distance) < 50) return;
        showSlide(activeIndex + (distance < 0 ? 1 : -1));
        syncTimer();
    });
    carousel.addEventListener('pointercancel', () => {
        pointerStartX = null;
    });

    document.addEventListener('visibilitychange', syncTimer);
    if (motionQuery.addEventListener) motionQuery.addEventListener('change', syncTimer);
    else motionQuery.addListener(syncTimer);
    syncTimer();
})();
</script>
<script>
(() => {
    const countdowns = Array.from(document.querySelectorAll('[data-countdown-until]'));
    const updateCountdowns = () => {
        const now = Math.floor(Date.now() / 1000);
        countdowns.forEach((element) => {
            const remaining = Number(element.dataset.countdownUntil) - now;
            if (remaining <= 0) {
                element.textContent = 'Sắp đến giờ khám';
                return;
            }
            const days = Math.floor(remaining / 86400);
            const hours = Math.floor((remaining % 86400) / 3600);
            const minutes = Math.floor((remaining % 3600) / 60);
            element.textContent = days > 0
                ? `Còn ${days} ngày ${hours} giờ`
                : hours > 0
                    ? `Còn ${hours} giờ ${minutes} phút`
                    : `Còn ${Math.max(1, minutes)} phút`;
        });
    };

    updateCountdowns();
    if (countdowns.length) window.setInterval(updateCountdowns, 60000);

    const revealItems = document.querySelectorAll('[data-home-reveal]');
    if ('IntersectionObserver' in window && revealItems.length) {
        document.documentElement.classList.add('home-reveal-ready');
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                currentObserver.unobserve(entry.target);
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => observer.observe(item));
    }
})();
</script>
</body>
</html>
