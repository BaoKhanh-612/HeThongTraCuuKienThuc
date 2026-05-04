<?php
session_start();
// Hủy toàn bộ thông tin đăng nhập
session_destroy();
// Trả về trang chủ
header('Location: index.php');
exit;
?>