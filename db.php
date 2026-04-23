<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Mật khẩu của bạn
$dbname = 'quanganh_db'; // Tên database của bạn

// Tạo kết nối
$conn = new mysqli($host, $user, $pass, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối database thất bại: " . $conn->connect_error);
}

// Thiết lập mã hóa UTF-8 để hiển thị tiếng Việt chính xác
$conn->set_charset("utf8mb4");
?>