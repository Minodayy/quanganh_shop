<?php
session_start();
require_once '../db.php'; 

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// =========================================================================
// SỬA LỖI TỰ ĐỘNG: Tự động tạo các bảng Tiếng Việt theo chuẩn Báo Cáo
// =========================================================================
$conn->query("CREATE TABLE IF NOT EXISTS `khach_hang` (
  `maKH` int(11) NOT NULL AUTO_INCREMENT,
  `tenKH` varchar(100) NOT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `soDienThoai` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `loaiKhachHang` varchar(50) DEFAULT 'Khách truy cập',
  `ngayDangKy` date DEFAULT current_timestamp(),
  `trangThai` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`maKH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$conn->query("CREATE TABLE IF NOT EXISTS `don_hang` (
  `maDH` int(11) NOT NULL AUTO_INCREMENT,
  `maKH` int(11) NOT NULL,
  `ngayDat` date DEFAULT current_timestamp(),
  `tongTien` double DEFAULT 0,
  `trangThai` varchar(50) DEFAULT 'Chờ duyệt',
  PRIMARY KEY (`maDH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$conn->query("CREATE TABLE IF NOT EXISTS `phieu_sua_chua` (
  `maPhieu` int(11) NOT NULL AUTO_INCREMENT,
  `maKH` int(11) NOT NULL,
  `ngayNhan` date DEFAULT current_timestamp(),
  `trangThai` varchar(50) DEFAULT 'Tiếp nhận',
  PRIMARY KEY (`maPhieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
// =========================================================================


// --- XỬ LÝ XÓA KHÁCH HÀNG ---
if (isset($_GET['xoa_id'])) {
    $id = (int)$_GET['xoa_id'];
    $conn->query("DELETE FROM khach_hang WHERE maKH = $id");
    header("Location: quan_ly_khach_hang.php");
    exit();
}

// --- XỬ LÝ LƯU/CẬP NHẬT THÔNG TIN ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['luu_khach_hang'])) {
    $maKH = $_POST['maKH'];
    $tenKH = $conn->real_escape_string($_POST['tenKH']);
    $soDienThoai = $conn->real_escape_string($_POST['soDienThoai']);
    $email = $conn->real_escape_string($_POST['email']);
    $diaChi = $conn->real_escape_string($_POST['diaChi']);
    $loaiKhachHang = $conn->real_escape_string($_POST['loaiKhachHang']); // Trạng thái vòng đời
    $trangThai = (int)$_POST['trangThai'];

    if (!empty($maKH)) {
        // Cập nhật
        $sql_act = "UPDATE khach_hang SET tenKH='$tenKH', soDienThoai='$soDienThoai', email='$email', diaChi='$diaChi', loaiKhachHang='$loaiKhachHang', trangThai=$trangThai WHERE maKH=$maKH";
    } else {
        // Thêm mới
        $sql_act = "INSERT INTO khach_hang (tenKH, soDienThoai, email, diaChi, loaiKhachHang, ngayDangKy, trangThai) VALUES ('$tenKH', '$soDienThoai', '$email', '$diaChi', '$loaiKhachHang', NOW(), $trangThai)";
    }
    $conn->query($sql_act);
    header("Location: quan_ly_khach_hang.php");
    exit();
}

// --- XỬ LÝ TÌM KIẾM, LỌC & SẮP XẾP ---
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$filter_loai = isset($_GET['filter_loai']) ? $conn->real_escape_string($_GET['filter_loai']) : '';

// Truy vấn chuẩn hóa: Liên kết 3 bảng khach_hang, don_hang, phieu_sua_chua
$sql = "SELECT 
            kh.maKH, kh.tenKH, kh.soDienThoai, kh.email, kh.diaChi, kh.loaiKhachHang, kh.ngayDangKy, kh.trangThai,
            COUNT(DISTINCT dh.maDH) as tongLanMua,
            COUNT(DISTINCT psc.maPhieu) as tongLanSua
        FROM khach_hang kh
        LEFT JOIN don_hang dh ON kh.maKH = dh.maKH
        LEFT JOIN phieu_sua_chua psc ON kh.maKH = psc.maKH
        WHERE 1=1 ";

if ($search != '') {
    $sql .= " AND (kh.tenKH LIKE '%$search%' OR kh.soDienThoai LIKE '%$search%' OR kh.email LIKE '%$search%') ";
}
if ($filter_loai != '') {
    $sql .= " AND kh.loaiKhachHang = '$filter_loai' ";
}

$sql .= " GROUP BY kh.maKH ORDER BY kh.maKH DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Khách Hàng - QA Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">

    <style>
        :root { --sidebar-width: 280px; --primary: #10b981; --secondary: #3b82f6; --dark: #0f172a; --light-bg: #f8fafc; --danger: #ef4444; --warning: #f59e0b; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--light-bg); display: flex; color: #1e293b; }
        .sidebar { width: var(--sidebar-width); background: var(--dark); height: 100vh; position: fixed; color: white; display: flex; flex-direction: column; z-index: 100; }
        .sidebar-brand { padding: 30px; font-size: 22px; font-weight: 800; color: var(--primary); text-align: center; border-bottom: 1px solid #1e293b; }
        .sidebar-nav { flex: 1; padding: 20px 0; }
        .nav-link { padding: 14px 25px; display: flex; align-items: center; color: #94a3b8; text-decoration: none; font-weight: 500; transition: 0.2s; border-left: 4px solid transparent; }
        .nav-link i { margin-right: 15px; width: 20px; font-size: 18px; }
        .nav-link:hover, .nav-link.active { background: #1e293b; color: white; border-left-color: var(--primary); }
        .main { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 40px; box-sizing: border-box; }
        .search-bar { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); margin-bottom: 30px; border: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .search-bar .group { display: flex; flex-direction: column; gap: 5px; }
        .search-bar label { font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase;}
        .search-bar input, .search-bar select { padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; }
        .btn-search { background: var(--dark); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .table-container { background: white; border-radius: 20px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #f1f5f9; }
        .c-table { width: 100%; border-collapse: collapse; }
        .c-table th { background: #f8fafc; padding: 18px; text-align: left; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .c-table td { padding: 20px 18px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; font-size: 13px; }
        .badge { padding: 5px 10px; border-radius: 6px; font-size: 11px; font-weight: 800; color: #fff;}
        .badge-1 { background: #64748b; } 
        .badge-2 { background: #3b82f6; } 
        .badge-3 { background: #10b981; } 
        .badge-4 { background: #8b5cf6; } 
        .badge-5 { background: #f59e0b; } 
        .badge-6 { background: #ef4444; } 
        .badge-7 { background: #1e293b; } 
        .btn-add { background: var(--primary); color: white; border: none; padding: 12px 24px; border-radius: 10px; font-weight: 700; cursor: pointer; }
        .modal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(15,23,42,0.6); z-index:1000; justify-content: center; align-items: center; backdrop-filter: blur(4px); }
        .modal-content { background: white; width: 700px; padding: 40px; border-radius: 20px; max-height: 90vh; overflow-y: auto; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; margin-top: 5px; box-sizing: border-box; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-brand"><h4 class="fw-bold mb-0 text-white">QA TECH <span class="text-success">ADMIN</span></h4></div>
        <div class="sidebar-nav">
            <a href="index.php" class="nav-link"><i class="fas fa-th-large"></i>Tổng quan</a>
            <a href="quan_ly_khach_hang.php" class="nav-link active"><i class="fas fa-user-shield"></i>Quản lý khách hàng</a>
        </div>
        <div style="padding: 20px; margin-top: auto;">
            <a href="../logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-power-off"></i>Đăng xuất</a>
        </div>
    </div>

    <div class="main">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1 style="margin:0; font-size: 30px; font-weight: 800;">Quản Lý Vòng Đời Khách Hàng</h1>
                <p style="color: #64748b;">(Quy trình theo Sơ đồ Hình 2.9 - Báo Cáo Thực Tập)</p>
            </div>
            <button class="btn-add" onclick="openModal()"><i class="fas fa-plus"></i> Thêm Khách Hàng Mới</button>
        </div>

        <form method="GET" class="search-bar">
            <div class="group" style="flex: 2;">
                <label>TÌM KIẾM</label>
                <input type="text" name="search" placeholder="Tên, SĐT, email..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="group">
                <label>GIAI ĐOẠN (VÒNG ĐỜI)</label>
                <select name="filter_loai">
                    <option value="">Tất cả</option>
                    <option value="Khách truy cập" <?= ($filter_loai=='Khách truy cập')?'selected':'' ?>>Khách truy cập</option>
                    <option value="Quan tâm" <?= ($filter_loai=='Quan tâm')?'selected':'' ?>>Quan tâm</option>
                    <option value="Đã sử dụng" <?= ($filter_loai=='Đã sử dụng')?'selected':'' ?>>Đã sử dụng</option>
                    <option value="Quay lại" <?= ($filter_loai=='Quay lại')?'selected':'' ?>>Quay lại</option>
                    <option value="Thân thiết" <?= ($filter_loai=='Thân thiết')?'selected':'' ?>>Thân thiết</option>
                    <option value="Trung thành" <?= ($filter_loai=='Trung thành')?'selected':'' ?>>Trung thành (VIP)</option>
                    <option value="Ngừng sử dụng" <?= ($filter_loai=='Ngừng sử dụng')?'selected':'' ?>>Ngừng sử dụng</option>
                </select>
            </div>
            <button type="submit" class="btn-search"><i class="fas fa-filter"></i> Lọc</button>
            <a href="quan_ly_khach_hang.php" style="font-size: 12px; color: #64748b; text-decoration: none; margin-left: 10px;">Xóa bộ lọc</a>
        </form>

        <div class="table-container">
            <table class="c-table">
                <thead>
                    <tr>
                        <th>Mã KH</th>
                        <th>Họ Tên & Liên hệ</th>
                        <th>Giai đoạn Vòng Đời</th>
                        <th>Thống Kê Giao Dịch</th>
                        <th>Ngày Đăng Ký</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result && $result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?= $row['maKH'] ?></strong></td>
                        <td>
                            <div style="font-weight: 700;"><?= htmlspecialchars($row['tenKH']) ?></div>
                            <div style="font-size: 12px; color: #64748b;"><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($row['soDienThoai']) ?> | <?= htmlspecialchars($row['email']) ?></div>
                            <div style="font-size: 11px; color: #94a3b8;"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['diaChi']) ?></div>
                        </td>
                        <td>
                            <?php 
                                $badge_class = 'badge-1';
                                if($row['loaiKhachHang'] == 'Quan tâm') $badge_class = 'badge-2';
                                if($row['loaiKhachHang'] == 'Đã sử dụng') $badge_class = 'badge-3';
                                if($row['loaiKhachHang'] == 'Quay lại') $badge_class = 'badge-4';
                                if($row['loaiKhachHang'] == 'Thân thiết') $badge_class = 'badge-5';
                                if($row['loaiKhachHang'] == 'Trung thành') $badge_class = 'badge-6';
                                if($row['loaiKhachHang'] == 'Ngừng sử dụng') $badge_class = 'badge-7';
                            ?>
                            <span class="badge <?= $badge_class ?>"><?= $row['loaiKhachHang'] ?></span>
                            <div style="margin-top: 5px; font-size: 11px;">
                                T/Thái: <?= ($row['trangThai'] == 1) ? '<span style="color: green;">Đang hoạt động</span>' : '<span style="color: red;">Đã khóa</span>' ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 12px; font-weight: 600; color: #10b981;">Đã mua: <?= $row['tongLanMua'] ?> đơn hàng</div>
                            <div style="font-size: 12px; font-weight: 600; color: #ef4444;">Bảo trì/Sửa: <?= $row['tongLanSua'] ?> phiếu</div>
                        </td>
                        <td style="font-size: 13px;"><?= date('d/m/Y', strtotime($row['ngayDangKy'])) ?></td>
                        <td>
                            <a href="chi_tiet_khach_hang.php?id=<?= $row['maKH'] ?>" style="color: var(--secondary); margin-right: 15px; text-decoration: none;" title="Xem hồ sơ chi tiết">
                                <i class="fas fa-id-card fa-lg"></i>
                            </a>

                            <button type="button" onclick='editCustomer(<?= json_encode($row) ?>)' style="color: var(--warning); background:none; border:none; cursor:pointer;" title="Sửa thông tin nhanh">
                                <i class="fas fa-edit fa-lg"></i>
                            </button>

                            <button type="button" onclick="confirmDelete('quan_ly_khach_hang.php?xoa_id=<?= $row['maKH'] ?>', 'Xóa Khách Hàng Này?', 'Cảnh báo: Toàn bộ dữ liệu giao dịch, chứng từ và lịch sử hành trình của khách hàng này sẽ bị xóa vĩnh viễn!')" style="color: var(--danger); background:none; border:none; margin-left:15px; cursor:pointer;" title="Xóa khách hàng">
                                <i class="fas fa-trash-alt fa-lg"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align: center; padding: 30px;">Hệ thống chưa có khách hàng nào. Hãy thêm khách hàng mới!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="customerModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle" style="margin-top: 0;">Quản lý Hồ sơ Khách hàng</h2>
            <p style="color: #64748b; font-size: 13px; margin-bottom: 20px;">Cập nhật thông tin và trạng thái vòng đời khách hàng theo sơ đồ.</p>
            <form method="POST">
                <input type="hidden" name="maKH" id="form_id">
                
                <div class="form-row">
                    <div><label>Họ Tên Khách Hàng *</label><input type="text" name="tenKH" id="form_name" required></div>
                    <div><label>Số điện thoại *</label><input type="text" name="soDienThoai" id="form_phone" required></div>
                </div>
                <div class="form-row">
                    <div><label>Email</label><input type="email" name="email" id="form_email"></div>
                    <div><label>Địa chỉ cụ thể</label><input type="text" name="diaChi" id="form_address"></div>
                </div>

                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 20px 0;">

                <div class="form-row">
                    <div>
                        <label style="color: var(--primary);">Giai đoạn Vòng đời (Hình 2.9)</label>
                        <select name="loaiKhachHang" id="form_loaiKhachHang">
                            <option value="Khách truy cập">1. Khách truy cập (Chỉ xem Web)</option>
                            <option value="Quan tâm">2. Quan tâm (Có liên hệ tư vấn)</option>
                            <option value="Đã sử dụng">3. Đã sử dụng (Đã phát sinh giao dịch)</option>
                            <option value="Quay lại">4. Quay lại (Tiếp tục sử dụng DV)</option>
                            <option value="Thân thiết">5. Thân thiết (Đạt điểm tích lũy)</option>
                            <option value="Trung thành">6. Trung thành (Khách hàng VIP)</option>
                            <option value="Ngừng sử dụng">7. Ngừng sử dụng (Lâu không GD)</option>
                        </select>
                    </div>
                    <div>
                        <label>Trạng thái Tài khoản</label>
                        <select name="trangThai" id="form_trangThai">
                            <option value="1">Đang hoạt động</option>
                            <option value="0">Tạm khóa</option>
                        </select>
                    </div>
                </div>
                
                <div style="text-align: right; margin-top: 30px;">
                    <button type="button" onclick="closeModal()" style="padding:12px 20px; border:none; margin-right:10px; border-radius:8px; cursor:pointer; background: #e2e8f0; font-weight: 600;">Đóng Hủy</button>
                    <button type="submit" name="luu_khach_hang" class="btn-add"><i class="fas fa-save"></i> Lưu Hồ Sơ</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
    
    <script>
        // HÀM HIỂN THỊ CẢNH BÁO XÓA CHUYÊN NGHIỆP TƯƠNG TỰ TRANG CHI TIẾT
        function confirmDelete(url, title, text) {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444', 
                cancelButtonColor: '#64748b', 
                confirmButtonText: '<i class="fas fa-trash"></i> Xóa Vĩnh Viễn!',
                cancelButtonText: 'Hủy bỏ',
                reverseButtons: true, 
                borderRadius: '12px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            })
        }

        // Script điều khiển Modal Sửa Nhanh cũ
        const modal = document.getElementById('customerModal');
        function openModal() {
            document.getElementById('form_id').value = "";
            document.querySelector('form[method="POST"]').reset();
            modal.style.display = 'flex';
        }
        function editCustomer(data) {
            document.getElementById('form_id').value = data.maKH;
            document.getElementById('form_name').value = data.tenKH;
            document.getElementById('form_phone').value = data.soDienThoai;
            document.getElementById('form_email').value = data.email;
            document.getElementById('form_address').value = data.diaChi;
            document.getElementById('form_loaiKhachHang').value = data.loaiKhachHang;
            document.getElementById('form_trangThai').value = data.trangThai;
            modal.style.display = 'flex';
        }
        function closeModal() { modal.style.display = 'none'; }
        window.onclick = function(event) { if (event.target == modal) closeModal(); }
    </script>
</body>
</html>