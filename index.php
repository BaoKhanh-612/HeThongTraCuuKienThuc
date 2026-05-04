<?php
session_start();

// 1. GỌI FILE KẾT NỐI DATABASE
require 'db_connect.php'; 

// ==========================================
// 2. XỬ LÝ AJAX NGẦM: TRẢ VỀ NỘI DUNG BÀI HỌC
// ==========================================
if (isset($_GET['lesson_id'])) {
    $id = intval($_GET['lesson_id']);
    
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
    $stmt->execute([$id]);
    $lesson = $stmt->fetch();

    if ($lesson) {
        $stmtRelated = $pdo->prepare("SELECT id, title FROM lessons WHERE chapter = ? AND id != ? LIMIT 5");
        $stmtRelated->execute([$lesson['chapter'], $id]);
        $lesson['related'] = $stmtRelated->fetchAll();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($lesson);
        exit;
    } else {
        header("HTTP/1.0 404 Not Found");
        echo json_encode(['error' => 'Không tìm thấy bài học']);
        exit;
    }
}

// ==========================================
// 3. XỬ LÝ AJAX NGẦM: TÌM KIẾM BÀI HỌC
// ==========================================
if (isset($_GET['search_keyword'])) {
    $keyword = '%' . trim($_GET['search_keyword']) . '%';
    
    $stmt = $pdo->prepare("SELECT id, title, chapter, category FROM lessons WHERE title LIKE ? OR content LIKE ? LIMIT 10");
    $stmt->execute([$keyword, $keyword]);
    $results = $stmt->fetchAll();
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($results);
    exit;
}

// ==========================================
// 4. LẤY DỮ LIỆU ĐỂ VẼ MENU TRÁI
// ==========================================
$stmt = $pdo->query("SELECT s.name as subject_name, l.id, l.chapter, l.title, l.category 
                     FROM subjects s JOIN lessons l ON s.id = l.subject_id 
                     ORDER BY s.id, l.id");
$allLessons = $stmt->fetchAll();

$treeData = [];
foreach ($allLessons as $row) {
    $treeData[$row['subject_name']][$row['chapter']][] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'category' => $row['category']
    ];
}

// THÊM ĐOẠN NÀY ĐỂ BẮT BUỘC SẮP XẾP TỪ BÉ ĐẾN LỚN THEO SỐ
foreach ($treeData as $subject => $chapters) {
    uksort($treeData[$subject], function($a, $b) {
        // Dùng Regex (\d+) để tìm con số đầu tiên xuất hiện trong tên chương
        preg_match('/\d+/', $a, $numA);
        preg_match('/\d+/', $b, $numB);
        
        $valA = isset($numA[0]) ? (int)$numA[0] : 0;
        $valB = isset($numB[0]) ? (int)$numB[0] : 0;
        
        // Nếu tìm thấy số giống nhau thì mới xếp theo bảng chữ cái
        if ($valA === $valB) {
            return strcmp($a, $b);
        }
        // Xếp từ bé đến lớn dựa trên con số tìm được
        return $valA <=> $valB;
    });
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống Tra cứu kiến thức</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-okaidia.min.css" rel="stylesheet" />
    <style>
        /* CSS PHONG CÁCH W3SCHOOLS */
        body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; background-color: #fff; overflow: hidden; }
        
        /* Navbar trên cùng (Xám đen) */
        .w3-topnav { background-color: #282A35; color: white; height: 60px; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; }
        .w3-logo { font-size: 22px; font-weight: bold; letter-spacing: 1px; color: white; text-decoration: none; }
        .w3-logo span { color: #04AA6D; } /* Chữ xanh lá đặc trưng */
        
        /* Thanh tìm kiếm trên Header */
        .w3-search { position: relative; flex-grow: 1; max-width: 500px; margin: 0 30px; }
        .w3-search input { width: 100%; border-radius: 20px; padding: 6px 15px 6px 35px; border: none; outline: none; background: white; color: black; }
        .w3-search i { position: absolute; left: 12px; top: 8px; color: #555; font-style: normal; }

        /* Nút chức năng Header */
        .w3-nav-btn { background: #04AA6D; color: white; border: none; padding: 6px 15px; border-radius: 20px; font-weight: bold; text-decoration: none; font-size: 14px; margin-left: 10px;}
        .w3-nav-btn:hover { background: #059862; color: white;}
        .w3-btn-danger { background: #f44336; }
        .w3-btn-danger:hover { background: #da190b; }

        /* Chia cột Layout */
        .layout-container { display: flex; height: calc(100vh - 60px); }
        
        /* Cột trái & Cột phải (Xám nhạt) */
        .w3-sidebar { width: 250px; background-color: #E7E9EB; overflow-y: auto; padding-top: 20px; padding-bottom: 30px; flex-shrink: 0; }
        .w3-sidebar h4 { padding-left: 16px; font-weight: bold; color: #282A35; font-size: 18px; margin-bottom: 15px;}
        .chapter-title { padding: 10px 16px 5px; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
        .w3-sidebar a { display: block; padding: 6px 16px; color: black; text-decoration: none; font-size: 15px; transition: background 0.2s;}
        .w3-sidebar a:hover, .w3-sidebar a.active { background-color: #04AA6D; color: white; }

        /* Cột Giữa (Trắng tinh) */
        .w3-main { flex-grow: 1; background-color: #fff; overflow-y: auto; padding: 40px 50px; }
        .w3-main h1 { font-size: 40px; color: #282A35; font-weight: 400; margin-bottom: 20px;}
        .w3-badge { display: inline-block; background-color: #E7E9EB; padding: 5px 12px; font-size: 13px; border-radius: 4px; margin-bottom: 20px; }
        
        /* Nút xanh lá trong bài học */
        .w3-btn-action { background-color: #04AA6D; color: white; border: none; padding: 10px 24px; text-decoration: none; border-radius: 5px; font-size: 16px; transition: background 0.3s; }
        .w3-btn-action:hover { background-color: #059862; color: white; }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
    </style>
</head>
<body>

    <!-- NAVBAR (Tương đương W3Schools Top Menu) -->
    <div class="w3-topnav">
        <!-- Logo -->
        <a href="index.php" class="w3-logo">IT <span>LEARNING SYSTEM</span></a>

        <!-- Thanh Tìm Kiếm Đưa Lên Header -->
        <div class="w3-search">
            <i>🔍</i>
            <input type="text" id="searchInput" placeholder="Tìm kiếm tài liệu, ..." onkeyup="searchKnowledge()">
        </div>

        <!-- Role & Buttons -->
        <div>
            <?php if(isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                <span class="text-light me-2" style="font-size: 14px;">👑 Admin</span>
                <a href="admin.php" class="w3-nav-btn">Quản lý</a>
                <a href="logout.php" class="w3-nav-btn w3-btn-danger">Đăng xuất</a>
            <?php else: ?>
                <span class="text-light me-2" style="font-size: 14px;">👤 Người xem</span>
                <a href="login.php" class="w3-nav-btn">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- KHUNG CHỨA 3 CỘT -->
    <div class="layout-container">
        
        <!-- CỘT TRÁI: DANH SÁCH MENU -->
        <div class="w3-sidebar border-end">
            <?php foreach($treeData as $subName => $chapters): ?>
                <h4><?= htmlspecialchars($subName) ?></h4>
                <?php foreach($chapters as $chapName => $lessons): ?>
                    <div class="chapter-title"><?= htmlspecialchars($chapName) ?></div>
                    <?php foreach($lessons as $lesson): ?>
                        <a href="javascript:void(0)" onclick="loadLesson(<?= $lesson['id'] ?>, this)" class="lesson-link">
                            <?= htmlspecialchars($lesson['title']) ?>
                        </a>
                    <?php endforeach; ?>
                    <br>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <!-- CỘT GIỮA: NỘI DUNG CHÍNH -->
        <div class="w3-main" id="main-content">
            <div class="text-center" style="margin-top: 100px;">
                <h1 style="font-size: 50px;">Học Lập Trình & CSDL</h1>
                <p>Vui lòng chọn bài học ở thanh menu bên trái hoặc tìm kiếm ở trên.</p>
            </div>
        </div>

        <!-- CỘT PHẢI: LIÊN QUAN -->
        <div class="w3-sidebar border-start" style="width: 220px;" id="right-sidebar">
            <h4 style="font-size: 16px;">Kiến thức liên quan</h4>
            <div id="related-content">
                <p class="text-muted" style="padding: 10px 16px; font-size: 14px;">Chưa có dữ liệu</p>
            </div>
        </div>

    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-c.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-cpp.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-sql.min.js"></script>

    <script>
        function resetView() {
            document.getElementById('main-content').innerHTML = `
                <div class="text-center" style="margin-top: 100px;">
                    <h1 style="font-size: 50px;">Học Lập Trình & CSDL</h1>
                    <p>Vui lòng chọn bài học ở thanh menu bên trái hoặc tìm kiếm ở trên.</p>
                </div>`;
            document.getElementById('related-content').innerHTML = '<p class="text-muted" style="padding: 10px 16px; font-size: 14px;">Chưa có dữ liệu</p>';
            document.getElementById('searchInput').value = '';
            
            // Bỏ active highlight ở cột trái
            document.querySelectorAll('.lesson-link').forEach(el => el.classList.remove('active'));
        }

        function loadLesson(id, element = null) {
            // Đổi màu menu cột trái khi được click (giống W3Schools)
            if(element) {
                document.querySelectorAll('.lesson-link').forEach(el => el.classList.remove('active'));
                element.classList.add('active');
            }

            document.getElementById('main-content').innerHTML = `
                <div class="text-center mt-5"><div class="spinner-border text-success" role="status"></div></div>`;
            
            fetch(`index.php?lesson_id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.error) { alert(data.error); return; }
                    
                    document.getElementById('main-content').innerHTML = `
                        <h1>${data.title}</h1>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="w3-badge">Phân loại: ${data.category}</span>
                            <button onclick="resetView()" class="w3-btn-action">🏠 Trang chủ</button>
                        </div>
                        <div style="line-height: 1.8; font-size: 1.1rem; color: #333;">
                            ${data.content}
                        </div>
                    `;
                    Prism.highlightAll();

                    let relatedHTML = '';
                    if(data.related && data.related.length > 0) {
                        data.related.forEach(item => {
                            relatedHTML += `<a href="javascript:void(0)" onclick="loadLesson(${item.id})">👉 ${item.title}</a>`;
                        });
                    } else {
                        relatedHTML = '<p class="text-muted" style="padding: 10px 16px; font-size: 14px;">Không có bài học liên quan</p>';
                    }
                    document.getElementById('related-content').innerHTML = relatedHTML;
                });
        }

        function searchKnowledge() {
            let keyword = document.getElementById('searchInput').value.trim();
            if (keyword.length === 0) { resetView(); return; }

            document.getElementById('main-content').innerHTML = `
                <div class="text-center mt-5"><div class="spinner-border text-success" role="status"></div></div>`;

            fetch(`index.php?search_keyword=${encodeURIComponent(keyword)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        document.getElementById('main-content').innerHTML = `
                            <div class="text-center mt-5">
                                <h2>Không tìm thấy kết quả</h2>
                                <p>Không có bài học nào chứa từ khóa "${keyword}"</p>
                                <button onclick="resetView()" class="w3-btn-action mt-3">🏠 Quay lại</button>
                            </div>`;
                        return;
                    }

                    let html = `
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h1>Kết quả tìm kiếm cho: "${keyword}"</h1>
                            <button onclick="resetView()" class="w3-btn-action">❌ Đóng</button>
                        </div>
                        <div class="list-group">
                    `;
                    
                    data.forEach(item => {
                        html += `
                            <a href="javascript:void(0)" onclick="loadLesson(${item.id})" class="list-group-item list-group-item-action mb-3 border-0 border-start border-5 border-success shadow-sm p-3">
                                <h4 class="mb-1 text-dark">${item.title}</h4>
                                <small class="text-muted">Chương: ${item.chapter} | Thể loại: ${item.category}</small>
                            </a>
                        `;
                    });
                    
                    html += `</div>`;
                    document.getElementById('main-content').innerHTML = html;
                });
        }
    </script>
</body>
</html>