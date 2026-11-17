<?php
// Kiểm tra đăng nhập chung
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /CN/login.php");
    exit();
}
?>
