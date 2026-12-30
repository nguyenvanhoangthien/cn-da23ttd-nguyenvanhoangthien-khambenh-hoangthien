<?php
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tìm bác sĩ - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=33" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include __DIR__ . '/../../../includes/navbar.php'; ?>

<main class="page-shell doctor-search-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">KẾT NỐI BÁC SĨ · CHĂM SÓC AN TÂM</p>
            <h2 class="page-title">Tìm bác sĩ</h2>
            <p class="page-subtitle">Khám phá hàng trăm bác sĩ uy tín theo chuyên khoa, triệu chứng và mức giá.</p>
        </div>
    </div>

    <!-- Filter bar -->
    <form method="GET" action="">
    <div class="search-bar doctor-search-filters">
        <div class="form-group doctor-search-query">
            <label for="doctor-search">Tìm kiếm</label>
            <input type="text" class="form-control" id="doctor-search" name="search" placeholder="Tên bác sĩ, chuyên khoa, bệnh viện..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group">
            <label for="doctor-specialty">Chuyên khoa</label>
            <select class="form-control" id="doctor-specialty" name="chuyenkhoa">
                <option value="0">Tất cả</option>
                <?php foreach ($ck_list as $ck): ?>
                <option value="<?= $ck['id'] ?>" <?= $chuyenkhoa_id==$ck['id']?'selected':'' ?>>
                    <?= htmlspecialchars($ck['ten']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="doctor-visit-type">Hình thức</label>
            <select class="form-control" id="doctor-visit-type" name="loai">
                <option value="">Tất cả</option>
                <option value="tai_phong" <?= $loai=='tai_phong'?'selected':'' ?>>Tại phòng khám</option>
                <option value="truc_tuyen" <?= $loai=='truc_tuyen'?'selected':'' ?>>Trực tuyến (Video)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="doctor-max-price">Giá tối đa</label>
            <select class="form-control" id="doctor-max-price" name="gia_max">
                <option value="0">Không giới hạn</option>
                <option value="200000" <?= $gia_max==200000?'selected':'' ?>>≤ 200.000đ</option>
                <option value="300000" <?= $gia_max==300000?'selected':'' ?>>≤ 300.000đ</option>
                <option value="500000" <?= $gia_max==500000?'selected':'' ?>>≤ 500.000đ</option>
                <option value="1000000" <?= $gia_max==1000000?'selected':'' ?>>≤ 1.000.000đ</option>
            </select>
        </div>
        <div class="form-group doctor-search-sort">
            <label for="doctor-sort">Sắp xếp</label>
            <select class="form-control" name="sort" id="doctor-sort">
                <option value="default">Mặc định</option>
                <option value="price_asc">Giá thấp → cao</option>
                <option value="experience_desc">Kinh nghiệm</option>
                <option value="rating_desc">Đánh giá</option>
            </select>
        </div>
        <div class="form-group doctor-search-actions">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary d-block w-100">
                <i class="fa fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm
            </button>
            <a class="btn btn-outline filter-reset-link" href="/CN/tim-bac-si.php">Xóa bộ lọc</a>
        </div>
    </div>
    </form>

    <?php if (!empty($specialty_info)): ?>
    <?php
    $specialtySections = [
        'benh_thuong_gap' => 'Bệnh lý thường gặp',
        'khi_nao_nen_kham' => 'Khi nào nên khám',
        'dich_vu' => 'Dịch vụ / thăm khám',
    ];
    $specialtyItems = [];
    foreach ($specialtySections as $field => $title) {
        $lines = preg_split('/\r\n|\r|\n/', trim((string)($specialty_info[$field] ?? '')));
        $items = array_values(array_filter($lines, static function ($line) {
            return trim($line) !== '';
        }));
        if ($items) {
            $specialtyItems[] = ['title' => $title, 'items' => $items];
        }
    }
    $doctorCount = (int)($specialty_info['so_bacsi'] ?? 0);
    ?>
    <section class="specialty-overview" aria-labelledby="specialty-overview-title">
        <div class="specialty-overview-heading">
            <span class="specialty-overview-icon">
                <i class="fa <?= htmlspecialchars($specialty_info['icon'] ?? 'fa-stethoscope', ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
            </span>
            <div>
                <p class="page-eyebrow">TÌM HIỂU CHUYÊN KHOA</p>
                <h2 id="specialty-overview-title"><?= htmlspecialchars($specialty_info['ten'], ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if (trim((string)($specialty_info['mo_ta'] ?? '')) !== ''): ?>
                <p><?= nl2br(htmlspecialchars(trim($specialty_info['mo_ta']), ENT_QUOTES, 'UTF-8')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="specialty-overview-stats">
            <div>
                <strong><?= number_format($doctorCount) ?></strong>
                <span>Bác sĩ</span>
            </div>
            <div>
                <strong>
                    <?php if ($doctorCount > 0 && $specialty_info['gia_min'] !== null && $specialty_info['gia_max'] !== null): ?>
                        <?= number_format((float)$specialty_info['gia_min'], 0, ',', '.') ?>–<?= number_format((float)$specialty_info['gia_max'], 0, ',', '.') ?>đ
                    <?php else: ?>
                        Đang cập nhật
                    <?php endif; ?>
                </strong>
                <span>Khoảng phí khám</span>
            </div>
            <div>
                <strong><?= $doctorCount > 0 ? number_format((int)$specialty_info['kinh_nghiem_max']) . ' năm' : 'Đang cập nhật' ?></strong>
                <span>Kinh nghiệm cao nhất</span>
            </div>
        </div>

        <?php if ($specialtyItems): ?>
        <div class="specialty-overview-cards">
            <?php foreach ($specialtyItems as $section): ?>
            <article class="specialty-overview-card">
                <h3><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <ul>
                    <?php foreach ($section['items'] as $item): ?>
                    <li><?= htmlspecialchars(trim($item), ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <p class="specialty-overview-note">Thông tin chỉ mang tính tham khảo, không thay thế chẩn đoán của bác sĩ.</p>
        <div class="specialty-overview-actions">
            <a class="btn btn-primary" href="/CN/tim-bac-si.php?chuyenkhoa=<?= (int)$specialty_info['id'] ?>&amp;loai=truc_tuyen">
                <i class="fa fa-video" aria-hidden="true"></i> Đặt lịch tư vấn video
            </a>
            <a class="btn btn-outline" href="#doctor-results">Xem tất cả bác sĩ</a>
        </div>
    </section>
    <?php endif; ?>

    <!-- Kết quả -->
    <?php $count = count($bacsi_list); ?>
    <div class="section-heading doctor-results-heading" id="doctor-results">
        <h3>Tìm thấy <?= $count ?> bác sĩ</h3>
        <span>Thông tin bác sĩ và phí khám</span>
    </div>

    <?php if ($count === 0): ?>
    <div class="empty-state doctor-search-empty-state">
        <i class="fa fa-user-doctor" aria-hidden="true"></i>
        <p>Không tìm thấy bác sĩ phù hợp.<br>Hãy thử thay đổi bộ lọc hoặc xóa các điều kiện tìm kiếm.</p>
        <a class="btn btn-outline" href="/CN/tim-bac-si.php">Xóa bộ lọc</a>
    </div>
    <?php else: ?>
    <div class="doctor-results">
    <?php foreach ($bacsi_list as $bs): ?>
        <div class="doctor-result-item">
            <div class="card h-100 doctor-result-card"
                 data-price="<?= (float)$bs['gia_kham'] ?>"
                 data-experience="<?= (int)($bs['kinh_nghiem'] ?? 0) ?>"
                 data-rating="<?= (float)($bs['diem_danh_gia'] ?? 0) ?>">
                <div class="card-body">
                    <div class="doctor-card-heading">
                        <div>
                            <p class="doctor-degree"><?= htmlspecialchars($bs['hoc_vi'] ?? '') ?></p>
                            <h4 class="doctor-name"><?= htmlspecialchars($bs['fullname']) ?></h4>
                        </div>
                        <span class="badge-verified">
                            <i class="fa fa-circle-check" aria-hidden="true"></i> Đã xác thực
                        </span>
                    </div>
                    <?php if ($loai === 'truc_tuyen' || $loai === 'tai_phong'): ?>
                    <div class="doctor-visit-badges">
                        <span class="doctor-visit-badge">
                            <i class="fa <?= $loai === 'truc_tuyen' ? 'fa-video' : 'fa-hospital' ?>" aria-hidden="true"></i>
                            <?= $loai === 'truc_tuyen' ? 'Tư vấn video' : 'Tại phòng' ?>
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="doctor-specialty">
                        <i class="fa <?= htmlspecialchars($bs['icon_ck'] ?? 'fa-stethoscope') ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($bs['ten_chuyenkhoa'] ?? 'Chưa cập nhật') ?></span>
                    </div>

                    <div class="doctor-details-list">
                        <div>
                            <i class="fa fa-hospital"></i>
                            <span><?= htmlspecialchars($bs['noi_cong_tac'] ?? 'Chưa cập nhật') ?></span>
                        </div>
                        <div>
                            <i class="fa fa-briefcase"></i>
                            <span><?= $bs['kinh_nghiem'] ?> năm kinh nghiệm</span>
                        </div>
                    </div>

                    <div class="doctor-card-summary">
                        <div class="doctor-price">
                            <span>Phí khám</span>
                            <div>
                                <strong><?= number_format($bs['gia_kham'], 0, ',', '.') ?>đ</strong>
                                <small>/ lượt</small>
                            </div>
                        </div>
                        <div class="doctor-rating">
                            <?php if ((int)($bs['so_luot_danh_gia'] ?? 0) > 0): ?>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa<?= $i <= round($bs['diem_danh_gia']) ? 's' : 'r' ?> fa-star" aria-hidden="true"></i>
                                <?php endfor; ?>
                            </div>
                            <span><?= number_format((float)$bs['diem_danh_gia'], 1) ?> (<?= number_format((int)$bs['so_luot_danh_gia']) ?> đánh giá)</span>
                            <?php else: ?>
                            <span class="doctor-rating-empty">Chưa có đánh giá</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <a href="bac-si-detail.php?id=<?= $bs['id'] ?>" class="btn btn-outline doctor-details-button">
                        <i class="fa fa-info-circle"></i> Xem chi tiết
                    </a>
                    <a href="dat-lich.php?bacsi=<?= $bs['id'] ?>" class="btn btn-primary flex-fill">
                        <i class="fa fa-calendar-plus"></i> Đặt lịch
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <aside class="doctor-search-support">
        <span class="doctor-search-support-icon"><i class="fa fa-phone"></i></span>
        <div class="doctor-search-support-copy">
            <h3>Cần hỗ trợ lựa chọn bác sĩ?</h3>
            <p>Liên hệ MedBook để được hỗ trợ tìm bác sĩ và đặt lịch khám.</p>
        </div>
        <a href="tel:02943855246">
            (0294) 3855246
        </a>
    </aside>
</main>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
</body>
</html>
