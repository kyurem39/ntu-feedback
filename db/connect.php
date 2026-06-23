<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "qlpa";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_errno) {
    error_log("Kết nối CSDL thất bại: " . $conn->connect_error);
    die("Không thể kết nối đến cơ sở dữ liệu.");
}

$conn->set_charset("utf8mb4");
?>