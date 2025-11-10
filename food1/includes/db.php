<?php
$conn = mysqli_connect("localhost", "root", "", "fastfood_db");
if (!$conn) die("Kết nối thất bại");
mysqli_set_charset($conn, "utf8mb4");
?>

