<?php
require_once 'ketnoi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.html");
    exit();
}

$fullname  = mysqli_real_escape_string($conn, trim($_POST['fullname']));
$username  = mysqli_real_escape_string($conn, trim($_POST['username']));
$email     = mysqli_real_escape_string($conn, trim($_POST['email']));
$phone     = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
$gender    = mysqli_real_escape_string($conn, $_POST['gender'] ?? 'Nam');
$ngaysinh  = !empty($_POST['ngaysinh']) ? mysqli_real_escape_string($conn, $_POST['ngaysinh']) : NULL;
$password  = $_POST['password'];
$confirm   = $_POST['confirm_password'];
$role      = in_array($_POST['role'], ['benhnhan','bacsi']) ? $_POST['role'] : 'benhnhan';

// Validate
if ($password !== $confirm) {
    header("Location: register.html?error=password_mismatch");
    exit();
}

if (strlen($password) < 6) {
    header("Location: register.html?error=short_password");
    exit();
}

// Kiểm tra username đã tồn tại
$check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' OR email = '$email'");
if (mysqli_num_rows($check) > 0) {
    header("Location: register.html?error=exists");
    exit();
}

$hashed = MD5($password);
$ngaysinh_sql = $ngaysinh ? "'$ngaysinh'" : "NULL";

$sql = "INSERT INTO users (username, password, email, fullname, phone, gender, ngaysinh, role)
        VALUES ('$username', '$hashed', '$email', '$fullname', '$phone', '$gender', $ngaysinh_sql, '$role')";

if (mysqli_query($conn, $sql)) {
    $new_id = mysqli_insert_id($conn);

    // Nếu đăng ký bác sĩ, tạo bản ghi trong bảng bacsi
    if ($role === 'bacsi') {
        mysqli_query($conn, "INSERT INTO bacsi (user_id, xac_thuc) VALUES ($new_id, 'cho_duyet')");
    }

    header("Location: /CN/login.php?success=1");
} else {
    header("Location: register.html?error=db");
}

mysqli_close($conn);
exit();
?>
