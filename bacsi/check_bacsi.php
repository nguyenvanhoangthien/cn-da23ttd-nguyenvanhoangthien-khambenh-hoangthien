<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'bacsi') {
    header("Location: /CN/login.php");
    exit();
}
?>
