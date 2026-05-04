<?php
// Thư mục lưu ảnh
$target_dir = "uploads/";

// Tự động tạo thư mục nếu bạn lỡ quên Bước 1
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Kiểm tra xem có ảnh được gửi lên không (qua việc Copy-Paste hoặc chọn File)
if (isset($_FILES['upload']['name'])) {
    // Đổi tên ảnh thêm dãy số thời gian phía trước để không bao giờ bị trùng tên
    $file_name = time() . '_' . basename($_FILES['upload']['name']);
    $target_file = $target_dir . $file_name;
    
    // Lưu ảnh vào thư mục
    if (move_uploaded_file($_FILES['upload']['tmp_name'], $target_file)) {
        // Gửi tín hiệu thành công về lại cho khung soạn thảo
        echo json_encode([
            "uploaded" => 1,
            "fileName" => $file_name,
            "url" => $target_file
        ]);
    } else {
        // Gửi tín hiệu lỗi
        echo json_encode([
            "uploaded" => 0,
            "error" => ["message" => "Không thể tải ảnh lên hệ thống!"]
        ]);
    }
}
?>