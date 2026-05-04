<?php
// FILE NÀY CHỈ CHỨA THÔNG TIN KẾT NỐI

// Thông tin kết nối (Tùy bạn đang để ở XAMPP hay InfinityFree thì điền tương ứng)

// Nếu bạn đang dùng XAMPP thì dùng thông tin này:
$host = '127.0.0.1'; // Điền MySQL Host 
$db   = 'db_tracuu'; // Điền MySQL Database Name
$user = 'root';      // Điền MySQL User Name
$pass = '';          // Điền MySQL Password (XAMPP mặc định là rỗng)
$charset = 'utf8mb4';

// Nếu bạn đang dùng InfinityFree thì dùng thông tin này:

// $host = 'sql311.infinityfree.com'; // Điền MySQL Host
// $db   = 'if0_41774091_tracuu';     // Điền MySQL Database
// $user = 'if0_41774091';            // Điền MySQL User Name
// $pass = 'W8QNkjinTjORZAV';         // Điền MySQL Password
// $charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}
?>