<?php
$conn = mysqli_connect("localhost", "root", "", "kham_benh");
if (!$conn) {
    die("Lỗi kết nối database: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
?>
