<?php
require_once '../check_admin.php';
require_once '../ketnoi.php';
require_once 'includes/pagination.php';

$msg = '';
$msg_type = '';

// Xóa
if (isset($_GET['xoa']) && is_numeric($_GET['xoa'])) {
    mysqli_query($conn, "UPDATE chuyenkhoa SET trangthai=0 WHERE id={$_GET['xoa']}");
    header("Location: chuyenkhoa.php?msg=xoa_ok");
    exit();
}

// Thêm / Sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten     = mysqli_real_escape_string($conn, trim($_POST['ten']));
    $mota    = mysqli_real_escape_string($conn, trim($_POST['mota'] ?? ''));
    $edit_id = (int)($_POST['edit_id'] ?? 0);

    if ($edit_id > 0) {
        $sql    = "UPDATE chuyenkhoa SET ten='$ten', mota='$mota' WHERE id=$edit_id";
        $ok_msg = 'Đã cập nhật chuyên khoa!';
    } else {
        $sql    = "INSERT INTO chuyenkhoa (ten, mota) VALUES ('$ten', '$mota')";
        $ok_msg = 'Đã thêm chuyên khoa mới!';
    }

    if (mysqli_query($conn, $sql)) {
        $msg = $ok_msg;
        $msg_type = 'success';
    } else {
        $msg = 'Lỗi: ' . mysqli_error($conn);
        $msg_type = 'danger';
    }
}

$edit_ck = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_ck = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM chuyenkhoa WHERE id={$_GET['edit']}"));
}

$specialty_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM chuyenkhoa WHERE trangthai=1");
$specialty_count = (int)mysqli_fetch_assoc($specialty_count_result)['total'];
$specialty_pagination = medbookAdminPaginationState($specialty_count, $_GET['page'] ?? 1);
$ck_list = mysqli_query($conn, "SELECT ck.*, COUNT(b.id) as so_bacsi
    FROM chuyenkhoa ck
    LEFT JOIN bacsi b ON ck.id = b.id_chuyenkhoa AND b.xac_thuc='da_xac_thuc'
    WHERE ck.trangthai=1
    GROUP BY ck.id
    ORDER BY ck.ten
    LIMIT {$specialty_pagination['per_page']} OFFSET {$specialty_pagination['offset']}");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý chuyên khoa - Admin</title>
    <link rel="stylesheet" href="/CN/style.css?v=19" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<main class="page-shell role-page admin-specialties-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">QUẢN TRỊ DANH MỤC</p>
            <h2 class="page-title">Quản lý chuyên khoa</h2>
            <p class="page-subtitle">Quản lý danh mục chuyên môn và theo dõi số bác sĩ thuộc từng chuyên khoa.</p>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= htmlspecialchars($msg_type, ENT_QUOTES, 'UTF-8') ?> admin-specialty-alert">
        <i class="fa fa-circle-check" aria-hidden="true"></i> <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'xoa_ok'): ?>
    <div class="alert alert-info admin-specialty-alert">
        <i class="fa fa-circle-info" aria-hidden="true"></i> Đã ẩn chuyên khoa.
    </div>
    <?php endif; ?>

    <div class="admin-specialty-layout">
        <section class="admin-specialty-form">
            <header class="admin-specialty-form-heading">
                <span class="admin-specialty-form-icon">
                    <i class="fa fa-<?= $edit_ck ? 'pen' : 'plus' ?>" aria-hidden="true"></i>
                </span>
                <div>
                    <p><?= $edit_ck ? 'CẬP NHẬT DANH MỤC' : 'TẠO DANH MỤC MỚI' ?></p>
                    <h3><?= $edit_ck ? 'Sửa chuyên khoa' : 'Thêm chuyên khoa' ?></h3>
                </div>
            </header>
            <form method="POST" action="" class="admin-specialty-form-fields">
                <?php if ($edit_ck): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$edit_ck['id'] ?>">
                <?php endif; ?>
                <label class="admin-specialty-field">
                    <span>Tên chuyên khoa <b>*</b></span>
                    <input type="text" name="ten" required value="<?= htmlspecialchars($edit_ck['ten'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="VD: Nội khoa">
                </label>
                <label class="admin-specialty-field">
                    <span>Mô tả</span>
                    <textarea name="mota" rows="5" placeholder="Thông tin về chuyên khoa"><?= htmlspecialchars($edit_ck['mota'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
                <button type="submit" class="admin-specialty-submit">
                    <i class="fa fa-save" aria-hidden="true"></i>
                    <?= $edit_ck ? 'Lưu thay đổi' : 'Thêm chuyên khoa' ?>
                </button>
                <?php if ($edit_ck): ?>
                <a href="chuyenkhoa.php" class="admin-specialty-cancel">Hủy chỉnh sửa</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="admin-specialty-list">
            <header class="admin-specialty-list-heading">
                <div>
                    <h3>Danh sách chuyên khoa</h3>
                    <p>Các chuyên khoa đang được hiển thị trên hệ thống.</p>
                </div>
                <span><?= $specialty_count ?> chuyên khoa</span>
            </header>
            <div class="admin-specialty-table-wrap">
                <table class="admin-specialty-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tên chuyên khoa</th>
                            <th>Bác sĩ</th>
                            <th>Mô tả</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($specialty_count === 0): ?>
                        <tr><td colspan="5" class="admin-specialty-empty">Chưa có chuyên khoa nào. Hãy thêm chuyên khoa mới để bắt đầu.</td></tr>
                    <?php else: ?>
                    <?php $i = $specialty_pagination['offset'] + 1; while ($ck = mysqli_fetch_assoc($ck_list)): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td class="admin-specialty-name"><?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="admin-specialty-doctor-count"><?= (int)$ck['so_bacsi'] ?> BS</span></td>
                            <td class="admin-specialty-description"><?= htmlspecialchars(mb_substr($ck['mota'] ?? '', 0, 50, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="admin-specialty-actions">
                                    <a href="?edit=<?= (int)$ck['id'] ?>&amp;page=<?= (int)$specialty_pagination['page'] ?>" class="admin-specialty-action is-edit" aria-label="Sửa chuyên khoa <?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>" title="Sửa chuyên khoa">
                                        <i class="fa fa-pen" aria-hidden="true"></i><span>Sửa</span>
                                    </a>
                                    <a href="?xoa=<?= (int)$ck['id'] ?>" class="admin-specialty-action is-hide" aria-label="Ẩn chuyên khoa <?= htmlspecialchars($ck['ten'], ENT_QUOTES, 'UTF-8') ?>" title="Ẩn chuyên khoa"
                                       onclick="return confirm('Ẩn chuyên khoa này?')">
                                        <i class="fa fa-eye-slash" aria-hidden="true"></i><span>Ẩn</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= medbookAdminPaginationLinks($specialty_pagination, [
                'edit' => $edit_ck['id'] ?? '',
            ]) ?>
            <div class="admin-specialty-list-footer">
                <i class="fa fa-circle-info" aria-hidden="true"></i>
                <?php if ($specialty_count > 0): ?>
                Hiển thị <?= (int)$specialty_pagination['from'] ?>–<?= (int)$specialty_pagination['to'] ?> trong <?= $specialty_count ?> chuyên khoa đang hoạt động.
                <?php else: ?>
                Chưa có chuyên khoa đang hoạt động.
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<footer class="admin-specialty-footer">
    <span>MedBook · Không gian quản trị hệ thống</span>
    <a href="tel:02943855246">Hỗ trợ: (0294) 3855246</a>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
