<?php
session_start();
// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// 1. KẾT NỐI DATABASE
require 'db_connect.php'; 
$message = "";

// 2. XỬ LÝ XÓA BÀI HỌC
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = "<div class='alert alert-success'>🗑️ Đã xóa bài học thành công!</div>";
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>❌ Lỗi khi xóa: " . $e->getMessage() . "</div>";
    }
}

// 3. XỬ LÝ LƯU (THÊM MỚI HOẶC CẬP NHẬT)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_save'])) {
    $lesson_id  = $_POST['lesson_id'];
    $subject_id = $_POST['subject_id'];
    $chapter    = trim($_POST['chapter']);
    $title      = trim($_POST['title']);
    $category   = $_POST['category'];
    $content    = $_POST['content'];

    try {
        if (!empty($lesson_id)) {
            // Cập nhật bài đã có
            $sql = "UPDATE lessons SET subject_id=?, chapter=?, title=?, category=?, content=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$subject_id, $chapter, $title, $category, $content, $lesson_id]);
            $message = "<div class='alert alert-success'>✅ Đã cập nhật bài học thành công!</div>";
        } else {
            // Thêm bài mới
            $sql = "INSERT INTO lessons (subject_id, chapter, title, category, content) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$subject_id, $chapter, $title, $category, $content]);
            $message = "<div class='alert alert-success'>✅ Đã thêm bài học mới thành công!</div>";
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger'>❌ Lỗi: " . $e->getMessage() . "</div>";
    }
}

// 4. LẤY DỮ LIỆU ĐỂ ĐIỀN VÀO FORM KHI BẤM "SỬA"
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
    $stmt->execute([intval($_GET['edit_id'])]);
    $edit_data = $stmt->fetch();
}

// Lấy danh sách môn học cho thẻ Select
$subjects = $pdo->query("SELECT * FROM subjects")->fetchAll();

// Lấy danh sách bài học để in ra bảng
$lessons_list = $pdo->query("
    SELECT l.id, l.title, l.chapter, l.category, s.name as subject_name 
    FROM lessons l 
    JOIN subjects s ON l.subject_id = s.id 
    ORDER BY l.id DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý bài học - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- TẢI CKEDITOR 4 BẢN FULL (Đầy đủ tính năng Word) -->
    <script src="https://cdn.ckeditor.com/4.22.1/full/ckeditor.js"></script>
    
    <style>
        body { background-color: #f4f7f6; padding-top: 30px; padding-bottom: 50px; }
        .admin-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .table-hover tbody tr:hover { background-color: #f1f8ff; }
    </style>
</head>
<body>

<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-md-11"> 
            
            <?= $message ?>

            <!-- ============================================ -->
            <!-- PHẦN 1: FORM THÊM / SỬA BÀI HỌC              -->
            <!-- ============================================ -->
            <div class="admin-card border-top border-<?= $edit_data ? 'warning' : 'primary' ?> border-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="text-<?= $edit_data ? 'warning' : 'primary' ?> m-0">
                        <?= $edit_data ? '✏️ Sửa Bài Học: ' . htmlspecialchars($edit_data['title']) : '➕ Thêm Bài Học Mới' ?>
                    </h3>
                    <div>
                        <?php if($edit_data): ?>
                            <a href="admin.php" class="btn btn-outline-danger me-2 shadow-sm">❌ Hủy sửa</a>
                        <?php endif; ?>
                        <a href="index.php" class="btn btn-outline-secondary shadow-sm">🏠 Xem trang chủ</a>
                    </div>
                </div>

                <form action="admin.php" method="POST" id="lessonForm">
                    <!-- Gửi kèm ID nếu đang sửa -->
                    <input type="hidden" name="lesson_id" value="<?= $edit_data ? $edit_data['id'] : '' ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Chọn môn học <span class="text-danger">*</span>:</label>
                            <select name="subject_id" class="form-select" required>
                                <?php foreach($subjects as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($edit_data && $edit_data['subject_id'] == $s['id']) ? 'selected' : '' ?>>
                                        <?= $s['name'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Phân loại <span class="text-danger">*</span>:</label>
                            <select name="category" class="form-select" required>
                                <?php 
                                    $cats = ['Khái niệm', 'Tính chất', 'Dạng bài tập', 'Phương pháp giải'];
                                    foreach($cats as $cat): 
                                ?>
                                    <option value="<?= $cat ?>" <?= ($edit_data && $edit_data['category'] == $cat) ? 'selected' : '' ?>>
                                        <?= $cat ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Tên chương <span class="text-danger">*</span>:</label>
                            <input type="text" name="chapter" class="form-control" placeholder="VD: Chương 1. Cơ sở lập trình" required value="<?= $edit_data ? htmlspecialchars($edit_data['chapter']) : '' ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Tiêu đề bài học <span class="text-danger">*</span>:</label>
                            <input type="text" name="title" class="form-control" placeholder="VD: Vòng lặp For..." required value="<?= $edit_data ? htmlspecialchars($edit_data['title']) : '' ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Nội dung chi tiết <span class="text-danger">*</span>:</label>
                        <!-- Ô textarea sẽ được thay thế bằng CKEditor -->
                        <textarea name="content" id="editor"><?= $edit_data ? htmlspecialchars($edit_data['content']) : '' ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" name="btn_save" class="btn btn-<?= $edit_data ? 'warning' : 'primary' ?> btn-lg px-5 shadow-sm fw-bold">
                            <?= $edit_data ? '🔄 Cập nhật bài học' : '💾 Lưu bài học mới' ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- ============================================ -->
            <!-- PHẦN 2: DANH SÁCH BÀI HỌC                      -->
            <!-- ============================================ -->
            <div class="admin-card">
                <h3 class="text-secondary mb-4">📋 Danh sách bài học hiện có</h3>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Môn học</th>
                                <th>Chương</th>
                                <th>Tiêu đề</th>
                                <th>Phân loại</th>
                                <th class="text-center" style="width: 150px;">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($lessons_list) > 0): ?>
                                <?php foreach($lessons_list as $item): ?>
                                    <tr>
                                        <td><?= $item['id'] ?></td>
                                        <td><span class="badge bg-info text-dark"><?= $item['subject_name'] ?></span></td>
                                        <td><?= htmlspecialchars($item['chapter']) ?></td>
                                        <td class="fw-bold text-primary"><?= htmlspecialchars($item['title']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($item['category']) ?></span></td>
                                        <td class="text-center">
                                            <a href="admin.php?edit_id=<?= $item['id'] ?>" class="btn btn-sm btn-warning mb-1 fw-bold shadow-sm">✏️ Sửa</a>
                                            <a href="admin.php?delete_id=<?= $item['id'] ?>" class="btn btn-sm btn-danger mb-1 fw-bold shadow-sm" onclick="return confirm('⚠️ Bạn có chắc chắn muốn xóa bài [<?= htmlspecialchars($item['title']) ?>]?');">🗑️ Xóa</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Chưa có bài học nào trong hệ thống.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    CKEDITOR.replace('editor', {
        height: 400, 
        language: 'vi', 
        
        // 1. KÍCH HOẠT TÍNH NĂNG TẢI ẢNH VÀ COPY-PASTE
        extraPlugins: 'uploadimage',
        uploadUrl: 'upload.php',            // Dùng khi bạn bấm Ctrl+V hoặc Kéo thả ảnh vào
        filebrowserUploadUrl: 'upload.php', // Dùng khi bạn bấm nút Hình ảnh trên thanh công cụ

        // 2. THANH CÔNG CỤ (Đã thêm nút 'Image' vào nhóm insert)
        toolbar: [
            { name: 'document', items: ['Source', '-', 'Undo', 'Redo'] },
            { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', '-', 'RemoveFormat'] },
            { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'] },
            { name: 'insert', items: ['Image', 'Table', 'HorizontalRule', 'SpecialChar'] }, // ĐÃ CÓ NÚT IMAGE
            { name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize'] },
            { name: 'colors', items: ['TextColor', 'BGColor'] }
        ]
    });

    document.getElementById('lessonForm').addEventListener('submit', function(e) {
        var content = CKEDITOR.instances.editor.getData().trim();
        if (content === '') {
            e.preventDefault();
            alert('❌ Bạn chưa nhập "Nội dung chi tiết" cho bài học!');
            CKEDITOR.instances.editor.focus();
        }
    });
</script>

</body>
</html>