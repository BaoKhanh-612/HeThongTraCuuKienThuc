<?php
session_start();

// 1. KẾT NỐI DATABASE
$host = 'sql311.infinityfree.com';       // Điền MySQL Host
$db   = 'if0_41774091_tracuu';   // Điền MySQL Database Name
$user = 'if0_41774091';          // Điền MySQL User Name
$pass = 'W8QNkjinTjORZAV';       // Điền MySQL Password
$charset = 'utf8mb4';

require 'db_connect.php';

// 2. TỰ ĐỘNG TẠO BẢNG VÀ TÀI KHOẢN MẶC ĐỊNH (Nếu chưa có)
$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
)");

// Kiểm tra xem đã có tài khoản nào chưa, chưa có thì tạo tài khoản admin/123456
$checkAdmin = $pdo->query("SELECT * FROM admins")->fetch();
if (!$checkAdmin) {
    // Mã hóa mật khẩu cho an toàn
    $hashedPassword = password_hash('123456', PASSWORD_DEFAULT); 
    $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute(['admin', $hashedPassword]);
}

// Nếu đã đăng nhập rồi thì cho qua admin luôn
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

// 3. XỬ LÝ ĐĂNG NHẬP
$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Tìm user trong Database
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $adminUser = $stmt->fetch();

    // Kiểm tra mật khẩu (so sánh mật khẩu gõ vào với mật khẩu đã mã hóa trong DB)
    if ($adminUser && password_verify($password, $adminUser['password'])) {
        // Đăng nhập thành công -> Tạo session
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $adminUser['username'];
        
        // Chuyển hướng sang trang admin
        header('Location: admin.php');
        exit;
    } else {
        $error = "Tên đăng nhập hoặc mật khẩu không đúng!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập hệ thống</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-box { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
    </style>
</head>
<body>

<div class="login-box">
    <h3 class="text-center text-primary mb-4">🔐 Đăng Nhập Quản Trị</h3>
    
    <?php if ($error): ?>
        <div class="alert alert-danger text-center"><?= $error ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-3">
            <label class="form-label fw-bold">Tên đăng nhập</label>
            <input type="text" name="username" class="form-control" placeholder="Nhập: admin" required>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold">Mật khẩu</label>
            <input type="password" name="password" class="form-control" placeholder="Nhập: 123456" required>
        </div>
        <button type="submit" name="btn_login" class="btn btn-primary w-100 fw-bold">Đăng nhập</button>
    </form>
    
    <div class="text-center mt-3">
        <a href="index.php" class="text-decoration-none text-secondary">⬅️ Quay lại trang chủ</a>
    </div>
</div>

</body>
</html>