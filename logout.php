<?php
// Bắt đầu session để nhận diện người dùng hiện tại
session_start();

// Xóa toàn bộ dữ liệu đang lưu trong Session (xóa thông tin Admin, User...)
$_SESSION = array();

// Hủy hoàn toàn phiên làm việc
session_destroy();

// Đá người dùng về lại trang chủ
header("Location: index.php");
exit();
?>