<?php
session_start();

// Nếu đã đăng nhập thì redirect luôn
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin': header("Location: /CN/admin/index.php"); exit();
        case 'bacsi':  header("Location: /CN/bacsi/index.php");  exit();
        default:       header("Location: /CN/index.php");        exit();
    }
}

require_once 'ketnoi.php';

$error   = '';
$success = '';
$logout  = '';

if (isset($_GET['error']))   $error   = $_GET['error'];
if (isset($_GET['success'])) $success = $_GET['success'];
if (isset($_GET['logout']))  $logout  = $_GET['logout'];

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['username']) || !isset($_POST['password'])) {
        $error = '1';
    } else {
        $username = mysqli_real_escape_string($conn, trim($_POST['username']));
        $password = MD5($_POST['password']);

        $sql    = "SELECT * FROM users WHERE username = '$username' AND password = '$password' AND trangthai = 'hoatdong'";
        $result = mysqli_query($conn, $sql);

        if (!$result) {
            die("Lỗi SQL: " . mysqli_error($conn));
        }

        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['email']    = $user['email'];

            mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE id = " . $user['id']);

            switch ($user['role']) {
                case 'admin': header("Location: /CN/admin/index.php"); exit();
                case 'bacsi':  header("Location: /CN/bacsi/index.php");  exit();
                default:       header("Location: /CN/index.php");        exit();
            }
        } else {
            $error = '1';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đăng nhập - Hệ thống Đặt Lịch Khám Bệnh</title>
    <link rel="stylesheet" href="/CN/style.css?v=17" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-aside">
        <div class="auth-aside-brand">
            <span class="brand-mark" aria-hidden="true"><i class="fa fa-plus"></i></span>
            <div><strong>MedBook</strong><small>Chăm sóc sức khỏe, kết nối an tâm</small></div>
        </div>
        <div class="auth-aside-intro">
            <span class="auth-kicker">ĐẶT LỊCH KHÁM BỆNH</span>
            <h1>Kết nối an tâm.<br>Chăm sóc trọn vẹn.</h1>
            <p>Tìm bác sĩ, đặt lịch khám và tư vấn y tế trực tuyến — đồng hành cùng bạn trên hành trình chăm sóc sức khỏe.</p>
        </div>
        <div class="auth-features">
            <div><span class="auth-feature-icon"><i class="fa fa-calendar-check"></i></span><span><strong>Đặt lịch khám thuận tiện</strong><small>Chọn bác sĩ và khung giờ phù hợp với bạn.</small></span></div>
            <div><span class="auth-feature-icon"><i class="fa fa-video"></i></span><span><strong>Kết nối bác sĩ từ xa</strong><small>Trao đổi trực tiếp qua cuộc gọi video.</small></span></div>
            <div><span class="auth-feature-icon"><i class="fa fa-file-medical"></i></span><span><strong>Theo dõi hồ sơ sức khỏe</strong><small>Xem lại đơn thuốc và lời khuyên từ bác sĩ.</small></span></div>
        </div>
        <div class="auth-aside-footer">
            <strong><i class="fa fa-hospital"></i> BỆNH VIỆN ĐẠI HỌC TRÀ VINH</strong>
            <span>Nền tảng đặt lịch khám &amp; tư vấn y tế trực tuyến</span>
            <small>© 2026 MedBook</small>
        </div>
    </aside>
    <main class="auth-content">
      <div class="auth-box">
        <div class="auth-logo">
            <p class="auth-form-kicker">TÀI KHOẢN MEDBOOK</p>
            <h2>Chào mừng trở lại</h2>
            <p>Đăng nhập để tiếp tục chăm sóc sức khỏe của bạn.</p>
        </div>

        <?php if ($error == '1'): ?>
        <div class="alert alert-danger">
            <i class="fa fa-circle-exclamation"></i> Tên đăng nhập hoặc mật khẩu không đúng!
        </div>
        <?php endif; ?>

        <?php if ($success == '1'): ?>
        <div class="alert alert-success">
            <i class="fa fa-circle-check"></i> Đăng ký thành công! Vui lòng đăng nhập.
        </div>
        <?php endif; ?>

        <?php if ($logout == '1'): ?>
        <div class="alert alert-info">
            <i class="fa fa-circle-info"></i> Bạn đã đăng xuất thành công.
        </div>
        <?php endif; ?>

        <form action="/CN/login.php" method="POST">
            <div class="form-group mb-3">
                <label for="username">
                    <i class="fa fa-user"></i> Tên đăng nhập
                </label>
                <input type="text" class="form-control" id="username" name="username"
                       placeholder="Nhập tên đăng nhập" required autofocus>
            </div>
            <div class="form-group mb-3">
                <label for="password">
                    <i class="fa fa-lock"></i> Mật khẩu
                </label>
                <div style="position:relative;">
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Nhập mật khẩu" required style="padding-right:44px;">
                    <button type="button" onclick="togglePwd()"
                            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#888;">
                        <i class="fa fa-eye" id="eye-icon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg mt-2">
                <i class="fa fa-right-to-bracket"></i> Đăng nhập
            </button>
        </form>

        <div class="auth-switch">
            Chưa có tài khoản?
            <a href="/CN/register.php" style="color:var(--primary); font-weight:600;">Đăng ký ngay</a>
        </div>
      </div>
      <div class="auth-support">
          <span>Hỗ trợ: <a href="tel:02943855246">(0294) 3855246</a></span>
          <a href="mailto:support@medbook.vn">support@medbook.vn</a>
      </div>
    </main>
</div>

<script>
function togglePwd() {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('eye-icon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'fa fa-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'fa fa-eye';
    }
}
</script>
</body>
</html>
