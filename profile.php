<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /CN/login.php"); exit(); }

require_once 'ketnoi.php';
$user_id = $_SESSION['user_id'];

$msg = '';
$msg_type = '';

// XỬ LÝ CẬP NHẬT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname  = mysqli_real_escape_string($conn, trim($_POST['fullname']));
    $phone     = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
    $gender    = mysqli_real_escape_string($conn, $_POST['gender'] ?? 'Nam');
    $ngaysinh  = !empty($_POST['ngaysinh']) ? "'".$_POST['ngaysinh']."'" : "NULL";
    $diachi    = mysqli_real_escape_string($conn, trim($_POST['diachi'] ?? ''));

    $update_sql = "UPDATE users SET fullname='$fullname', phone='$phone', gender='$gender',
                   ngaysinh=$ngaysinh, diachi='$diachi' WHERE id=$user_id";

    if (mysqli_query($conn, $update_sql)) {
        $_SESSION['fullname'] = $fullname;
        $msg = 'Cập nhật thông tin thành công!';
        $msg_type = 'success';

        // Nếu đổi mật khẩu
        if (!empty($_POST['new_password'])) {
            $old_pwd = MD5($_POST['old_password']);
            $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM users WHERE id=$user_id AND password='$old_pwd'"));
            if ($check) {
                if ($_POST['new_password'] === $_POST['confirm_new_password']) {
                    $new_pwd = MD5($_POST['new_password']);
                    mysqli_query($conn, "UPDATE users SET password='$new_pwd' WHERE id=$user_id");
                    $msg = 'Cập nhật thông tin và mật khẩu thành công!';
                } else {
                    $msg = 'Mật khẩu mới không khớp!';
                    $msg_type = 'danger';
                }
            } else {
                $msg = 'Mật khẩu hiện tại không đúng!';
                $msg_type = 'danger';
            }
        }
    } else {
        $msg = 'Cập nhật thất bại: ' . mysqli_error($conn);
        $msg_type = 'danger';
    }
}

// Lấy thông tin user
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
$role_badges = [
    'admin' => 'QUẢN TRỊ VIÊN',
    'bacsi' => 'BÁC SĨ',
    'benhnhan' => 'BỆNH NHÂN',
];
$role_badge = $role_badges[$_SESSION['role']] ?? 'MEDBOOK';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Thông tin cá nhân - MedBook</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php
if ($_SESSION['role'] === 'admin') include 'admin/includes/navbar.php';
elseif ($_SESSION['role'] === 'bacsi') include 'bacsi/includes/navbar.php';
else include 'includes/navbar.php';
?>

<main class="page-shell profile-page">
    <div class="page-heading">
        <div>
            <p class="page-eyebrow">TÀI KHOẢN MEDBOOK</p>
            <h2 class="page-title">Thông tin cá nhân</h2>
            <p class="page-subtitle">Quản lý thông tin của bạn để việc đặt lịch và chăm sóc sức khỏe thuận tiện hơn.</p>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
    <div class="alert alert-<?= $msg_type ?>">
        <i class="fa fa-<?= $msg_type==='success'?'circle-check':'circle-exclamation' ?>"></i> <?= $msg ?>
    </div>
    <?php endif; ?>

    <div class="profile-layout">
        <aside class="profile-sidebar">
            <section class="profile-account-card">
                <span class="profile-role-badge"><?= htmlspecialchars($role_badge) ?></span>
                <h3><?= htmlspecialchars($user['fullname'] ?? '') ?></h3>
                <p>@<?= htmlspecialchars($user['username'] ?? '') ?></p>
                <div class="profile-account-caption">Tài khoản MedBook của bạn</div>
            </section>
            <nav class="profile-section-nav" aria-label="Mục thông tin tài khoản">
                <a class="active" href="#personal-info"><i class="fa fa-id-card"></i> Thông tin cá nhân</a>
                <a href="#password-security"><i class="fa fa-lock"></i> Mật khẩu &amp; bảo mật</a>
                <a class="profile-logout-link" href="/CN/logout.php"><i class="fa fa-right-from-bracket"></i> Đăng xuất</a>
            </nav>
            <section class="profile-tip-card">
                <span class="profile-tip-icon"><i class="fa fa-shield-halved"></i></span>
                <h3>Thông tin đúng,<br>chăm sóc tốt hơn</h3>
                <p>Cập nhật số điện thoại để bác sĩ và bệnh viện dễ dàng liên hệ với bạn.</p>
            </section>
            <section class="profile-help-card">
                <span class="profile-help-icon"><i class="fa fa-phone"></i></span>
                <div>
                    <p>Cần hỗ trợ tài khoản?</p>
                    <a href="tel:02943855246">(0294) 3855246</a>
                </div>
            </section>
        </aside>

        <section class="profile-content">
            <form method="POST" action="">
                <section class="card profile-panel" id="personal-info">
                    <div class="profile-panel-heading">
                        <div class="profile-panel-icon"><i class="fa fa-id-card"></i></div>
                        <div>
                            <h3>Thông tin cá nhân</h3>
                            <p>Cập nhật thông tin liên hệ và thông tin cơ bản của bạn.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Họ và tên</label>
                        <input type="text" class="form-control" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Tên đăng nhập · Chỉ đọc</label>
                        <div class="profile-readonly-field">
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                            <i class="fa fa-lock" aria-hidden="true"></i>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Email · Chỉ đọc</label>
                        <div class="profile-readonly-field">
                            <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            <i class="fa fa-lock" aria-hidden="true"></i>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Số điện thoại</label>
                        <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Giới tính</label>
                        <select class="form-control" name="gender">
                            <option value="Nam" <?= $user['gender']==='Nam'?'selected':'' ?>>Nam</option>
                            <option value="Nữ" <?= $user['gender']==='Nữ'?'selected':'' ?>>Nữ</option>
                            <option value="Khác" <?= $user['gender']==='Khác'?'selected':'' ?>>Khác</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold">Ngày sinh</label>
                        <input type="date" class="form-control" name="ngaysinh" value="<?= $user['ngaysinh'] ?? '' ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Địa chỉ</label>
                        <input type="text" class="form-control" name="diachi" value="<?= htmlspecialchars($user['diachi'] ?? '') ?>" placeholder="Nhập địa chỉ của bạn">
                    </div>
                        </div>
                    </div>
                </section>

                <section class="card profile-panel" id="password-security">
                    <div class="profile-panel-heading">
                        <div class="profile-panel-icon profile-panel-icon--purple"><i class="fa fa-lock"></i></div>
                        <div>
                            <h3>Đổi mật khẩu</h3>
                            <p>Để trống các trường bên dưới nếu bạn không muốn thay đổi mật khẩu.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                    <div class="col-sm-4">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" class="form-control" name="old_password" placeholder="Mật khẩu cũ">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Mật khẩu mới</label>
                        <input type="password" class="form-control" name="new_password" placeholder="Mật khẩu mới" minlength="6">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label">Xác nhận mật khẩu mới</label>
                        <input type="password" class="form-control" name="confirm_new_password" placeholder="Xác nhận">
                    </div>
                        </div>
                        <div class="security-note"><i class="fa fa-circle-info"></i> Nên dùng mật khẩu riêng cho MedBook và không chia sẻ với người khác.</div>
                    </div>
                </section>

                <div class="profile-form-actions">
                    <span>Kiểm tra thông tin trước khi lưu thay đổi.</span>
                    <div class="profile-form-buttons">
                        <a href="profile.php" class="btn btn-outline">Hủy thay đổi</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Lưu thay đổi
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
