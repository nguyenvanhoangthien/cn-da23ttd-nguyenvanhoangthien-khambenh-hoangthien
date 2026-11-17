<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /CN/login.php"); exit(); }
if ($_SESSION['role'] !== 'benhnhan') { header("Location: index.php"); exit(); }

require_once 'ketnoi.php';
$user_id = $_SESSION['user_id'];

// Xem chi tiết một hồ sơ
$view_id = isset($_GET['lichhen']) ? (int)$_GET['lichhen'] : 0;
$detail = null;

if ($view_id > 0) {
    $detail_sql = "SELECT h.*, 
                          l.ngay_kham, l.gio_kham, l.loai_kham, l.ma_lichhen, l.trieu_chung,
                          u.fullname AS ten_bacsi, u.phone AS phone_bacsi,
                          ck.ten AS ten_chuyenkhoa,
                          b.hoc_vi, b.noi_cong_tac
                   FROM hoso_benhan h
                   LEFT JOIN lichhen l ON h.id_lichhen = l.id
                   LEFT JOIN bacsi b ON h.id_bacsi = b.id
                   LEFT JOIN users u ON b.user_id = u.id
                   LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
                   WHERE h.id_benhnhan = $user_id AND h.id_lichhen = $view_id";
    $detail = mysqli_fetch_assoc(mysqli_query($conn, $detail_sql));
}

// Danh sách hồ sơ
$hoso_list_sql = "SELECT h.*,
                         l.ngay_kham, l.gio_kham, l.ma_lichhen,
                         u.fullname AS ten_bacsi,
                         ck.ten AS ten_chuyenkhoa
                  FROM hoso_benhan h
                  LEFT JOIN lichhen l ON h.id_lichhen = l.id
                  LEFT JOIN bacsi b ON h.id_bacsi = b.id
                  LEFT JOIN users u ON b.user_id = u.id
                  LEFT JOIN chuyenkhoa ck ON b.id_chuyenkhoa = ck.id
                  WHERE h.id_benhnhan = $user_id
                  ORDER BY h.created_at DESC";
$hoso_list = mysqli_query($conn, $hoso_list_sql);
$record_stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
    COUNT(h.id) AS total,
    COUNT(DISTINCT b.id_chuyenkhoa) AS specialties,
    MAX(l.ngay_kham) AS latest_visit
    FROM hoso_benhan h
    LEFT JOIN lichhen l ON h.id_lichhen = l.id
    LEFT JOIN bacsi b ON h.id_bacsi = b.id
    WHERE h.id_benhnhan = $user_id"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hồ sơ bệnh án - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
    @media print {
        .site-header, .site-footer, .no-print, nav { display: none !important; }
        .prescription-box { border: 2px solid #000 !important; }
    }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell patient-records-page">

    <?php if ($detail): ?>
    <!-- CHI TIẾT HỒ SƠ -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="ho-so-benh-an.php" class="btn btn-outline no-print">
            Quay lại
        </a>
        <button onclick="window.print()" class="btn btn-outline no-print">
            <i class="fa fa-print"></i> In hồ sơ
        </button>
    </div>

    <div class="prescription-box">
        <div class="prescription-header">
            <div>
                <h4 style="color:#0d6efd; margin:0;"><i class="fa fa-file-medical"></i> HỒ SƠ BỆNH ÁN ĐIỆN TỬ</h4>
                <small class="text-muted">Mã: #<?= htmlspecialchars($detail['ma_lichhen']) ?></small>
            </div>
            <div style="text-align:right;">
                <div><strong>Ngày khám:</strong> <?= date('d/m/Y', strtotime($detail['ngay_kham'])) ?></div>
                <div><strong>Giờ:</strong> <?= date('H:i', strtotime($detail['gio_kham'])) ?></div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div style="background:#f0f6ff; border-radius:10px; padding:16px;">
                    <h6 class="fw-bold text-primary mb-2"><i class="fa fa-user-doctor"></i> Bác sĩ khám</h6>
                    <div><strong><?= htmlspecialchars($detail['ten_bacsi']) ?></strong></div>
                    <div class="text-muted small"><?= htmlspecialchars($detail['hoc_vi'] ?? '') ?></div>
                    <div class="text-muted small"><i class="fa fa-stethoscope"></i> <?= htmlspecialchars($detail['ten_chuyenkhoa'] ?? '') ?></div>
                    <div class="text-muted small"><i class="fa fa-hospital"></i> <?= htmlspecialchars($detail['noi_cong_tac'] ?? '') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div style="background:#f0fff4; border-radius:10px; padding:16px;">
                    <h6 class="fw-bold text-success mb-2"><i class="fa fa-user"></i> Bệnh nhân</h6>
                    <?php
                    $bn = mysqli_fetch_assoc(mysqli_query($conn, "SELECT fullname, phone, ngaysinh, gender FROM users WHERE id=$user_id"));
                    ?>
                    <div><strong><?= htmlspecialchars($bn['fullname']) ?></strong></div>
                    <?php if ($bn['ngaysinh']): ?>
                    <div class="text-muted small"><i class="fa fa-calendar"></i> <?= date('d/m/Y', strtotime($bn['ngaysinh'])) ?></div>
                    <?php endif; ?>
                    <div class="text-muted small"><i class="fa fa-phone"></i> <?= htmlspecialchars($bn['phone'] ?? '') ?></div>
                </div>
            </div>
        </div>

        <?php if (!empty($detail['trieu_chung'])): ?>
        <div class="mb-3">
            <h6 class="fw-bold"><i class="fa fa-notes-medical text-warning"></i> Triệu chứng / Lý do khám</h6>
            <p style="background:#fffbeb; padding:12px; border-radius:8px; margin:0; color:#555;">
                <?= nl2br(htmlspecialchars($detail['trieu_chung'])) ?>
            </p>
        </div>
        <?php endif; ?>

        <div class="mb-3">
            <h6 class="fw-bold"><i class="fa fa-magnifying-glass text-primary"></i> Chẩn đoán</h6>
            <p style="background:#f0f6ff; padding:12px; border-radius:8px; margin:0; font-size:1rem; color:#333;">
                <?= nl2br(htmlspecialchars($detail['chan_doan'] ?? 'Chưa có thông tin')) ?>
            </p>
        </div>

        <?php if (!empty($detail['don_thuoc'])): ?>
        <div class="mb-3">
            <h6 class="fw-bold"><i class="fa fa-pills text-danger"></i> Đơn thuốc</h6>
            <?php
            $thuoc = json_decode($detail['don_thuoc'], true);
            if (is_array($thuoc) && count($thuoc) > 0):
            ?>
            <table class="table table-bordered table-sm" style="font-size:0.9rem;">
                <thead style="background:#fee2e2;">
                    <tr>
                        <th>#</th>
                        <th>Tên thuốc</th>
                        <th>Liều dùng</th>
                        <th>Số ngày</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($thuoc as $i => $t): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($t['ten'] ?? '') ?></strong></td>
                        <td><?= htmlspecialchars($t['lieu'] ?? '') ?></td>
                        <td><?= htmlspecialchars($t['ngay'] ?? '') ?> ngày</td>
                        <td><?= htmlspecialchars($t['ghi_chu'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p class="text-muted">Không có đơn thuốc</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($detail['loi_khuyen'])): ?>
        <div class="mb-3">
            <h6 class="fw-bold"><i class="fa fa-lightbulb text-warning"></i> Lời khuyên của bác sĩ</h6>
            <div style="background:#fffbeb; border-left:4px solid #f59e0b; padding:14px; border-radius:0 8px 8px 0; color:#555;">
                <?= nl2br(htmlspecialchars($detail['loi_khuyen'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($detail['tai_kham_sau']): ?>
        <div style="background:#d1fae5; padding:12px 16px; border-radius:8px; display:inline-flex; align-items:center; gap:8px;">
            <i class="fa fa-calendar-plus" style="color:#065f46;"></i>
            <strong style="color:#065f46;">Tái khám sau <?= $detail['tai_kham_sau'] ?> ngày</strong>
        </div>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <!-- DANH SÁCH HỒ SƠ -->
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">CHĂM SÓC SỨC KHỎE CỦA BẠN</p>
            <h2 class="page-title">Hồ sơ bệnh án điện tử</h2>
            <p class="page-subtitle">Lịch sử khám và thông tin sức khỏe của bạn, được lưu trữ tại một nơi.</p>
        </div>
        <a href="dat-lich.php" class="btn btn-primary record-booking-cta">
            <i class="fa fa-plus"></i> Đặt lịch mới
        </a>
    </div>

    <div class="record-stats-grid">
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--blue"><i class="fa fa-folder-open"></i></span>
            <div class="record-stat-copy">
                <p>Tổng hồ sơ</p>
                <div><strong><?= (int)$record_stats['total'] ?></strong><span> hồ sơ khám</span></div>
            </div>
        </article>
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--green"><i class="fa fa-stethoscope"></i></span>
            <div class="record-stat-copy">
                <p>Chuyên khoa đã khám</p>
                <div><strong><?= (int)$record_stats['specialties'] ?></strong><span> chuyên khoa</span></div>
            </div>
        </article>
        <article class="record-stat-card">
            <span class="record-stat-icon record-stat-icon--purple"><i class="fa fa-calendar-check"></i></span>
            <div class="record-stat-copy">
                <p>Lần khám gần nhất</p>
                <div><strong><?= !empty($record_stats['latest_visit']) ? date('d/m/Y', strtotime($record_stats['latest_visit'])) : '—' ?></strong></div>
            </div>
        </article>
    </div>

    <div class="records-layout">
    <section class="records-main">
    <div class="section-heading">
        <h3>Danh sách hồ sơ</h3>
        <span><?= (int)$record_stats['total'] ?> hồ sơ</span>
    </div>
    <?php if ((int)$record_stats['total'] === 0): ?>
    <div class="empty-state" style="background:white; border-radius:12px; box-shadow:var(--shadow);">
        <i class="fa fa-folder-open"></i>
        <p>Bạn chưa có hồ sơ bệnh án nào.<br>Hồ sơ sẽ được tạo sau khi hoàn thành lịch khám.</p>
    </div>
    <?php else: ?>
    <div class="records-list">
    <?php while ($hs = mysqli_fetch_assoc($hoso_list)): ?>
        <article class="card record-card">
            <div class="record-card-heading">
                <div class="record-card-icon"><i class="fa fa-file-medical"></i></div>
                <div>
                    <div class="fw-bold"><?= htmlspecialchars($hs['ten_bacsi']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($hs['ten_chuyenkhoa'] ?? '') ?></div>
                </div>
                <div class="record-card-date">
                    <i class="fa fa-calendar"></i> <?= date('d/m/Y', strtotime($hs['ngay_kham'])) ?>
                </div>
            </div>
            <div class="record-diagnosis">
                <span>Chẩn đoán</span>
                <strong><?= htmlspecialchars(mb_substr($hs['chan_doan'] ?? 'Chưa có', 0, 100, 'UTF-8')) ?><?= mb_strlen($hs['chan_doan'] ?? '', 'UTF-8') > 100 ? '…' : '' ?></strong>
                <small>Trích đoạn</small>
            </div>
            <div class="record-card-footer">
                <span>Xem chẩn đoán đầy đủ trong chi tiết hồ sơ</span>
                <a href="ho-so-benh-an.php?lichhen=<?= $hs['id_lichhen'] ?>" class="btn btn-primary btn-sm">
                    Xem chi tiết
                </a>
            </div>
        </article>
    <?php endwhile; ?>
    </div>
    <?php endif; ?>
    </section>
    <aside class="records-aside">
        <section class="support-card account-summary-card">
            <div class="support-card-icon"><i class="fa fa-folder-open"></i></div>
            <h3>Hồ sơ của bạn</h3>
            <strong><?= htmlspecialchars($_SESSION['fullname'] ?? '') ?></strong>
            <div class="account-summary-footer">
                <span>Tài khoản bệnh nhân</span>
                <strong>MedBook</strong>
            </div>
        </section>
        <section class="support-card privacy-card">
            <div class="support-card-icon"><i class="fa fa-shield-halved"></i></div>
            <h3>Sức khỏe riêng tư, an tâm lưu giữ</h3>
            <p>Chỉ chia sẻ hồ sơ với người bạn tin tưởng. Tránh gửi thông tin sức khỏe qua các kênh công khai.</p>
        </section>
        <section class="support-card record-contact-card">
            <div class="support-card-icon support-card-icon--green"><i class="fa fa-phone"></i></div>
            <div class="record-contact-copy">
                <div class="support-card-meta">Cần hỗ trợ về hồ sơ?</div>
                <a href="tel:02943855246">(0294) 3855246</a>
            </div>
            <p>Liên hệ khi thông tin khám cần điều chỉnh.</p>
        </section>
    </aside>
    </div>
    <?php endif; ?>

</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
