<?php
session_start();
// Lùi lại 1 thư mục để gọi file cấu hình DB
require_once '../db.php';

// KIỂM TRA QUYỀN TRUY CẬP TRƯỚC TIÊN (BẢO MẬT)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Nếu không phải admin, lập tức đá về trang đăng nhập ở thư mục gốc
    header("Location: ../login.php");
    exit();
}

// --- XỬ LÝ XÓA SẢN PHẨM ---
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $conn->query("DELETE FROM products WHERE id = $del_id");
    header("Location: index.php"); 
    exit();
}

// --- XỬ LÝ THÊM/SỬA SẢN PHẨM ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_product'])) {
    $id = $_POST['product_id'];
    $category = $conn->real_escape_string($_POST['category']); 
    $code = $conn->real_escape_string($_POST['code']);
    $title = $conn->real_escape_string($_POST['title']);
    $price = $conn->real_escape_string($_POST['price']);
    $old_price = $conn->real_escape_string($_POST['old_price']);
    $saving = (int)$_POST['saving'];
    $warranty = $conn->real_escape_string($_POST['warranty']);
    $specs = $conn->real_escape_string($_POST['specs']);

    $image = isset($_POST['old_image']) ? $conn->real_escape_string($_POST['old_image']) : ''; 
    
    // Xử lý upload ảnh (Lưu ý đường dẫn ../images/)
    if(isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "../images/"; // Lưu ảnh vào thư mục images ở gốc
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        $file_name = time() . "_" . basename($_FILES["image_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
            // Đường dẫn lưu vào Database là "images/tên_file" để trang khách đọc được bình thường
            $image = "images/" . $file_name; 
        }
    }

    if (!empty($id)) {
        $sql = "UPDATE products SET category='$category', code='$code', title='$title', price='$price', old_price='$old_price', saving='$saving', image='$image', warranty='$warranty', specs='$specs' WHERE id=$id";
    } else {
        $sql = "INSERT INTO products (category, code, title, price, old_price, saving, image, warranty, specs) VALUES ('$category', '$code', '$title', '$price', '$old_price', '$saving', '$image', '$warranty', '$specs')";
    }
    $conn->query($sql);
    header("Location: index.php"); 
    exit();
}

// Lấy danh sách sản phẩm để hiển thị trên bảng Admin
$sql_all_products = "SELECT * FROM products ORDER BY id DESC";
$result_products = $conn->query($sql_all_products);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; }
        .admin-container { max-width: 1200px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #0b8a2e; margin-top: 0; }
        
        .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #eee;}
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px;}
        th, td { border: 1px solid #e5e7eb; padding: 12px; text-align: left; vertical-align: middle;}
        th { background-color: #0b8a2e; color: white; font-weight: bold;}
        tr:nth-child(even) { background-color: #f9fafb; }
        tr:hover { background-color: #f0fdf4; }
        
        img { max-width: 60px; border-radius: 4px; border: 1px solid #ddd;}
        
        .btn { padding: 8px 12px; text-decoration: none; border-radius: 4px; color: white; cursor: pointer; border: none; font-size: 13px; font-weight: bold; display: inline-block;}
        .btn-add { background: #0b8a2e; }
        .btn-add:hover { background: #166534; }
        .btn-edit { background: #f59e0b; margin-right: 5px;}
        .btn-edit:hover { background: #d97706; }
        .btn-delete { background: #ef4444; }
        .btn-delete:hover { background: #dc2626; }
        .btn-back { background: #4b5563; }
        .btn-back:hover { background: #374151; }
        
        /* Modal Style */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); z-index: 9999; justify-content: center; align-items: center; }
        .modal-content { background-color: white; padding: 30px; border-radius: 12px; width: 600px; max-width: 90%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.2);}
        .modal-content h3 { margin-top: 0; color: #0b8a2e; border-bottom: 2px solid #f3f4f6; padding-bottom: 10px; }
        .modal-content label { font-weight: bold; font-size: 13px; color: #374151; display: block; margin-top: 10px; margin-bottom: 5px;}
        .modal-content input, .modal-content select, .modal-content textarea { width: 100%; padding: 10px; margin-bottom: 5px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: inherit;}
        .modal-content input:focus, .modal-content select:focus, .modal-content textarea:focus { outline: none; border-color: #0b8a2e; }
        .form-row { display: flex; gap: 15px; }
        .form-col { flex: 1; }
    </style>
</head>
<body>

<div class="admin-container">
    <div class="header-actions">
        <h1><i class="fas fa-cogs"></i> Quản lý Sản Phẩm</h1>
        <div>
            <button class="btn btn-add" onclick="openAddModal()"><i class="fas fa-plus"></i> Thêm Sản Phẩm Mới</button>
            <a href="../index.php" class="btn btn-back"><i class="fas fa-external-link-alt"></i> Quay lại trang khách hàng</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50px; text-align: center;">ID</th>
                <th style="width: 80px; text-align: center;">Ảnh</th>
                <th>Mã SP</th>
                <th>Tên Sản Phẩm</th>
                <th>Danh mục</th>
                <th>Giá bán</th>
                <th style="width: 150px; text-align: center;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result_products->num_rows > 0): ?>
                <?php while($row = $result_products->fetch_assoc()): ?>
                <tr>
                    <td style="text-align: center;"><?php echo $row['id']; ?></td>
                    <td style="text-align: center;"><img src="../<?php echo $row['image']; ?>" alt="img"></td>
                    <td style="font-weight: bold;"><?php echo $row['code']; ?></td>
                    <td><?php echo $row['title']; ?></td>
                    <td><?php echo $row['category']; ?></td>
                    <td style="color: #d32f2f; font-weight: bold;"><?php echo $row['price']; ?></td>
                    <td style="text-align: center;">
                        <button class="btn btn-edit" 
                            data-id="<?php echo $row['id']; ?>"
                            data-category="<?php echo $row['category']; ?>" 
                            data-code="<?php echo $row['code']; ?>"
                            data-title="<?php echo htmlspecialchars($row['title']); ?>"
                            data-price="<?php echo $row['price']; ?>"
                            data-oldprice="<?php echo $row['old_price']; ?>"
                            data-saving="<?php echo $row['saving']; ?>"
                            data-image="../<?php echo $row['image']; ?>" 
                            data-warranty="<?php echo $row['warranty']; ?>"
                            data-specs="<?php echo htmlspecialchars($row['specs']); ?>"
                            onclick="openEditModal(this)"><i class="fas fa-edit"></i> Sửa</button>
                        <a href="index.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này không?');"><i class="fas fa-trash"></i> Xóa</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align: center; padding: 20px;">Chưa có sản phẩm nào.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="productModal" class="modal-overlay">
    <div class="modal-content">
        <h3 id="modalTitle">Thêm Sản Phẩm</h3>
        <form method="POST" action="index.php" enctype="multipart/form-data">
            <input type="hidden" name="product_id" id="form_id" value="">
            <input type="hidden" name="old_image" id="form_old_image" value="">
            
            <label>Danh mục sản phẩm:</label>
            <select name="category" id="form_category">
                <option value="pc_gaming_intel">PC Gaming Intel</option>
                <option value="pc_van_phong">PC Văn Phòng - Game Nhẹ</option>
                <option value="bo_may_tinh_choi_game">Bộ Máy Tính Chơi Game</option>
                <option value="pc_do_hoa">PC Đồ Hoạ</option>
                <option value="pc_gaming_amd">PC Gaming AMD</option>
                <option value="laptop">Laptop - Máy Tính Xách Tay</option>
                <option value="vo_case">Vỏ Case</option>
                <option value="man_hinh">Màn Hình Máy Tính</option>
                <option value="phim_chuot">Phím Chuột - Gaming Gear</option>
                <option value="thiet_bi_mang">Thiết Bị Mạng - Máy In - Phần Mềm</option>
                <option value="tan_nhiet">Tản Nhiệt - Cooling</option>
            </select>
            
            <div class="form-row">
                <div class="form-col" style="flex: 1;"><label>Mã SP:</label><input type="text" name="code" id="form_code" required></div>
                <div class="form-col" style="flex: 2;"><label>Tên Sản Phẩm:</label><input type="text" name="title" id="form_title" required></div>
            </div>
            
            <div class="form-row">
                <div class="form-col"><label>Giá bán:</label><input type="text" name="price" id="form_price" required></div>
                <div class="form-col"><label>Giá cũ:</label><input type="text" name="old_price" id="form_oldprice"></div>
                <div class="form-col" style="flex: 0.5;"><label>% Giảm:</label><input type="number" name="saving" id="form_saving"></div>
            </div>
            
            <label>Ảnh sản phẩm:</label>
            <input type="file" name="image_file" id="form_image_file" accept="image/*" style="border: 1px dashed #0b8a2e; background: #f0fdf4; cursor: pointer;">
            <div id="current_image_preview" style="margin-bottom: 10px; font-size: 13px; color: #666; font-style: italic;"></div>
            
            <label>Bảo hành:</label>
            <input type="text" name="warranty" id="form_warranty" value="36 Tháng">
            
            <label>Thông số kỹ thuật (Ngăn cách bằng dấu phẩy):</label>
            <textarea name="specs" id="form_specs" rows="3" required placeholder="Ví dụ: Core i5 12400F, RAM 16GB, SSD 500GB..."></textarea>
            
            <div style="text-align: right; margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">
                <button type="button" onclick="closeModal()" class="btn btn-back">Hủy bỏ</button>
                <button type="submit" name="save_product" class="btn btn-add">Lưu Sản Phẩm</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('modalTitle').innerText = "Thêm Sản Phẩm Mới";
        document.getElementById('form_id').value = "";
        document.getElementById('form_category').value = "pc_gaming_intel";
        document.getElementById('form_code').value = "";
        document.getElementById('form_title').value = "";
        document.getElementById('form_price').value = "";
        document.getElementById('form_oldprice').value = "";
        document.getElementById('form_saving').value = "";
        document.getElementById('form_old_image').value = "";
        document.getElementById('form_image_file').value = "";
        document.getElementById('current_image_preview').innerHTML = "Chưa có ảnh nào được chọn.";
        document.getElementById('form_warranty').value = "36 Tháng";
        document.getElementById('form_specs').value = "";
        document.getElementById('productModal').style.display = "flex";
    }

    function openEditModal(btn) {
        document.getElementById('modalTitle').innerText = "Sửa Sản Phẩm";
        document.getElementById('form_id').value = btn.getAttribute('data-id');
        document.getElementById('form_category').value = btn.getAttribute('data-category');
        document.getElementById('form_code').value = btn.getAttribute('data-code'); 
        document.getElementById('form_title').value = btn.getAttribute('data-title'); 
        document.getElementById('form_price').value = btn.getAttribute('data-price'); 
        document.getElementById('form_oldprice').value = btn.getAttribute('data-oldprice'); 
        document.getElementById('form_saving').value = btn.getAttribute('data-saving');
        
        let fullImgPath = btn.getAttribute('data-image');
        let dbImgPath = fullImgPath.replace('../', ''); // Cắt bớt ../ để lưu đúng vào Database
        document.getElementById('form_old_image').value = dbImgPath; 
        document.getElementById('form_image_file').value = "";
        
        document.getElementById('current_image_preview').innerHTML = "Ảnh hiện tại: <img src='" + fullImgPath + "' style='max-height: 40px; vertical-align: middle; margin-left: 10px; border-radius:4px;'>";
        
        document.getElementById('form_warranty').value = btn.getAttribute('data-warranty'); 
        document.getElementById('form_specs').value = btn.getAttribute('data-specs');
        document.getElementById('productModal').style.display = "flex";
    }

    function closeModal() { document.getElementById('productModal').style.display = "none"; }
</script>
</body>
</html>