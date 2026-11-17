<?php
// Kiểm tra đăng nhập admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CN/login.php");
    exit();
}
?>
