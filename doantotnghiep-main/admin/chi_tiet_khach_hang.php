<?php
session_start();
require_once '../db.php';

function addColumnSafe($conn, $tableName, $columnName, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE `$tableName` ADD `$columnName` $definition");
    }
}

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: quan_ly_khach_hang.php");
    exit();
}

$maKH = (int)$_GET['id'];
$admin_user = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// =========================================================================
// KHỞI TẠO CẤU TRÚC BẢNG - ĐỒNG BỘ VỚI CƠ SỞ DỮ LIỆU THIẾT KẾ
// =========================================================================

// Bảng khách hàng
$conn->query("CREATE TABLE IF NOT EXISTS `khach_hang` (
    `maKH` int(11) NOT NULL AUTO_INCREMENT,
    `tenKH` varchar(100) NOT NULL,
    `diaChi` varchar(255) DEFAULT NULL,
    `soDienThoai` varchar(15) DEFAULT NULL,
    `email` varchar(100) DEFAULT NULL,
    `loaiKhachHang` varchar(50) DEFAULT 'Khách truy cập',
    `ngayDangKy` date DEFAULT (CURRENT_DATE),
    `trangThai` tinyint(1) DEFAULT 1,
    PRIMARY KEY (`maKH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng đơn hàng
$conn->query("CREATE TABLE IF NOT EXISTS `don_hang` (
    `maDH` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `ngayDat` date DEFAULT (CURRENT_DATE),
    `diaChiGiaoHang` varchar(255) DEFAULT NULL,
    `phuongThucThanhToan` varchar(100) DEFAULT 'Tiền mặt',
    `tinhTrangThanhToan` varchar(50) DEFAULT 'Chưa thanh toán',
    `kenhBanHang` varchar(50) DEFAULT 'Tại shop',
    `tongTien` double DEFAULT 0,
    `trangThai` varchar(50) DEFAULT 'Chờ duyệt',
    `ghiChu` text DEFAULT NULL,
    PRIMARY KEY (`maDH`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

addColumnSafe($conn, 'don_hang', 'ghiChu', 'TEXT DEFAULT NULL');
addColumnSafe($conn, 'don_hang', 'kenhBanHang', "VARCHAR(50) DEFAULT 'Tại shop'");
addColumnSafe($conn, 'don_hang', 'phuongThucThanhToan', "VARCHAR(50) DEFAULT 'Tiền mặt'");
addColumnSafe($conn, 'don_hang', 'tinhTrangThanhToan', "VARCHAR(50) DEFAULT 'Chưa thanh toán'");
addColumnSafe($conn, 'chi_tiet_don_hang', 'maSanPham', 'VARCHAR(50) DEFAULT NULL');
addColumnSafe($conn, 'phieu_sua_chua', 'maThietBi', 'INT DEFAULT NULL');

// Bảng chi tiết đơn hàng
$conn->query("CREATE TABLE IF NOT EXISTS `chi_tiet_don_hang` (
    `maCTDH` int(11) NOT NULL AUTO_INCREMENT,
    `maDH` int(11) NOT NULL,
    `maSanPham` varchar(50) DEFAULT NULL,
    `tenSanPham` varchar(255) NOT NULL,
    `soLuong` int(11) DEFAULT 1,
    `donGia` double DEFAULT 0,
    `thanhTien` double DEFAULT 0,
    PRIMARY KEY (`maCTDH`),
    FOREIGN KEY (`maDH`) REFERENCES `don_hang`(`maDH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng thiết bị khách hàng
$conn->query("CREATE TABLE IF NOT EXISTS `thiet_bi_khach_hang` (
    `maThietBi` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `tenThietBi` varchar(200) NOT NULL,
    `loaiThietBi` varchar(100) DEFAULT NULL,
    `hangSanXuat` varchar(100) DEFAULT NULL,
    `tinhTrang` text DEFAULT NULL,
    PRIMARY KEY (`maThietBi`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng phiếu sửa chữa
$conn->query("CREATE TABLE IF NOT EXISTS `phieu_sua_chua` (
    `maPhieu` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `maThietBi` int(11) DEFAULT NULL,
    `tenThietBi` varchar(200) DEFAULT NULL,
    `moTaLoi` text DEFAULT NULL,
    `ngayNhan` date DEFAULT (CURRENT_DATE),
    `ngayTra` date DEFAULT NULL,
    `chiPhi` double DEFAULT 0,
    `trangThai` varchar(50) DEFAULT 'Tiếp nhận',
    PRIMARY KEY (`maPhieu`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Hàm kiểm tra và thêm cột an toàn
function addColumnIfNotExists($conn, $table, $column, $definition) {
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE `$table` ADD `$column` $definition");
    }
}

addColumnIfNotExists($conn, 'phieu_sua_chua', 'maThietBi', 'INT DEFAULT NULL');

// Bảng chi tiết báo giá sửa chữa
$conn->query("CREATE TABLE IF NOT EXISTS `chi_tiet_bao_gia` (
    `maBaoGia` int(11) NOT NULL AUTO_INCREMENT,
    `maPhieu` int(11) NOT NULL,
    `loaiHang` varchar(100) DEFAULT 'Linh kiện',
    `tenHang` varchar(255) NOT NULL,
    `soLuong` int(11) DEFAULT 1,
    `donGia` double DEFAULT 0,
    `thanhTien` double DEFAULT 0,
    `baoHanh` varchar(100) DEFAULT NULL,
    PRIMARY KEY (`maBaoGia`),
    FOREIGN KEY (`maPhieu`) REFERENCES `phieu_sua_chua`(`maPhieu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng lịch sử cập nhật trạng thái sửa chữa
$conn->query("CREATE TABLE IF NOT EXISTS `lich_su_sua_chua` (
    `maLog` int(11) NOT NULL AUTO_INCREMENT,
    `maPhieu` int(11) NOT NULL,
    `trangThaiCu` varchar(100) DEFAULT NULL,
    `trangThaiMoi` varchar(100) NOT NULL,
    `ghiChu` text DEFAULT NULL,
    `nguoiThucHien` varchar(100) DEFAULT 'Admin',
    `vaiTro` varchar(50) DEFAULT 'Nhân viên',
    `thoiGian` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`maLog`),
    FOREIGN KEY (`maPhieu`) REFERENCES `phieu_sua_chua`(`maPhieu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng ảnh phiếu sửa chữa
$conn->query("CREATE TABLE IF NOT EXISTS `anh_phieu_sua` (
    `maAnh` int(11) NOT NULL AUTO_INCREMENT,
    `maPhieu` int(11) NOT NULL,
    `duongDan` varchar(255) NOT NULL,
    `loaiAnh` varchar(50) DEFAULT 'truoc',
    `moTa` text DEFAULT NULL,
    `nguoiUpload` varchar(100) DEFAULT 'Admin',
    `ngayUpload` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`maAnh`),
    FOREIGN KEY (`maPhieu`) REFERENCES `phieu_sua_chua`(`maPhieu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng bảo hành
$conn->query("CREATE TABLE IF NOT EXISTS `bao_hanh` (
    `maBaoHanh` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `tenSP` varchar(200) NOT NULL,
    `ngayBatDau` date NOT NULL,
    `ngayKetThuc` date NOT NULL,
    `thoiHan` varchar(50) DEFAULT NULL,
    `dieuKienBaoHanh` text DEFAULT NULL,
    `trangThai` varchar(50) DEFAULT 'Còn bảo hành',
    PRIMARY KEY (`maBaoHanh`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

addColumnSafe($conn, 'bao_hanh', 'thoiHan', 'VARCHAR(50) DEFAULT NULL');

// Bảng nhật ký giao tiếp
$conn->query("CREATE TABLE IF NOT EXISTS `nhat_ky_giao_tiep` (
    `maNK` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `nguoiPhuTrach` varchar(100) NOT NULL,
    `hinhThuc` varchar(50) NOT NULL,
    `noiDung` text NOT NULL,
    `thoiGian` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`maNK`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Bảng bộ tài liệu
$conn->query("CREATE TABLE IF NOT EXISTS `bo_tai_lieu` (
    `maBo` int(11) NOT NULL AUTO_INCREMENT,
    `maKH` int(11) NOT NULL,
    `loaiTaiLieu` varchar(100) NOT NULL,
    `tenTaiLieu` varchar(255) NOT NULL,
    `ngayTaiLen` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`maBo`),
    FOREIGN KEY (`maKH`) REFERENCES `khach_hang`(`maKH`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$conn->query("CREATE TABLE IF NOT EXISTS `chi_tiet_tai_lieu` (
    `maCT` int(11) NOT NULL AUTO_INCREMENT,
    `maBo` int(11) NOT NULL,
    `duongDan` varchar(255) NOT NULL,
    PRIMARY KEY (`maCT`),
    FOREIGN KEY (`maBo`) REFERENCES `bo_tai_lieu`(`maBo`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// =========================================================================
// XỬ LÝ POST: THÊM MỚI DỮ LIỆU
// =========================================================================

// Thêm nhật ký giao tiếp
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['them_nhat_ky'])) {
    $hinhThuc = $conn->real_escape_string($_POST['hinhThuc']);
    $noiDung  = $conn->real_escape_string($_POST['noiDung']);
    $conn->query("INSERT INTO nhat_ky_giao_tiep (maKH, nguoiPhuTrach, hinhThuc, noiDung) VALUES ($maKH, '$admin_user', '$hinhThuc', '$noiDung')");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Thêm đơn hàng chi tiết
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['them_don_hang_chi_tiet'])) {
    $ngayDat             = $conn->real_escape_string($_POST['ngayDat']);
    $trangThai           = $conn->real_escape_string($_POST['trangThai']);
    $ghiChu              = $conn->real_escape_string($_POST['ghiChu'] ?? '');
    $kenhBanHang         = $conn->real_escape_string($_POST['kenhBanHang'] ?? 'Tại shop');
    $phuongThucThanhToan = $conn->real_escape_string($_POST['phuongThucThanhToan'] ?? 'Tiền mặt');
    $tinhTrangThanhToan  = $conn->real_escape_string($_POST['tinhTrangThanhToan'] ?? 'Chưa thanh toán');
    $diaChiGiaoHang      = $conn->real_escape_string($_POST['diaChiGiaoHang'] ?? '');

    $conn->query("INSERT INTO don_hang (maKH, ngayDat, trangThai, ghiChu, kenhBanHang, phuongThucThanhToan, tinhTrangThanhToan, diaChiGiaoHang, tongTien)
                  VALUES ($maKH, '$ngayDat', '$trangThai', '$ghiChu', '$kenhBanHang', '$phuongThucThanhToan', '$tinhTrangThanhToan', '$diaChiGiaoHang', 0)");
    $maDH = $conn->insert_id;

    $tongTienDon = 0;
    if (isset($_POST['tenSP']) && is_array($_POST['tenSP'])) {
        for ($i = 0; $i < count($_POST['tenSP']); $i++) {
            if (!empty($_POST['tenSP'][$i])) {
                $maSanPham = $conn->real_escape_string($_POST['maSP'][$i] ?? '');
                $tenSP     = $conn->real_escape_string($_POST['tenSP'][$i]);
                $soLuong   = (int)($_POST['soLuong'][$i] ?? 1);
                $donGia    = (double)($_POST['donGia'][$i] ?? 0);
                $thanhTien = $soLuong * $donGia;
                $tongTienDon += $thanhTien;
                $conn->query("INSERT INTO chi_tiet_don_hang (maDH, maSanPham, tenSanPham, soLuong, donGia, thanhTien)
                              VALUES ($maDH, '$maSanPham', '$tenSP', $soLuong, $donGia, $thanhTien)");
            }
        }
    }
    $conn->query("UPDATE don_hang SET tongTien = $tongTienDon WHERE maDH = $maDH");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Thêm phiếu sửa chữa
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['them_phieu_sua'])) {
    $tenThietBi = $conn->real_escape_string($_POST['tenThietBi'] ?? '');
    $moTaLoi    = $conn->real_escape_string($_POST['moTaLoi'] ?? '');
    $ngayNhan   = $conn->real_escape_string($_POST['ngayNhan']);
    $ngayTra    = !empty($_POST['ngayTra']) ? "'" . $conn->real_escape_string($_POST['ngayTra']) . "'" : 'NULL';
    $chiPhi     = (double)($_POST['chiPhi'] ?? 0);
    $trangThai  = $conn->real_escape_string($_POST['trangThai']);
    $conn->query("INSERT INTO phieu_sua_chua (maKH, tenThietBi, moTaLoi, ngayNhan, ngayTra, chiPhi, trangThai)
                  VALUES ($maKH, '$tenThietBi', '$moTaLoi', '$ngayNhan', $ngayTra, $chiPhi, '$trangThai')");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Thêm bảo hành
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['them_bao_hanh'])) {
    $tenSP           = $conn->real_escape_string($_POST['tenSP']);
    $ngayBatDau      = $conn->real_escape_string($_POST['ngayBatDau']);
    $ngayKetThuc     = $conn->real_escape_string($_POST['ngayKetThuc']);
    $thoiHan         = $conn->real_escape_string($_POST['thoiHan'] ?? '');
    $dieuKien        = $conn->real_escape_string($_POST['dieuKienBaoHanh'] ?? '');
    $trangThai       = $conn->real_escape_string($_POST['trangThai']);
    $conn->query("INSERT INTO bao_hanh (maKH, tenSP, ngayBatDau, ngayKetThuc, thoiHan, dieuKienBaoHanh, trangThai)
                  VALUES ($maKH, '$tenSP', '$ngayBatDau', '$ngayKetThuc', '$thoiHan', '$dieuKien', '$trangThai')");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Tải lên tài liệu
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tai_len_tai_lieu'])) {
    $loaiTaiLieu = $conn->real_escape_string($_POST['loaiTaiLieu']);
    $tenTaiLieu  = $conn->real_escape_string($_POST['tenTaiLieu']);
    $upload_dir  = '../uploads/documents/';
    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
    if (isset($_FILES['fileTaiLieu']) && !empty($_FILES['fileTaiLieu']['name'][0])) {
        $conn->query("INSERT INTO bo_tai_lieu (maKH, loaiTaiLieu, tenTaiLieu) VALUES ($maKH, '$loaiTaiLieu', '$tenTaiLieu')");
        $maBo = $conn->insert_id;
        for ($i = 0; $i < count($_FILES['fileTaiLieu']['name']); $i++) {
            if ($_FILES['fileTaiLieu']['error'][$i] == 0) {
                $file_name = time() . '_' . $i . '_' . basename($_FILES['fileTaiLieu']['name'][$i]);
                $target_file = $upload_dir . $file_name;
                $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'docx', 'doc'];
                if (in_array(strtolower(pathinfo($target_file, PATHINFO_EXTENSION)), $allowed_ext)) {
                    if (move_uploaded_file($_FILES["fileTaiLieu"]["tmp_name"][$i], $target_file)) {
                        $conn->query("INSERT INTO chi_tiet_tai_lieu (maBo, duongDan) VALUES ($maBo, 'uploads/documents/$file_name')");
                    }
                }
            }
        }
    }
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Upload ảnh minh họa
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_anh_sua'])) {
    $maPhieu = (int)$_POST['maPhieu'];
    $loaiAnh = $conn->real_escape_string($_POST['loaiAnh']);
    $moTa = $conn->real_escape_string($_POST['moTa'] ?? '');
    $nguoiUpload = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
    
    $upload_dir = '../uploads/repair_images/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    if (isset($_FILES['fileAnh']) && $_FILES['fileAnh']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($_FILES['fileAnh']['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed)) {
            $file_name = time() . '_' . $maPhieu . '_' . $loaiAnh . '.' . $file_ext;
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['fileAnh']['tmp_name'], $target_file)) {
                $duongDan = 'uploads/repair_images/' . $file_name;
                $conn->query("INSERT INTO anh_phieu_sua (maPhieu, duongDan, loaiAnh, moTa, nguoiUpload) 
                              VALUES ($maPhieu, '$duongDan', '$loaiAnh', '$moTa', '$nguoiUpload')");
            }
        }
    }
    
    header("Location: chi_tiet_khach_hang.php?id=" . $maKH);
    exit();
}

// Xóa ảnh
if (isset($_GET['xoa_anh']) && isset($_GET['maPhieu'])) {
    $maAnh = (int)$_GET['xoa_anh'];
    $maPhieu = (int)$_GET['maPhieu'];
    
    $anh_res = $conn->query("SELECT duongDan FROM anh_phieu_sua WHERE maAnh = $maAnh");
    $anh = ($anh_res && $anh_res->num_rows > 0) ? $anh_res->fetch_assoc() : null;
    if ($anh && file_exists('../' . $anh['duongDan'])) {
        unlink('../' . $anh['duongDan']);
    }
    $conn->query("DELETE FROM anh_phieu_sua WHERE maAnh = $maAnh");
    
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// =========================================================================
// XỬ LÝ POST: CẬP NHẬT (UPDATE)
// =========================================================================

// Sửa đơn hàng
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sua_don_hang'])) {
    $maDH   = (int)$_POST['maDH'];
    $maKH   = (int)$_POST['maKH'];
    $tenKH  = $conn->real_escape_string($_POST['tenKH']);
    $sdt    = $conn->real_escape_string($_POST['soDienThoai']);
    $email  = $conn->real_escape_string($_POST['email']);
    $diaChi = $conn->real_escape_string($_POST['diaChi']);
    $conn->query("UPDATE khach_hang SET tenKH='$tenKH', soDienThoai='$sdt', email='$email', diaChi='$diaChi' WHERE maKH=$maKH");

    $ngayDat             = $conn->real_escape_string($_POST['ngayDat']);
    $trangThai           = $conn->real_escape_string($_POST['trangThai']);
    $ghiChu              = $conn->real_escape_string($_POST['ghiChu'] ?? '');
    $kenh                = $conn->real_escape_string($_POST['kenhBanHang'] ?? 'Tại shop');
    $pttt                = $conn->real_escape_string($_POST['phuongThucThanhToan'] ?? 'Tiền mặt');
    $tttt                = $conn->real_escape_string($_POST['tinhTrangThanhToan'] ?? 'Chưa thanh toán');
    $conn->query("UPDATE don_hang SET ngayDat='$ngayDat', trangThai='$trangThai', ghiChu='$ghiChu', kenhBanHang='$kenh', phuongThucThanhToan='$pttt', tinhTrangThanhToan='$tttt' WHERE maDH=$maDH");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Sửa nhật ký
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sua_nhat_ky'])) {
    $maNK     = (int)$_POST['maNK'];
    $hinhThuc = $conn->real_escape_string($_POST['hinhThuc']);
    $noiDung  = $conn->real_escape_string($_POST['noiDung']);
    $conn->query("UPDATE nhat_ky_giao_tiep SET hinhThuc='$hinhThuc', noiDung='$noiDung' WHERE maNK=$maNK AND maKH=$maKH");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Sửa bộ tài liệu
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sua_bo_tl'])) {
    $maBo        = (int)$_POST['maBo'];
    $loaiTaiLieu = $conn->real_escape_string($_POST['loaiTaiLieu']);
    $tenTaiLieu  = $conn->real_escape_string($_POST['tenTaiLieu']);
    $conn->query("UPDATE bo_tai_lieu SET loaiTaiLieu='$loaiTaiLieu', tenTaiLieu='$tenTaiLieu' WHERE maBo=$maBo AND maKH=$maKH");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Sửa phiếu sửa chữa
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sua_phieu_sua'])) {
    $maPhieu    = (int)$_POST['maPhieu'];
    $tenThietBi = $conn->real_escape_string($_POST['tenThietBi'] ?? '');
    $moTaLoi    = $conn->real_escape_string($_POST['moTaLoi'] ?? '');
    $ngayNhan   = $conn->real_escape_string($_POST['ngayNhan']);
    $ngayTra    = !empty($_POST['ngayTra']) ? "'" . $conn->real_escape_string($_POST['ngayTra']) . "'" : 'NULL';
    $chiPhi     = (double)($_POST['chiPhi'] ?? 0);
    $trangThai  = $conn->real_escape_string($_POST['trangThai']);
    $conn->query("UPDATE phieu_sua_chua SET tenThietBi='$tenThietBi', moTaLoi='$moTaLoi', ngayNhan='$ngayNhan', ngayTra=$ngayTra, chiPhi=$chiPhi, trangThai='$trangThai' WHERE maPhieu=$maPhieu");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// Sửa bảo hành
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sua_bao_hanh'])) {
    $maBaoHanh   = (int)$_POST['maBaoHanh'];
    $tenSP       = $conn->real_escape_string($_POST['tenSP']);
    $ngayBatDau  = $conn->real_escape_string($_POST['ngayBatDau']);
    $ngayKetThuc = $conn->real_escape_string($_POST['ngayKetThuc']);
    $thoiHan     = $conn->real_escape_string($_POST['thoiHan'] ?? '');
    $dieuKien    = $conn->real_escape_string($_POST['dieuKienBaoHanh'] ?? '');
    $trangThai   = $conn->real_escape_string($_POST['trangThai']);
    $conn->query("UPDATE bao_hanh SET tenSP='$tenSP', ngayBatDau='$ngayBatDau', ngayKetThuc='$ngayKetThuc', thoiHan='$thoiHan', dieuKienBaoHanh='$dieuKien', trangThai='$trangThai' WHERE maBaoHanh=$maBaoHanh");
    header("Location: chi_tiet_khach_hang.php?id=$maKH");
    exit();
}

// =========================================================================
// XỬ LÝ GET: XÓA DỮ LIỆU (DELETE)
// =========================================================================
if (isset($_GET['xoa_nk']))    { $maNK     = (int)$_GET['xoa_nk'];    $conn->query("DELETE FROM nhat_ky_giao_tiep WHERE maNK=$maNK AND maKH=$maKH");       header("Location: chi_tiet_khach_hang.php?id=$maKH"); exit(); }
if (isset($_GET['xoa_dh']))    { $maDH     = (int)$_GET['xoa_dh'];    $conn->query("DELETE FROM don_hang WHERE maDH=$maDH");                                 header("Location: chi_tiet_khach_hang.php?id=$maKH"); exit(); }
if (isset($_GET['xoa_ps']))    { $maPhieu  = (int)$_GET['xoa_ps'];    $conn->query("DELETE FROM phieu_sua_chua WHERE maPhieu=$maPhieu");                     header("Location: chi_tiet_khach_hang.php?id=$maKH"); exit(); }
if (isset($_GET['xoa_bh']))    { $maBH     = (int)$_GET['xoa_bh'];    $conn->query("DELETE FROM bao_hanh WHERE maBaoHanh=$maBH");                            header("Location: chi_tiet_khach_hang.php?id=$maKH"); exit(); }
if (isset($_GET['xoa_bo_tl'])) {
    $maBo  = (int)$_GET['xoa_bo_tl'];
    $files = $conn->query("SELECT duongDan FROM chi_tiet_tai_lieu WHERE maBo=$maBo");
    while ($f = $files->fetch_assoc()) { if (file_exists('../' . $f['duongDan'])) { unlink('../' . $f['duongDan']); } }
    $conn->query("DELETE FROM bo_tai_lieu WHERE maBo=$maBo AND maKH=$maKH");
    header("Location: chi_tiet_khach_hang.php?id=$maKH"); exit();
}

// =========================================================================
// LẤY DỮ LIỆU HIỂN THỊ
// =========================================================================
$khach_hang = $conn->query("SELECT * FROM khach_hang WHERE maKH=$maKH")->fetch_assoc();
if (!$khach_hang) { echo "<div style='padding:40px;font-family:sans-serif;color:red;'>Khách hàng không tồn tại!</div>"; exit(); }

$don_hang        = $conn->query("SELECT * FROM don_hang WHERE maKH=$maKH ORDER BY ngayDat DESC");
$phieu_sua       = $conn->query("SELECT * FROM phieu_sua_chua WHERE maKH=$maKH ORDER BY ngayNhan DESC");
$bao_hanh        = $conn->query("SELECT * FROM bao_hanh WHERE maKH=$maKH ORDER BY ngayBatDau DESC");
$nhat_ky         = $conn->query("SELECT * FROM nhat_ky_giao_tiep WHERE maKH=$maKH ORDER BY thoiGian DESC");
$bo_tai_lieu_res = $conn->query("SELECT * FROM bo_tai_lieu WHERE maKH=$maKH ORDER BY ngayTaiLen DESC");

// Thống kê nhanh
$tong_don    = $don_hang->num_rows;
$tong_sc     = $phieu_sua->num_rows;
$tong_bh     = $bao_hanh->num_rows;
$tong_nk     = $nhat_ky->num_rows;
$tongTienRes = $conn->query("SELECT SUM(tongTien) as total FROM don_hang WHERE maKH=$maKH");
$tongTien    = $tongTienRes->fetch_assoc()['total'] ?? 0;

// Reset result pointers
$don_hang->data_seek(0);
$phieu_sua->data_seek(0);
$bao_hanh->data_seek(0);
$nhat_ky->data_seek(0);
$bo_tai_lieu_res->data_seek(0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Khách Hàng - <?= htmlspecialchars($khach_hang['tenKH']) ?> | QA Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.7.12/sweetalert2.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <style>
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-border: #1e293b;
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #d1fae5;
            --accent: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --body-bg: #f0f4f8;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--body-bg);
            font-family: 'Be Vietnam Pro', sans-serif;
            font-size: 14px;
            color: var(--text-main);
        }
        /* SIDEBAR */
        .sidebar {
            width: 240px;
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            z-index: 100;
            border-right: 1px solid var(--sidebar-border);
        }
        .sidebar-logo {
            padding: 20px 18px;
            border-bottom: 1px solid var(--sidebar-border);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-logo .logo-icon {
            width: 36px; height: 36px;
            background: var(--primary);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 16px; color: white;
        }
        .sidebar-logo .logo-text { color: white; font-weight: 700; font-size: 15px; letter-spacing: 0.5px; }
        .sidebar-logo .logo-sub { color: #64748b; font-size: 11px; }
        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .nav-item-s {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 8px; color: #94a3b8;
            text-decoration: none; font-size: 13.5px; font-weight: 500;
            transition: all .18s;
            margin-bottom: 2px;
        }
        .nav-item-s:hover { background: #1e293b; color: #e2e8f0; }
        .nav-item-s.active { background: var(--primary); color: white; }
        .nav-item-s i { width: 18px; text-align: center; font-size: 14px; }
        .sidebar-footer { padding: 12px; border-top: 1px solid var(--sidebar-border); }

        /* MAIN */
        .main-content { margin-left: 240px; padding: 28px 32px; min-height: 100vh; }
        .page-header { margin-bottom: 24px; }
        .page-title { font-size: 20px; font-weight: 700; color: var(--text-main); margin: 0; }
        .page-subtitle { color: var(--text-muted); font-size: 13px; margin: 3px 0 0; }

        /* CARDS */
        .card-qa {
            background: var(--card-bg);
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 4px rgba(0,0,0,.04);
            overflow: hidden;
        }
        .card-qa .card-body { padding: 22px; }

        /* PROFILE HEADER */
        .profile-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #134e4a 100%);
            padding: 28px 24px;
            position: relative;
            overflow: hidden;
        }
        .profile-header::before {
            content: '';
            position: absolute;
            top: -30px; right: -30px;
            width: 140px; height: 140px;
            background: rgba(16,185,129,.12);
            border-radius: 50%;
        }
        .profile-header::after {
            content: '';
            position: absolute;
            bottom: -20px; right: 60px;
            width: 80px; height: 80px;
            background: rgba(16,185,129,.08);
            border-radius: 50%;
        }
        .profile-avatar {
            width: 68px; height: 68px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; color: white; font-weight: 700;
            border: 3px solid rgba(255,255,255,.2);
            flex-shrink: 0;
        }
        .profile-name { color: white; font-size: 18px; font-weight: 700; margin: 0; }
        .profile-badge {
            display: inline-block;
            padding: 3px 10px; border-radius: 20px;
            font-size: 11.5px; font-weight: 600;
            background: rgba(255,255,255,.15); color: rgba(255,255,255,.9);
            border: 1px solid rgba(255,255,255,.2);
        }

        /* STAT CARDS */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .stat-icon {
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .stat-num { font-size: 20px; font-weight: 700; line-height: 1; }
        .stat-lbl { font-size: 11.5px; color: var(--text-muted); margin-top: 2px; }

        /* INFO LIST */
        .info-row { display: flex; align-items: flex-start; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
        .info-row:last-child { border-bottom: none; }
        .info-row .info-icon { width: 28px; height: 28px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 12px; flex-shrink: 0; margin-top: 1px; }
        .info-row .info-val { font-size: 13.5px; color: var(--text-main); font-weight: 500; }
        .info-row .info-key { font-size: 11px; color: var(--text-muted); }

        /* TABS */
        .qa-tabs { border-bottom: 2px solid var(--border); padding: 0 20px; display: flex; gap: 0; }
        .qa-tab-btn {
            padding: 13px 18px; border: none; background: none;
            font-family: 'Be Vietnam Pro', sans-serif;
            font-size: 13.5px; font-weight: 600; color: var(--text-muted);
            cursor: pointer; border-bottom: 3px solid transparent; margin-bottom: -2px;
            transition: all .15s; display: flex; align-items: center; gap: 6px;
        }
        .qa-tab-btn:hover { color: var(--text-main); }
        .qa-tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        .qa-tab-btn .tab-badge {
            background: var(--primary-light); color: var(--primary-dark);
            border-radius: 10px; font-size: 11px; padding: 1px 7px; font-weight: 700;
        }
        .qa-tab-btn.active .tab-badge { background: var(--primary); color: white; }
        .tab-content-qa { padding: 22px 22px; }
        .tab-pane-qa { display: none; }
        .tab-pane-qa.active { display: block; }

        /* LICH SU SUB-TABS */
        .ls-tab-btn {
            padding: 10px 16px; border: none; background: none;
            font-family: 'Be Vietnam Pro', sans-serif;
            font-size: 13px; font-weight: 600; color: var(--text-muted);
            cursor: pointer; border-bottom: 3px solid transparent;
            margin-bottom: -1px; transition: all .15s;
            display: inline-flex; align-items: center; gap: 5px;
        }
        .ls-tab-btn:hover { color: var(--text-main); background: #f1f5f9; }
        .ls-tab-btn.active { color: #3b82f6; border-bottom-color: #3b82f6; }
        .ls-tab-pane { display: none; }
        .ls-tab-pane.active { display: block; }

        /* TIMELINE */
        .timeline { border-left: 2px solid var(--primary-light); padding-left: 20px; margin-left: 6px; }
        .timeline-item { margin-bottom: 18px; position: relative; }
        .timeline-item::before {
            content: ''; width: 10px; height: 10px;
            background: var(--primary); border-radius: 50%;
            position: absolute; left: -26px; top: 6px;
            border: 2px solid white;
            box-shadow: 0 0 0 2px var(--primary);
        }
        .tl-time { font-size: 11.5px; color: var(--text-muted); }
        .tl-type { font-weight: 700; color: var(--primary-dark); font-size: 13.5px; }
        .tl-content {
            margin-top: 6px; background: #f8fafc; border: 1px solid var(--border);
            border-radius: 8px; padding: 10px 12px; font-size: 13px;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden; text-overflow: ellipsis;
        }

        /* TABLES */
        .qa-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .qa-table thead th { background: #f8fafc; font-weight: 600; color: var(--text-muted); padding: 10px 14px; border-bottom: 1px solid var(--border); font-size: 12.5px; text-transform: uppercase; letter-spacing: .3px; }
        .qa-table tbody td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .qa-table tbody tr:last-child td { border-bottom: none; }
        .qa-table tbody tr:hover td { background: #fafbfc; }

        /* BADGES */
        .badge-qa {
            display: inline-flex; align-items: center;
            padding: 3px 10px; border-radius: 20px;
            font-size: 12px; font-weight: 600;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-info    { background: #dbeafe; color: #1e40af; }
        .badge-muted   { background: #f1f5f9; color: #475569; }
        .badge-primary { background: #ede9fe; color: #5b21b6; }

        /* BUTTONS */
        .btn-qa-primary { background: var(--primary); color: white; border: none; padding: 7px 16px; border-radius: 8px; font-family: 'Be Vietnam Pro', sans-serif; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: background .15s; }
        .btn-qa-primary:hover { background: var(--primary-dark); color: white; }
        .btn-qa-outline { background: white; border: 1px solid var(--border); color: var(--text-main); padding: 6px 14px; border-radius: 8px; font-family: 'Be Vietnam Pro', sans-serif; font-size: 12.5px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all .15s; }
        .btn-qa-outline:hover { border-color: var(--primary); color: var(--primary); }
        .btn-qa-icon { width: 30px; height: 30px; border-radius: 7px; border: 1px solid var(--border); background: white; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 12px; color: var(--text-muted); transition: all .15s; }
        .btn-qa-icon:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
        .btn-qa-icon.danger:hover { border-color: var(--danger); color: var(--danger); background: #fee2e2; }

        /* SECTION HEADER */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .section-title { font-size: 15px; font-weight: 700; color: var(--text-main); }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 40px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 36px; opacity: .3; display: block; margin-bottom: 10px; }
        .empty-state p { margin: 0; font-size: 13.5px; }

        /* MODAL OVERRIDES */
        .modal-content { border-radius: 14px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.15); font-family: 'Be Vietnam Pro', sans-serif; }
        .modal-header { border-bottom: 1px solid #f1f5f9; padding: 18px 22px; }
        .modal-title { font-weight: 700; font-size: 15px; }
        .modal-body { padding: 22px; }
        .modal-footer { border-top: 1px solid #f1f5f9; padding: 14px 22px; }
        .form-label { font-weight: 600; font-size: 13px; margin-bottom: 5px; }
        .form-control, .form-select { border-radius: 8px; border-color: var(--border); font-size: 13.5px; font-family: 'Be Vietnam Pro', sans-serif; }
        .form-control:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(16,185,129,.12); }

        /* INVOICE PRINT */
        .invoice-header { border-bottom: 2px solid var(--border); padding-bottom: 16px; margin-bottom: 20px; }
        .invoice-company { font-weight: 800; color: var(--primary-dark); font-size: 16px; }

        /* QUICK LOG WIDGET */
        .quick-log { background: #f8fafc; border: 1px solid var(--border); border-radius: 12px; padding: 16px; }

        @media print {
            .sidebar, .modal-footer, .btn, .action-btns { display: none !important; }
            .main-content { margin-left: 0 !important; }
            .modal { position: static !important; display: block !important; }
            .modal-dialog { max-width: 100% !important; margin: 0 !important; }
            .modal-content { box-shadow: none !important; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<nav class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">Q</div>
        <div>
            <div class="logo-text">QA TECH</div>
            <div class="logo-sub">Quản trị hệ thống</div>
        </div>
    </div>
    <div class="sidebar-nav">
        <a href="index.php"               class="nav-item-s"><i class="fas fa-th-large"></i> Tổng quan</a>
        <a href="quan_ly_khach_hang.php"  class="nav-item-s active"><i class="fas fa-users"></i> Quản lý khách hàng</a>
        <a href="quan_ly_san_pham.php"    class="nav-item-s"><i class="fas fa-box-open"></i> Sản phẩm</a>
        <a href="quan_ly_don_hang.php"    class="nav-item-s"><i class="fas fa-shopping-bag"></i> Đơn hàng</a>
        <a href="quan_ly_bao_hanh.php"    class="nav-item-s"><i class="fas fa-shield-alt"></i> Bảo hành</a>
        <a href="quan_ly_sua_chua.php"    class="nav-item-s"><i class="fas fa-tools"></i> Sửa chữa</a>
    </div>
    <div class="sidebar-footer">
        <a href="../logout.php" class="nav-item-s" style="color:#ef4444;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
    </div>
</nav>

<!-- MAIN CONTENT -->
<div class="main-content">
    <!-- Page Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="fas fa-user-circle text-success me-2"></i>Hồ Sơ Khách Hàng 360°</h1>
            <p class="page-subtitle">Toàn bộ lịch sử tương tác, giao dịch và dịch vụ của khách hàng</p>
        </div>
        <a href="quan_ly_khach_hang.php" class="btn-qa-outline"><i class="fas fa-arrow-left"></i> Quay lại danh sách</a>
    </div>

    <div class="row g-3">
        <!-- LEFT COLUMN: Profile Card -->
        <div class="col-xl-3 col-lg-4">
            <!-- Profile Card -->
            <div class="card-qa mb-3">
                <div class="profile-header">
                    <div class="d-flex align-items-center gap-3 position-relative">
                        <div class="profile-avatar"><?= mb_substr($khach_hang['tenKH'], 0, 1, 'UTF-8') ?></div>
                        <div>
                            <p class="profile-name"><?= htmlspecialchars($khach_hang['tenKH']) ?></p>
                            <span class="profile-badge mt-1"><?= htmlspecialchars($khach_hang['loaiKhachHang']) ?></span>
                            <div class="mt-1">
                                <span class="badge-qa <?= $khach_hang['trangThai'] ? 'badge-success' : 'badge-danger' ?>" style="font-size:11px;">
                                    <i class="fas fa-circle me-1" style="font-size:7px;"></i>
                                    <?= $khach_hang['trangThai'] ? 'Đang hoạt động' : 'Đã khóa' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-phone"></i></div>
                        <div><div class="info-key">Điện thoại</div><div class="info-val"><?= htmlspecialchars($khach_hang['soDienThoai'] ?: '—') ?></div></div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <div><div class="info-key">Email</div><div class="info-val" style="font-size:13px;"><?= htmlspecialchars($khach_hang['email'] ?: '—') ?></div></div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div><div class="info-key">Địa chỉ</div><div class="info-val" style="font-size:13px;"><?= htmlspecialchars($khach_hang['diaChi'] ?: '—') ?></div></div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="fas fa-calendar-plus"></i></div>
                        <div><div class="info-key">Ngày đăng ký</div><div class="info-val"><?= date('d/m/Y', strtotime($khach_hang['ngayDangKy'])) ?></div></div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#d1fae5;color:#059669;"><i class="fas fa-shopping-bag"></i></div>
                        <div><div class="stat-num"><?= $tong_don ?></div><div class="stat-lbl">Đơn hàng</div></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#fef3c7;color:#d97706;"><i class="fas fa-tools"></i></div>
                        <div><div class="stat-num"><?= $tong_sc ?></div><div class="stat-lbl">Sửa chữa</div></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#dbeafe;color:#2563eb;"><i class="fas fa-shield-alt"></i></div>
                        <div><div class="stat-num"><?= $tong_bh ?></div><div class="stat-lbl">Bảo hành</div></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="stat-card">
                        <div class="stat-icon" style="background:#ede9fe;color:#7c3aed;"><i class="fas fa-comments"></i></div>
                        <div><div class="stat-num"><?= $tong_nk ?></div><div class="stat-lbl">Giao tiếp</div></div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="stat-card" style="background: linear-gradient(135deg,#f0fdf4,#dcfce7);">
                        <div class="stat-icon" style="background:var(--primary);color:white;"><i class="fas fa-coins"></i></div>
                        <div>
                            <div class="stat-num" style="font-size:15px;color:var(--primary-dark);"><?= number_format($tongTien, 0, ',', '.') ?> đ</div>
                            <div class="stat-lbl">Tổng chi tiêu</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Log -->
            <div class="card-qa">
                <div class="card-body">
                    <h6 class="section-title mb-3"><i class="fas fa-bolt text-warning me-2"></i>Ghi Nhận Giao Tiếp Nhanh</h6>
                    <form method="POST">
                        <div class="mb-2">
                            <select name="hinhThuc" class="form-select" required>
                                <option value="Gọi điện tư vấn">📞 Gọi điện tư vấn</option>
                                <option value="Khách đến cửa hàng">🏪 Khách đến cửa hàng</option>
                                <option value="Ký hợp đồng">📋 Ký hợp đồng</option>
                                <option value="Phàn nàn / Khiếu nại">⚠️ Phàn nàn / Khiếu nại</option>
                                <option value="Hỗ trợ kỹ thuật">🔧 Hỗ trợ kỹ thuật</option>
                                <option value="Chăm sóc sau bán">💚 Chăm sóc sau bán</option>
                                <option value="Tư vấn trực tuyến">💬 Tư vấn trực tuyến (Zalo/FB)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <textarea name="noiDung" class="form-control" rows="3" placeholder="Nội dung trao đổi ngắn gọn..." required></textarea>
                        </div>
                        <button type="submit" name="them_nhat_ky" class="btn-qa-primary w-100 justify-content-center">
                            <i class="fas fa-save"></i> Lưu Nhật Ký
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Tabs -->
        <div class="col-xl-9 col-lg-8">
            <div class="card-qa">
                <!-- Tab Buttons -->
                <div class="qa-tabs">
                    <button class="qa-tab-btn active" onclick="switchTab('nhat-ky', this)">
                        <i class="fas fa-history"></i> Hành trình
                        <span class="tab-badge"><?= $tong_nk ?></span>
                    </button>
                    <button class="qa-tab-btn" onclick="switchTab('mua-hang', this)">
                        <i class="fas fa-shopping-cart"></i> Đơn hàng
                        <span class="tab-badge"><?= $tong_don ?></span>
                    </button>
                    <button class="qa-tab-btn" onclick="switchTab('sua-chua', this)">
                        <i class="fas fa-tools"></i> Kỹ thuật
                        <span class="tab-badge"><?= $tong_sc + $tong_bh ?></span>
                    </button>
                    <button class="qa-tab-btn" onclick="switchTab('tai-lieu', this)">
                        <i class="fas fa-folder-open"></i> Hồ sơ / Chứng từ
                    </button>
                </div>

                <div class="tab-content-qa">

                    <!-- TAB: HÀNH TRÌNH / NHẬT KÝ -->
                    <div class="tab-pane-qa active" id="tab-nhat-ky">
                        <div class="timeline">
                        <?php
                        $modals_nhat_ky = "";
                        if ($nhat_ky->num_rows > 0):
                            while ($nk = $nhat_ky->fetch_assoc()):
                        ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="tl-time"><?= date('H:i – d/m/Y', strtotime($nk['thoiGian'])) ?> &nbsp;·&nbsp; <strong><?= htmlspecialchars($nk['nguoiPhuTrach']) ?></strong></div>
                                        <div class="tl-type mt-1"><?= htmlspecialchars($nk['hinhThuc']) ?></div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#detailNK_<?= $nk['maNK'] ?>" title="Xem chi tiết"><i class="fas fa-eye"></i></button>
                                        <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#editNK_<?= $nk['maNK'] ?>" title="Chỉnh sửa"><i class="fas fa-edit"></i></button>
                                        <button class="btn-qa-icon danger" onclick="confirmDelete('chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_nk=<?= $nk['maNK'] ?>', 'Xóa ghi chú?', 'Hành động này không thể hoàn tác!')" title="Xóa"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <div class="tl-content"><?= htmlspecialchars($nk['noiDung']) ?></div>
                            </div>
                        <?php
                            ob_start();
                        ?>
                        <!-- Modal Xem chi tiết NK -->
                        <div class="modal fade" id="detailNK_<?= $nk['maNK'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="fas fa-eye text-info me-2"></i>Chi Tiết Ghi Nhận</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="d-flex gap-3 mb-3 p-3 bg-light rounded">
                                            <div><small class="text-muted d-block">Thời gian</small><strong><?= date('d/m/Y H:i', strtotime($nk['thoiGian'])) ?></strong></div>
                                            <div><small class="text-muted d-block">Nhân sự</small><strong><?= htmlspecialchars($nk['nguoiPhuTrach']) ?></strong></div>
                                            <div><small class="text-muted d-block">Hình thức</small><strong class="text-success"><?= htmlspecialchars($nk['hinhThuc']) ?></strong></div>
                                        </div>
                                        <div class="p-3 bg-light rounded border" style="white-space:pre-wrap;font-size:14px;"><?= htmlspecialchars($nk['noiDung']) ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Modal Sửa NK -->
                        <div class="modal fade" id="editNK_<?= $nk['maNK'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit text-warning me-2"></i>Sửa Ghi Nhận</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="maNK" value="<?= $nk['maNK'] ?>">
                                            <div class="mb-3"><label class="form-label">Hình thức</label>
                                                <select name="hinhThuc" class="form-select"><?php foreach (['Gọi điện tư vấn','Khách đến cửa hàng','Ký hợp đồng','Phàn nàn / Khiếu nại','Hỗ trợ kỹ thuật','Chăm sóc sau bán','Tư vấn trực tuyến (Zalo/FB)'] as $ht) { echo "<option value='$ht'" . ($nk['hinhThuc']==$ht?' selected':'') . ">$ht</option>"; } ?></select>
                                            </div>
                                            <div class="mb-3"><label class="form-label">Nội dung</label><textarea name="noiDung" class="form-control" rows="4" required><?= htmlspecialchars($nk['noiDung']) ?></textarea></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" name="sua_nhat_ky" class="btn-qa-primary">Lưu Cập Nhật</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php
                            $modals_nhat_ky .= ob_get_clean();
                            endwhile;
                        else:
                        ?>
                            <div class="empty-state"><i class="fas fa-history"></i><p>Chưa có nhật ký tương tác nào.<br>Hãy ghi nhận lần đầu tiên tiếp xúc!</p></div>
                        <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAB: ĐƠN HÀNG -->
                    <div class="tab-pane-qa" id="tab-mua-hang">
                        <div class="section-header">
                            <span class="section-title"><i class="fas fa-shopping-bag text-success me-2"></i>Lịch Sử Đơn Hàng & Hóa Đơn</span>
                            <button class="btn-qa-primary" data-bs-toggle="modal" data-bs-target="#addDHModal"><i class="fas fa-plus"></i> Tạo Đơn Mới</button>
                        </div>
                        <div class="table-responsive">
                            <table class="qa-table">
                                <thead>
                                    <tr>
                                        <th>Mã đơn</th><th>Ngày đặt</th><th>Kênh</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th class="text-center">Tác vụ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $modals_don_hang = "";
                                if ($don_hang->num_rows > 0):
                                    while ($dh = $don_hang->fetch_assoc()):
                                        $maDH_cur  = $dh['maDH'];
                                        $ctdh_res  = $conn->query("SELECT * FROM chi_tiet_don_hang WHERE maDH=$maDH_cur");
                                        $list_items = [];
                                        $stt_item   = 0;
                                        while ($item = $ctdh_res->fetch_assoc()) { $list_items[] = $item; }
                                        // Badge màu trạng thái
                                        $ts_class = 'badge-muted';
                                        if ($dh['trangThai'] == 'Đang giao')      $ts_class = 'badge-info';
                                        if ($dh['trangThai'] == 'Đã hoàn thành') $ts_class = 'badge-success';
                                        if ($dh['trangThai'] == 'Đã hủy')        $ts_class = 'badge-danger';
                                        $tt_class = $dh['tinhTrangThanhToan'] == 'Đã thanh toán' ? 'badge-success' : 'badge-warning';
                                ?>
                                <tr>
                                    <td>
                                        <strong class="text-success">#QA-<?= $maDH_cur ?></strong><br>
                                        <small class="text-muted"><?= count($list_items) ?> mặt hàng</small>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($dh['ngayDat'])) ?></td>
                                    <td><span class="badge-qa badge-muted"><?= htmlspecialchars($dh['kenhBanHang'] ?? 'N/A') ?></span></td>
                                    <td class="fw-bold text-success"><?= number_format($dh['tongTien'], 0, ',', '.') ?> đ</td>
                                    <td><span class="badge-qa <?= $tt_class ?>"><?= htmlspecialchars($dh['tinhTrangThanhToan'] ?? 'N/A') ?></span></td>
                                    <td><span class="badge-qa <?= $ts_class ?>"><?= htmlspecialchars($dh['trangThai']) ?></span></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#detailDH_<?= $maDH_cur ?>" title="Xem hóa đơn"><i class="fas fa-file-invoice"></i></button>
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#editDH_<?= $maDH_cur ?>" title="Sửa"><i class="fas fa-edit"></i></button>
                                            <button class="btn-qa-icon danger" onclick="confirmDelete('chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_dh=<?= $maDH_cur ?>', 'Xóa đơn hàng?', 'Toàn bộ chi tiết mặt hàng sẽ bị xóa!')" title="Xóa"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php ob_start(); ?>
                                <!-- Modal Xem Hóa Đơn -->
                                <div class="modal fade" id="detailDH_<?= $maDH_cur ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><i class="fas fa-file-invoice-dollar text-success me-2"></i>HÓA ĐƠN BÁN HÀNG #QA-<?= $maDH_cur ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body" id="printArea_<?= $maDH_cur ?>">
                                                <div class="invoice-header row">
                                                    <div class="col-sm-7">
                                                        <div class="invoice-company">CÔNG TY TNHH TM & PT CN QUANG ANH</div>
                                                        <small class="text-muted d-block">CS1: 57 Nguyễn Bình, Hải Phòng &nbsp;|&nbsp; CS2: 81 Quán Nam, Hải Phòng</small>
                                                        <small class="text-muted d-block">CS Kỹ thuật: 59 Nguyễn Bình &nbsp;|&nbsp; ☎ 0982.459.566</small>
                                                    </div>
                                                    <div class="col-sm-5 text-sm-end">
                                                        <div style="font-size:13px;"><strong>Khách hàng:</strong> <?= htmlspecialchars($khach_hang['tenKH']) ?></div>
                                                        <div style="font-size:12px; color:#64748b;">
                                                            SĐT: <?= htmlspecialchars($khach_hang['soDienThoai']) ?><br>
                                                            Địa chỉ: <?= htmlspecialchars($khach_hang['diaChi'] ?: 'N/A') ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <table class="qa-table" style="margin-bottom:16px;">
                                                    <thead><tr><th class="text-center" style="width:40px;">STT</th><th style="width:90px;">Mã SP</th><th>Tên Sản Phẩm / Dịch vụ</th><th class="text-center">SL</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
                                                    <tbody>
                                                    <?php $stt = 1; foreach ($list_items as $idx => $item): ?>
                                                    <tr>
                                                        <td class="text-center"><?= $idx + 1 ?></td>
                                                        <td><small class="text-muted"><?= htmlspecialchars($item['maSanPham'] ?? '') ?></small></td>
                                                        <td class="fw-semibold"><?= htmlspecialchars($item['tenSanPham']) ?></td>
                                                        <td class="text-center"><?= $item['soLuong'] ?></td>
                                                        <td class="text-end"><?= number_format($item['donGia'], 0, ',', '.') ?></td>
                                                        <td class="text-end fw-bold text-success"><?= number_format($item['thanhTien'], 0, ',', '.') ?> đ</td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="table-light">
                                                            <td colspan="5" class="text-end fw-bold">TỔNG CỘNG:</td>
                                                            <td class="text-end fw-bold fs-5 text-danger"><?= number_format($dh['tongTien'], 0, ',', '.') ?> đ</td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                                <div class="row g-2 mb-3">
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded border" style="font-size:13px;">
                                                            <div><strong>Ngày đặt:</strong> <?= date('d/m/Y', strtotime($dh['ngayDat'])) ?></div>
                                                            <div><strong>Kênh bán:</strong> <?= htmlspecialchars($dh['kenhBanHang'] ?? 'N/A') ?></div>
                                                            <div><strong>Phương thức TT:</strong> <?= htmlspecialchars($dh['phuongThucThanhToan'] ?? 'N/A') ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded border" style="font-size:13px;">
                                                            <div><strong>Tình trạng TT:</strong> <span class="badge-qa <?= $tt_class ?>"><?= htmlspecialchars($dh['tinhTrangThanhToan'] ?? 'N/A') ?></span></div>
                                                            <div><strong>Trạng thái ĐH:</strong> <span class="badge-qa <?= $ts_class ?>"><?= htmlspecialchars($dh['trangThai']) ?></span></div>
                                                            <?php if (!empty($dh['diaChiGiaoHang'])): ?><div><strong>Địa chỉ giao:</strong> <?= htmlspecialchars($dh['diaChiGiaoHang']) ?></div><?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php if (!empty($dh['ghiChu'])): ?>
                                                <div class="p-3 bg-light rounded border mb-3"><small class="text-muted fw-bold text-uppercase">Ghi chú:</small><br><?= nl2br(htmlspecialchars($dh['ghiChu'])) ?></div>
                                                <?php endif; ?>
                                                <div class="row mt-4 text-center">
                                                    <div class="col-6"><p>Khách hàng ký tên</p><br><br><small class="text-muted">(Ký, ghi rõ họ tên)</small></div>
                                                    <div class="col-6"><p>Đại diện Quang Anh Tech</p><br><br><small class="text-muted">(Ký, đóng dấu)</small></div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
                                                <button type="button" class="btn-qa-primary" onclick="printInvoice('printArea_<?= $maDH_cur ?>')"><i class="fas fa-print"></i> In hóa đơn</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Modal Sửa Đơn Hàng -->
                                <div class="modal fade" id="editDH_<?= $maDH_cur ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <form method="POST" class="modal-content">
                                            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit text-warning me-2"></i>Sửa Đơn Hàng #QA-<?= $maDH_cur ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <input type="hidden" name="maDH" value="<?= $maDH_cur ?>">
                                                <input type="hidden" name="maKH" value="<?= $maKH ?>">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <h6 class="text-success fw-bold mb-3">Thông tin khách hàng</h6>
                                                        <div class="mb-2"><label class="form-label">Tên KH</label><input type="text" name="tenKH" class="form-control" value="<?= htmlspecialchars($khach_hang['tenKH']) ?>"></div>
                                                        <div class="mb-2"><label class="form-label">SĐT</label><input type="text" name="soDienThoai" class="form-control" value="<?= htmlspecialchars($khach_hang['soDienThoai']) ?>"></div>
                                                        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($khach_hang['email']) ?>"></div>
                                                        <div class="mb-2"><label class="form-label">Địa chỉ</label><input type="text" name="diaChi" class="form-control" value="<?= htmlspecialchars($khach_hang['diaChi']) ?>"></div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6 class="text-success fw-bold mb-3">Thông tin đơn hàng</h6>
                                                        <div class="mb-2"><label class="form-label">Ngày đặt</label><input type="date" name="ngayDat" class="form-control" value="<?= $dh['ngayDat'] ?>"></div>
                                                        <div class="mb-2"><label class="form-label">Kênh bán</label>
                                                            <select name="kenhBanHang" class="form-select">
                                                                <?php foreach (['Tại shop', 'Online', 'Điện thoại'] as $k): ?><option value="<?= $k ?>" <?= ($dh['kenhBanHang']==$k)?'selected':'' ?>><?= $k ?></option><?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-2"><label class="form-label">Phương thức TT</label>
                                                            <select name="phuongThucThanhToan" class="form-select">
                                                                <?php foreach (['Tiền mặt','Chuyển khoản','Trả góp'] as $pt): ?><option value="<?= $pt ?>" <?= ($dh['phuongThucThanhToan']==$pt)?'selected':'' ?>><?= $pt ?></option><?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-2"><label class="form-label">Tình trạng TT</label>
                                                            <select name="tinhTrangThanhToan" class="form-select">
                                                                <?php foreach (['Chưa thanh toán','Đã thanh toán'] as $tt): ?><option value="<?= $tt ?>" <?= ($dh['tinhTrangThanhToan']==$tt)?'selected':'' ?>><?= $tt ?></option><?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-2"><label class="form-label">Trạng thái ĐH</label>
                                                            <select name="trangThai" class="form-select">
                                                                <?php foreach (['Chờ duyệt','Đang giao','Đã hoàn thành','Đã hủy'] as $ts): ?><option value="<?= $ts ?>" <?= ($dh['trangThai']==$ts)?'selected':'' ?>><?= $ts ?></option><?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-12"><label class="form-label">Ghi chú</label><textarea name="ghiChu" class="form-control" rows="2"><?= htmlspecialchars($dh['ghiChu'] ?? '') ?></textarea></div>
                                                </div>
                                            </div>
                                            <div class="modal-footer"><button type="submit" name="sua_don_hang" class="btn-qa-primary">Lưu Thay Đổi</button></div>
                                        </form>
                                    </div>
                                </div>
                                <?php
                                    $modals_don_hang .= ob_get_clean();
                                    endwhile;
                                else:
                                ?>
                                <tr><td colspan="7"><div class="empty-state"><i class="fas fa-shopping-cart"></i><p>Khách hàng chưa có đơn hàng nào.</p></div></td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB: KỸ THUẬT (PHIẾU SỬA + BẢO HÀNH) -->
                    <div class="tab-pane-qa" id="tab-sua-chua">
                        <!-- Phiếu Sửa Chữa -->
                        <div class="section-header">
                            <span class="section-title"><i class="fas fa-tools text-warning me-2"></i>Phiếu Sửa Chữa & Bảo trì</span>
                            <button class="btn-qa-primary" data-bs-toggle="modal" data-bs-target="#addPSModal"><i class="fas fa-plus"></i> Tạo Phiếu Mới</button>
                        </div>
                        <div class="table-responsive mb-4">
                            <table class="qa-table">
                                <thead><tr><th>Mã phiếu</th><th>Thiết bị</th><th>Mô tả lỗi</th><th>Ngày nhận</th><th>Ngày trả</th><th>Chi phí</th><th>Trạng thái</th><th class="text-center">Tác vụ</th></tr></thead>
                                <tbody>
                                <?php
                                $modals_phieu_sua = "";
                                if ($phieu_sua->num_rows > 0):
                                    while ($ps = $phieu_sua->fetch_assoc()):
                                        $ps_class = 'badge-warning';
                                        if ($ps['trangThai'] == 'Đã bàn giao') $ps_class = 'badge-success';
                                        if ($ps['trangThai'] == 'Đang xử lý') $ps_class = 'badge-info';
                                        if ($ps['trangThai'] == 'Chờ linh kiện') $ps_class = 'badge-danger';
                                ?>
                                <tr>
                                    <td><strong>#SC-<?= $ps['maPhieu'] ?></strong></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($ps['tenThietBi'] ?? '—') ?></td>
                                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($ps['moTaLoi'] ?? '') ?>"><?= htmlspecialchars($ps['moTaLoi'] ?: '—') ?></td>
                                    <td><?= date('d/m/Y', strtotime($ps['ngayNhan'])) ?></td>
                                    <td><?= !empty($ps['ngayTra']) ? date('d/m/Y', strtotime($ps['ngayTra'])) : '<span class="text-muted">—</span>' ?></td>
                                    <td class="fw-bold"><?= $ps['chiPhi'] > 0 ? number_format($ps['chiPhi'], 0, ',', '.') . ' đ' : '<span class="text-muted">—</span>' ?></td>
                                    <td><span class="badge-qa <?= $ps_class ?>"><?= htmlspecialchars($ps['trangThai']) ?></span></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#detailPS_<?= $ps['maPhieu'] ?>" title="Xem chi tiết"><i class="fas fa-eye"></i></button>
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#editPS_<?= $ps['maPhieu'] ?>" title="Sửa"><i class="fas fa-edit"></i></button>
                                            <button class="btn-qa-icon danger" onclick="confirmDelete('chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_ps=<?= $ps['maPhieu'] ?>', 'Xóa phiếu sửa?', 'Chắc chắn xóa phiếu này?')" title="Xóa"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php ob_start(); ?>
                                <!-- Modal Xem chi tiết Phiếu Sửa -->
                                <div class="modal fade" id="detailPS_<?= $ps['maPhieu'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning text-dark">
                                                <h5 class="modal-title"><i class="fas fa-clipboard-list me-2"></i>CHI TIẾT PHIẾU SỬA CHỮA #SC-<?= $ps['maPhieu'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row g-3 mb-3">
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">THIẾT BỊ</div>
                                                            <div class="fw-bold"><?= htmlspecialchars($ps['tenThietBi'] ?? '—') ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">TRẠNG THÁI</div>
                                                            <span class="badge-qa <?= $ps_class ?>"><?= htmlspecialchars($ps['trangThai']) ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">NGÀY NHẬN</div>
                                                            <div><?= date('d/m/Y', strtotime($ps['ngayNhan'])) ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">NGÀY TRẢ (DỰ KIẾN)</div>
                                                            <div><?= !empty($ps['ngayTra']) ? date('d/m/Y', strtotime($ps['ngayTra'])) : '<span class="text-muted">Chưa xác định</span>' ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">MÔ TẢ LỖI / YÊU CẦU</div>
                                                            <div><?= nl2br(htmlspecialchars($ps['moTaLoi'] ?? 'Không có mô tả')) ?></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- BÁO GIÁ CHI TIẾT (thêm mới) -->
                                                <div class="mb-3">
                                                    <div class="fw-bold mb-2"><i class="fas fa-file-invoice-dollar text-success me-1"></i>BÁO GIÁ CHI TIẾT</div>
                                                    <div class="table-responsive">
                                                        <table class="qa-table" style="font-size:13px;">
                                                            <thead>
                                                                <tr><th>Loại</th><th>Tên linh kiện / Dịch vụ</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th><th>Bảo hành</th></tr>
                                                            </thead>
                                                            <tbody>
                                                            <?php
                                                            $bg_res = $conn->query("SELECT * FROM chi_tiet_bao_gia WHERE maPhieu = " . $ps['maPhieu']);
                                                            if ($bg_res && $bg_res->num_rows > 0):
                                                                while ($bg = $bg_res->fetch_assoc()):
                                                            ?>
                                                            <tr>
                                                                <td><?= htmlspecialchars($bg['loaiHang']) ?></td>
                                                                <td><?= htmlspecialchars($bg['tenHang']) ?></td>
                                                                <td class="text-center"><?= $bg['soLuong'] ?></td>
                                                                <td class="text-end"><?= number_format($bg['donGia'], 0, ',', '.') ?> đ</td>
                                                                <td class="text-end text-success fw-bold"><?= number_format($bg['thanhTien'], 0, ',', '.') ?> đ</td>
                                                                <td><?= htmlspecialchars($bg['baoHanh'] ?? '—') ?></td>
                                                            </tr>
                                                            <?php endwhile; else: ?>
                                                            <tr><td colspan="6" class="text-muted text-center">Chưa có báo giá chi tiết</td></tr>
                                                            <?php endif; ?>
                                                            </tbody>
                                                            <tfoot class="table-light">
                                                                <tr>
                                                                    <td colspan="4" class="text-end fw-bold">TỔNG CỘNG:</td>
                                                                    <td class="text-end fw-bold text-danger fs-5"><?= number_format($ps['chiPhi'], 0, ',', '.') ?> đ</td>
                                                                    <td></td>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                </div>
                                                
                                                <!-- LỊCH SỬ CẬP NHẬT TRẠNG THÁI (LOG) -->
                                                <div class="mt-3">
                                                    <div class="fw-bold mb-2"><i class="fas fa-history text-info me-1"></i>LỊCH SỬ CẬP NHẬT TRẠNG THÁI</div>
                                                    <div class="timeline" style="border-left: 2px solid #3b82f6; padding-left: 20px; margin-left: 10px;">
                                                        <?php
                                                        $log_res = $conn->query("SELECT * FROM lich_su_sua_chua WHERE maPhieu = " . $ps['maPhieu'] . " ORDER BY thoiGian DESC");
                                                        if ($log_res && $log_res->num_rows > 0):
                                                            while ($log = $log_res->fetch_assoc()):
                                                        ?>
                                                        <div class="mb-3" style="position: relative;">
                                                            <div style="position: absolute; left: -27px; top: 6px; width: 10px; height: 10px; background: #3b82f6; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 0 2px #3b82f6;"></div>
                                                            <div class="d-flex justify-content-between align-items-start flex-wrap">
                                                                <div>
                                                                    <span class="badge-qa badge-info" style="font-size:11px; background:#dbeafe; color:#1e40af;">
                                                                        <i class="far fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($log['thoiGian'])) ?>
                                                                    </span>
                                                                    <span class="ms-2">
                                                                        <strong><?= htmlspecialchars($log['nguoiThucHien']) ?></strong>
                                                                        <small class="text-muted">(<?= htmlspecialchars($log['vaiTro'] ?? 'Nhân viên') ?>)</small>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            <div class="mt-1">
                                                                <?php if (!empty($log['trangThaiCu'])): ?>
                                                                    <span class="badge-qa badge-muted" style="background:#f1f5f9; color:#475569;"><?= htmlspecialchars($log['trangThaiCu']) ?></span>
                                                                    <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                                                <?php endif; ?>
                                                                <span class="badge-qa" style="background:#10b981; color:white;"><?= htmlspecialchars($log['trangThaiMoi']) ?></span>
                                                                <?php if (!empty($log['ghiChu'])): ?>
                                                                    <span class="text-muted ms-2">— <?= htmlspecialchars($log['ghiChu']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <?php 
                                                            endwhile;
                                                        else:
                                                        ?>
                                                        <p class="text-muted text-center py-2">Chưa có lịch sử cập nhật</p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
                                                <button type="button" class="btn-qa-primary" onclick="printTicket('printPSArea_<?= $ps['maPhieu'] ?>')"><i class="fas fa-print"></i> In phiếu</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Modal Sửa Phiếu Sửa -->
                                <div class="modal fade" id="editPS_<?= $ps['maPhieu'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit text-warning me-2"></i>Cập Nhật Phiếu Sửa #SC-<?= $ps['maPhieu'] ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="maPhieu" value="<?= $ps['maPhieu'] ?>">
                                                    <div class="row g-3">
                                                        <div class="col-md-6"><label class="form-label">Tên thiết bị / Model</label><input type="text" name="tenThietBi" class="form-control" value="<?= htmlspecialchars($ps['tenThietBi'] ?? '') ?>" placeholder="VD: Laptop Dell XPS 13" required></div>
                                                        <div class="col-md-6"><label class="form-label">Trạng thái xử lý</label>
                                                            <select name="trangThai" class="form-select">
                                                                <?php foreach (['Tiếp nhận','Đang kiểm tra','Đang xử lý','Chờ linh kiện','Đã sửa xong','Đã bàn giao'] as $ts): ?><option value="<?= $ts ?>" <?= ($ps['trangThai']==$ts)?'selected':'' ?>><?= $ts ?></option><?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6"><label class="form-label">Ngày nhận</label><input type="date" name="ngayNhan" class="form-control" value="<?= $ps['ngayNhan'] ?>" required></div>
                                                        <div class="col-md-6"><label class="form-label">Ngày trả (dự kiến)</label><input type="date" name="ngayTra" class="form-control" value="<?= $ps['ngayTra'] ?? '' ?>"></div>
                                                        <div class="col-md-12"><label class="form-label">Chi phí sửa chữa (đ)</label><input type="number" name="chiPhi" class="form-control" value="<?= $ps['chiPhi'] ?? 0 ?>" min="0" step="1000"></div>
                                                        <div class="col-12"><label class="form-label">Mô tả lỗi / Ghi chú kỹ thuật</label><textarea name="moTaLoi" class="form-control" rows="3"><?= htmlspecialchars($ps['moTaLoi'] ?? '') ?></textarea></div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" name="sua_phieu_sua" class="btn-qa-primary">Lưu Cập Nhật</button></div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <!-- Modal in phiếu sửa chữa (ẩn) -->
                                <div class="modal fade" id="printPS_<?= $ps['maPhieu'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-body" id="printPSArea_<?= $ps['maPhieu'] ?>">
                                                <div class="text-center mb-4">
                                                    <h3 class="mb-0">CÔNG TY TNHH TM & PT CN QUANG ANH</h3>
                                                    <p class="text-muted">CS1: 57 Nguyễn Bình, Hải Phòng | CS2: 81 Quán Nam, Hải Phòng<br>CS Kỹ thuật: 59 Nguyễn Bình | ☎ 0982.459.566</p>
                                                    <hr>
                                                    <h4>PHIẾU SỬA CHỮA #SC-<?= $ps['maPhieu'] ?></h4>
                                                </div>
                                                <div class="row mb-4">
                                                    <div class="col-sm-6">
                                                        <strong>Khách hàng:</strong> <?= htmlspecialchars($khach_hang['tenKH']) ?><br>
                                                        <strong>SĐT:</strong> <?= htmlspecialchars($khach_hang['soDienThoai']) ?>
                                                    </div>
                                                    <div class="col-sm-6 text-sm-end">
                                                        <strong>Ngày nhận:</strong> <?= date('d/m/Y', strtotime($ps['ngayNhan'])) ?><br>
                                                        <strong>Ngày trả (dự kiến):</strong> <?= !empty($ps['ngayTra']) ? date('d/m/Y', strtotime($ps['ngayTra'])) : '—' ?>
                                                    </div>
                                                </div>
                                                <table class="qa-table" style="width:100%; border:1px solid #ddd;">
                                                    <tr><th style="width:30%;">Thiết bị:</th><td><?= htmlspecialchars($ps['tenThietBi'] ?? '—') ?></td></tr>
                                                    <tr><th>Mô tả lỗi:</th><td><?= nl2br(htmlspecialchars($ps['moTaLoi'] ?? '—')) ?></td></tr>
                                                    <tr><th>Trạng thái:</th><td><?= htmlspecialchars($ps['trangThai']) ?></td></tr>
                                                    <tr><th>Chi phí:</th><td class="fw-bold text-danger"><?= $ps['chiPhi'] > 0 ? number_format($ps['chiPhi'], 0, ',', '.') . ' đ' : '—' ?></td></tr>
                                                </table>
                                                <div class="row mt-5 text-center">
                                                    <div class="col-6"><p>Khách hàng ký tên</p><br><br><small class="text-muted">(Ký, ghi rõ họ tên)</small></div>
                                                    <div class="col-6"><p>Kỹ thuật viên</p><br><br><small class="text-muted">(Ký, ghi rõ họ tên)</small></div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
                                                <button type="button" class="btn-qa-primary" onclick="printTicket('printPSArea_<?= $ps['maPhieu'] ?>')"><i class="fas fa-print"></i> In phiếu</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                    $modals_phieu_sua .= ob_get_clean();
                                    endwhile;
                                else:
                                ?>
                                <tr><td colspan="8"><div class="empty-state"><i class="fas fa-tools"></i><p>Chưa có phiếu sửa chữa nào.</p></div></td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Bảo Hành -->
                        <div class="section-header">
                            <span class="section-title"><i class="fas fa-shield-alt text-info me-2"></i>Thẻ / Phiếu Bảo Hành</span>
                            <button class="btn-qa-primary" data-bs-toggle="modal" data-bs-target="#addBHModal"><i class="fas fa-plus"></i> Cấp Thẻ Bảo Hành</button>
                        </div>
                        <div class="table-responsive">
                            <table class="qa-table">
                                <thead>
                                    <tr><th>Sản phẩm</th><th>Thời hạn</th><th>Bắt đầu</th><th>Kết thúc</th><th>Điều kiện</th><th>Tình trạng</th><th class="text-center">Tác vụ</th></tr>
                                </thead>
                                <tbody>
                                <?php
                                $modals_bao_hanh = "";
                                if ($bao_hanh->num_rows > 0):
                                    while ($bh = $bao_hanh->fetch_assoc()):
                                        $bh_class = (strtotime($bh['ngayKetThuc']) >= time()) ? 'badge-success' : 'badge-danger';
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($bh['tenSP']) ?></td>
                                    <td><?= htmlspecialchars($bh['thoiHan'] ?? '—') ?></td>
                                    <td><?= date('d/m/Y', strtotime($bh['ngayBatDau'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($bh['ngayKetThuc'])) ?></td>
                                    <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($bh['dieuKienBaoHanh'] ?? '') ?>"><?= htmlspecialchars($bh['dieuKienBaoHanh'] ?: '—') ?></td>
                                    <td><span class="badge-qa <?= $bh_class ?>"><?= htmlspecialchars($bh['trangThai']) ?></span></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#detailBH_<?= $bh['maBaoHanh'] ?>" title="Xem chi tiết"><i class="fas fa-eye"></i></button>
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#editBH_<?= $bh['maBaoHanh'] ?>" title="Sửa"><i class="fas fa-edit"></i></button>
                                            <button class="btn-qa-icon success" data-bs-toggle="modal" data-bs-target="#printBH_<?= $bh['maBaoHanh'] ?>" title="In phiếu bảo hành"><i class="fas fa-print"></i></button>
                                            <button class="btn-qa-icon danger" onclick="confirmDelete('chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_bh=<?= $bh['maBaoHanh'] ?>', 'Xóa thẻ bảo hành?', 'Chắc chắn xóa thẻ này?')" title="Xóa"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php ob_start(); ?>
                                <!-- Modal Xem chi tiết Bảo hành -->
                                <div class="modal fade" id="detailBH_<?= $bh['maBaoHanh'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-info text-white">
                                                <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>PHIẾU BẢO HÀNH SẢN PHẨM</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row g-3 mb-4">
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">KHÁCH HÀNG</div>
                                                            <div class="fw-bold"><?= htmlspecialchars($khach_hang['tenKH']) ?></div>
                                                            <div>📞 <?= htmlspecialchars($khach_hang['soDienThoai'] ?? '—') ?></div>
                                                            <div>✉️ <?= htmlspecialchars($khach_hang['email'] ?? '—') ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-3 bg-light rounded">
                                                            <div class="text-muted small">THÔNG TIN BẢO HÀNH</div>
                                                            <div class="fw-bold">🖥️ <?= htmlspecialchars($bh['tenSP']) ?></div>
                                                            <div>📅 Bắt đầu: <?= date('d/m/Y', strtotime($bh['ngayBatDau'])) ?></div>
                                                            <div>⏰ Kết thúc: <?= date('d/m/Y', strtotime($bh['ngayKetThuc'])) ?></div>
                                                            <div>🏷️ Thời hạn: <?= htmlspecialchars($bh['thoiHan'] ?? '—') ?></div>
                                                            <div>📌 Tình trạng: <span class="badge-qa <?= $bh_class ?>"><?= htmlspecialchars($bh['trangThai']) ?></span></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="card border-warning">
                                                    <div class="card-header bg-warning text-dark fw-bold">
                                                        <i class="fas fa-file-contract me-2"></i>CHÍNH SÁCH BẢO HÀNH - MÁY TÍNH QUANG ANH
                                                    </div>
                                                    <div class="card-body" style="font-size: 13px; line-height: 1.6; max-height: 500px; overflow-y: auto;">
                                                        <p class="fw-bold text-danger">📌 Laptop NEW: Bảo hành 12 tháng theo quy định của hãng (đổi mới trong vòng 30 ngày kể từ ngày mua hàng nếu phát sinh lỗi phần cứng).</p>
                                                        <p class="fw-bold text-success">📌 Laptop CŨ: Bảo hành 3-6 tháng <strong class="text-danger">1 ĐỔI</strong> (tùy mã máy – trong vòng 15 ngày kể từ ngày mua hàng được đổi sang bất kỳ mã máy nào khác tại Quang Anh không cần lý do).</p>
                                                        <p>✅ Cài win, hỗ trợ cài đặt các phần mềm (không bản quyền) <strong>miễn phí trọn đời máy</strong>.</p>
                                                        <p>✅ Vệ sinh chuyên sâu máy (tra keo tản nhiệt, tra dầu quạt…) <strong>miễn phí trong 24 tháng</strong> kể từ ngày mua. Hết thời gian 24 tháng: phí hỗ trợ 50.000VNĐ/lần (máy ngoài: 150.000VNĐ/lần).</p>
                                                        <hr>
                                                        <p class="fw-bold">📋 <u>ĐIỀU KIỆN NHẬN BẢO HÀNH MIỄN PHÍ</u> (phải thỏa mãn đủ 03 điều kiện):</p>
                                                        <ol style="margin-left: 20px;">
                                                            <li><strong>TEM NIÊM PHONG</strong> của Quang Anh dán trên sản phẩm phải còn nguyên vẹn, không bị tẩy xóa, đọc rõ được nội dung. Tem không bị bong, rách hoặc bị dán tem khác.</li>
                                                            <li>Sản phẩm <strong>KHÔNG</strong> có dấu hiệu hư hỏng ngoại quan như dính chất lỏng, bị vỡ, móp, nứt vỡ, trầy tróc, bong vênh chi tiết, thiếu ốc...</li>
                                                            <li>Máy phát sinh <strong>LỖI KỸ THUẬT</strong> ảnh hưởng đến khả năng hoạt động. Lỗi kỹ thuật là lỗi do quy trình sản xuất từ nhà sản xuất, không bao gồm lỗi do sử dụng sai quy cách, lỗi phần mềm, thiên tai, cháy nổ...</li>
                                                        </ol>
                                                        <hr>
                                                        <p class="fw-bold text-danger">⚠️ <u>CÁC TRƯỜNG HỢP TỪ CHỐI BẢO HÀNH</u>:</p>
                                                        <ul style="margin-left: 20px;">
                                                            <li>Quang Anh <strong>KHÔNG BẢO HÀNH</strong> các chức năng: Đèn bàn phím, Báo mặt vân tay, Camera (chỉ hỗ trợ thay thế linh kiện cơ bản tùy điều kiện thực tế).</li>
                                                            <li>Đối với màn hình và Pin laptop cũ: điểm chấm/điểm chết màn hình và độ chai pin (không vượt quá 50%) được coi là <strong>hao mòn</strong>, không được bảo hành.</li>
                                                            <li><strong>TỪ CHỐI</strong> nếu phát hiện: máy bị ẩm ướt/dính chất lỏng, côn trùng phá hoại, sử dụng sai nguồn sạc, bị chập cháy bảng mạch do sét đánh, hỏa hoạn, lũ lụt...</li>
                                                            <li>Màn hình cong/trên máy cũ chỉ bảo hành tối đa <strong>03 THÁNG</strong>.</li>
                                                        </ul>
                                                        <hr>
                                                        <p class="text-muted fst-italic">📞 Mọi thắc mắc xin liên hệ: <strong class="text-primary">0934322199</strong> để được hỗ trợ.</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
                                                <button type="button" class="btn-qa-primary" onclick="printTicket('printBHArea_<?= $bh['maBaoHanh'] ?>')"><i class="fas fa-print"></i> In phiếu bảo hành</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Sửa Bảo hành -->
                                <div class="modal fade" id="editBH_<?= $bh['maBaoHanh'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit text-warning me-2"></i>Cập Nhật Bảo Hành</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="maBaoHanh" value="<?= $bh['maBaoHanh'] ?>">
                                                    <div class="mb-3"><label class="form-label">Tên sản phẩm / Serial</label><input type="text" name="tenSP" class="form-control" value="<?= htmlspecialchars($bh['tenSP']) ?>" required></div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6"><label class="form-label">Ngày bắt đầu</label><input type="date" name="ngayBatDau" class="form-control" value="<?= $bh['ngayBatDau'] ?>" required></div>
                                                        <div class="col-6"><label class="form-label">Ngày kết thúc</label><input type="date" name="ngayKetThuc" class="form-control" value="<?= $bh['ngayKetThuc'] ?>" required></div>
                                                    </div>
                                                    <div class="mb-3"><label class="form-label">Thời hạn bảo hành</label><input type="text" name="thoiHan" class="form-control" value="<?= htmlspecialchars($bh['thoiHan'] ?? '') ?>" placeholder="VD: 12 tháng, 24 tháng..."></div>
                                                    <div class="mb-3"><label class="form-label">Điều kiện bảo hành (ghi chú thêm)</label><textarea name="dieuKienBaoHanh" class="form-control" rows="2" placeholder="Ghi chú riêng cho sản phẩm này (nếu có)"><?= htmlspecialchars($bh['dieuKienBaoHanh'] ?? '') ?></textarea></div>
                                                    <div class="mb-3"><label class="form-label">Tình trạng</label>
                                                        <select name="trangThai" class="form-select">
                                                            <?php foreach (['Còn bảo hành','Đang xử lý','Từ chối','Hết hạn'] as $ts): ?><option value="<?= $ts ?>" <?= ($bh['trangThai']==$ts)?'selected':'' ?>><?= $ts ?></option><?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer"><button type="submit" name="sua_bao_hanh" class="btn-qa-primary">Lưu Cập Nhật</button></div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal in phiếu bảo hành (nội dung cố định + thông tin sản phẩm) -->
                                <div class="modal fade" id="printBH_<?= $bh['maBaoHanh'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-xl">
                                        <div class="modal-content">
                                            <div class="modal-body" id="printBHArea_<?= $bh['maBaoHanh'] ?>" style="padding: 30px;">
                                                <!-- Header in -->
                                                <div class="text-center mb-4">
                                                    <h2 class="mb-0">CÔNG TY TNHH TM & PT CN QUANG ANH</h2>
                                                    <p class="text-muted">CS1: 57 Nguyễn Bình, Hải Phòng | CS2: 81 Quán Nam, Hải Phòng<br>CS Kỹ thuật: 59 Nguyễn Bình | ☎ 0982.459.566</p>
                                                    <hr>
                                                    <h3 class="text-danger">PHIẾU BẢO HÀNH SẢN PHẨM</h3>
                                                </div>

                                                <!-- Thông tin khách hàng + sản phẩm -->
                                                <div class="row mb-4">
                                                    <div class="col-sm-6">
                                                        <div class="border p-3 rounded">
                                                            <strong>👤 KHÁCH HÀNG:</strong><br>
                                                            Họ tên: <?= htmlspecialchars($khach_hang['tenKH']) ?><br>
                                                            SĐT: <?= htmlspecialchars($khach_hang['soDienThoai'] ?? '—') ?><br>
                                                            Email: <?= htmlspecialchars($khach_hang['email'] ?? '—') ?>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="border p-3 rounded">
                                                            <strong>🖥️ SẢN PHẨM:</strong><br>
                                                            Tên: <?= htmlspecialchars($bh['tenSP']) ?><br>
                                                            Ngày bắt đầu BH: <?= date('d/m/Y', strtotime($bh['ngayBatDau'])) ?><br>
                                                            Ngày kết thúc BH: <?= date('d/m/Y', strtotime($bh['ngayKetThuc'])) ?><br>
                                                            Thời hạn: <?= htmlspecialchars($bh['thoiHan'] ?? '—') ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- CHÍNH SÁCH BẢO HÀNH CỐ ĐỊNH -->
                                                <div class="border border-warning p-3 rounded" style="background: #fffef7; font-size: 13px; line-height: 1.6;">
                                                    <div class="text-center fw-bold fs-5 mb-2">📜 CHÍNH SÁCH BẢO HÀNH</div>
                                                    
                                                    <p><strong class="text-danger">• Laptop NEW:</strong> Bảo hành 12 tháng theo quy định của hãng (đổi mới trong vòng 30 ngày kể từ ngày mua hàng nếu phát sinh lỗi phần cứng).</p>
                                                    <p><strong class="text-danger">• Laptop CŨ:</strong> Bảo hành 3-6 tháng <strong>1 ĐỔI</strong> (tùy mã máy – trong vòng 15 ngày được đổi sang bất kỳ mã máy nào khác tại Quang Anh không cần lý do).</p>
                                                    <p>✅ Cài win, hỗ trợ cài đặt phần mềm (không bản quyền) <strong>miễn phí trọn đời máy</strong>.</p>
                                                    <p>✅ Vệ sinh chuyên sâu (tra keo tản nhiệt, tra dầu quạt…) <strong>miễn phí 24 tháng</strong>. Sau 24 tháng: 50.000VNĐ/lần (máy ngoài: 150.000VNĐ/lần).</p>
                                                    
                                                    <hr>
                                                    <p><strong>📋 ĐIỀU KIỆN NHẬN BẢO HÀNH MIỄN PHÍ (phải đủ 03 điều kiện):</strong></p>
                                                    <ol style="margin-left: 20px;">
                                                        <li><strong>TEM NIÊM PHONG</strong> Quang Anh còn nguyên vẹn, không bị tẩy xóa, bong rách, không bị dán tem khác.</li>
                                                        <li>Sản phẩm <strong>KHÔNG</strong> có dấu hiệu hư hỏng ngoại quan (dính chất lỏng, vỡ, móp, nứt, trầy tróc, bong vênh chi tiết...).</li>
                                                        <li>Máy phát sinh <strong>LỖI KỸ THUẬT</strong> từ nhà sản xuất (không bao gồm lỗi do sử dụng sai quy cách, lỗi phần mềm, thiên tai, cháy nổ...).</li>
                                                    </ol>
                                                    
                                                    <hr>
                                                    <p><strong class="text-danger">⚠️ CÁC TRƯỜNG HỢP TỪ CHỐI BẢO HÀNH:</strong></p>
                                                    <ul style="margin-left: 20px;">
                                                        <li>Không bảo hành chức năng: Đèn bàn phím, vân tay, Camera (chỉ hỗ trợ thay thế linh kiện cơ bản).</li>
                                                        <li>Màn hình và Pin cũ: điểm chết, chai pin (>50%) là hao mòn, không bảo hành.</li>
                                                        <li>Từ chối nếu: ẩm ướt/dính nước, côn trùng, sai nguồn sạc, chập cháy do sét đánh, hỏa hoạn, lũ lụt.</li>
                                                        <li>Màn hình cong/trên máy cũ chỉ bảo hành tối đa <strong>03 THÁNG</strong>.</li>
                                                    </ul>
                                                    
                                                    <hr>
                                                    <p class="text-center text-muted">📞 Mọi thắc mắc xin liên hệ: <strong class="text-primary">0934322199</strong> để được hỗ trợ.</p>
                                                    <p class="text-center text-muted small mt-3">Máy Tính Quang Anh <strong>KHÔNG NHẬP LẠI MÁY</strong> trong 12 tháng kể từ mua hàng.</p>
                                                </div>

                                                <!-- QR Code Tra cứu -->
                                                <div class="text-center my-3">
                                                    <?php
                                                    $qr_lib = '../phpqrcode/qrlib.php';
                                                    if (file_exists($qr_lib)) {
                                                        @require_once($qr_lib);
                                                        $qr_url  = "http://" . $_SERVER['HTTP_HOST'] . "/quanganh_shop/tracking.php?id=" . $bh['maBaoHanh'];
                                                        $qr_temp = '../temp/qr_' . $bh['maBaoHanh'] . '.png';
                                                        if (!is_dir('../temp')) @mkdir('../temp', 0777, true);
                                                        if (class_exists('QRcode')) {
                                                            @QRcode::png($qr_url, $qr_temp, QR_ECLEVEL_L, 10);
                                                        }
                                                        if (file_exists($qr_temp)):
                                                    ?>
                                                    <img src="../temp/qr_<?= $bh['maBaoHanh'] ?>.png" style="width: 120px; height: 120px; margin: 10px auto;">
                                                    <div><small class="text-muted">Quét mã để theo dõi tiến độ sửa chữa</small></div>
                                                    <?php
                                                        endif;
                                                    }
                                                    ?>
                                                </div>

                                                <!-- Chữ ký -->
                                                <div class="row mt-5 text-center">
                                                    <div class="col-6">
                                                        <p><strong>Khách hàng ký tên</strong></p>
                                                        <br><br>
                                                        <small class="text-muted">(Ký, ghi rõ họ tên)</small>
                                                    </div>
                                                    <div class="col-6">
                                                        <p><strong>Đại diện Quang Anh Tech</strong></p>
                                                        <br><br>
                                                        <small class="text-muted">(Ký, đóng dấu)</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
                                                <button type="button" class="btn-qa-primary" onclick="printTicket('printBHArea_<?= $bh['maBaoHanh'] ?>')"><i class="fas fa-print"></i> In phiếu</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                    $modals_bao_hanh .= ob_get_clean();
                                    endwhile;
                                else:
                                ?>
                                <tr><td colspan="7"><div class="empty-state"><i class="fas fa-shield-alt"></i><p>Chưa có thẻ bảo hành nào.</p></div></td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB: HỒ SƠ / CHỨNG TỪ -->
                    <div class="tab-pane-qa" id="tab-tai-lieu">

                        <!-- ===== PHẦN 1: LỊCH SỬ KHÁCH HÀNG ===== -->
                        <div class="section-header mb-0" style="border-bottom:2px solid var(--border);padding-bottom:14px;margin-bottom:0;">
                            <span class="section-title"><i class="fas fa-history text-info me-2"></i>Lịch Sử Tổng Hợp Khách Hàng</span>
                            <div class="d-flex gap-2">
                                <button class="btn-qa-outline" onclick="printLichSu()" title="In lịch sử">
                                    <i class="fas fa-print"></i> In
                                </button>
                                <button class="btn-qa-outline" onclick="exportExcelLichSu()" title="Xuất Excel" style="color:#059669;border-color:#059669;">
                                    <i class="fas fa-file-excel"></i> Xuất Excel
                                </button>
                            </div>
                        </div>

                        <!-- Sub-tabs lịch sử -->
                        <div style="display:flex;gap:0;border-bottom:1px solid var(--border);background:#f8fafc;padding:0 16px;" id="lichSuSubTabs">
                            <button class="ls-tab-btn active" onclick="switchLsTab('nhatky', this)"><i class="fas fa-comments me-1"></i>Nhật ký giao tiếp <span class="tab-badge"><?= $tong_nk ?></span></button>
                            <button class="ls-tab-btn" onclick="switchLsTab('donhang', this)"><i class="fas fa-shopping-cart me-1"></i>Đơn hàng <span class="tab-badge"><?= $tong_don ?></span></button>
                            <button class="ls-tab-btn" onclick="switchLsTab('suachua', this)"><i class="fas fa-tools me-1"></i>Sửa chữa <span class="tab-badge"><?= $tong_sc ?></span></button>
                            <button class="ls-tab-btn" onclick="switchLsTab('baohanh', this)"><i class="fas fa-shield-alt me-1"></i>Bảo hành <span class="tab-badge"><?= $tong_bh ?></span></button>
                        </div>

                        <!-- Nội dung sub-tab: Nhật ký -->
                        <div class="ls-tab-pane active" id="ls-nhatky">
                            <div class="table-responsive p-2">
                                <table class="qa-table" id="tblNhatKy">
                                    <thead><tr><th>#</th><th>Thời gian</th><th>Nhân sự</th><th>Hình thức</th><th>Nội dung</th></tr></thead>
                                    <tbody>
                                    <?php
                                    $nhat_ky->data_seek(0);
                                    $stt_nk = 1;
                                    while ($nk2 = $nhat_ky->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-size:12px;"><?= $stt_nk++ ?></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= date('d/m/Y H:i', strtotime($nk2['thoiGian'])) ?></td>
                                        <td><span class="fw-semibold"><?= htmlspecialchars($nk2['nguoiPhuTrach']) ?></span></td>
                                        <td><span class="badge-qa badge-primary" style="font-size:11.5px;"><?= htmlspecialchars($nk2['hinhThuc']) ?></span></td>
                                        <td style="font-size:13px;max-width:320px;"><?= nl2br(htmlspecialchars($nk2['noiDung'])) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Nội dung sub-tab: Đơn hàng -->
                        <div class="ls-tab-pane" id="ls-donhang">
                            <div class="table-responsive p-2">
                                <table class="qa-table" id="tblDonHang">
                                    <thead><tr><th>#</th><th>Mã ĐH</th><th>Ngày đặt</th><th>Kênh</th><th>Thanh toán</th><th>Trạng thái</th><th>Tổng tiền</th><th>Ghi chú</th></tr></thead>
                                    <tbody>
                                    <?php
                                    $don_hang->data_seek(0);
                                    $stt_dh = 1;
                                    while ($dh2 = $don_hang->fetch_assoc()):
                                        $status_dh_class = match($dh2['trangThai'] ?? '') {
                                            'Hoàn thành' => 'badge-success',
                                            'Đã hủy'     => 'badge-danger',
                                            default      => 'badge-warning'
                                        };
                                    ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-size:12px;"><?= $stt_dh++ ?></td>
                                        <td><span class="fw-bold text-success">#<?= $dh2['maDH'] ?></span></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= date('d/m/Y', strtotime($dh2['ngayDat'])) ?></td>
                                        <td style="font-size:12.5px;"><?= htmlspecialchars($dh2['kenhBanHang'] ?? '—') ?></td>
                                        <td style="font-size:12px;"><?= htmlspecialchars($dh2['phuongThucThanhToan'] ?? '—') ?><br><span class="badge-qa <?= ($dh2['tinhTrangThanhToan']=='Đã thanh toán')?'badge-success':'badge-danger' ?>" style="font-size:10.5px;"><?= htmlspecialchars($dh2['tinhTrangThanhToan'] ?? '—') ?></span></td>
                                        <td><span class="badge-qa <?= $status_dh_class ?>" style="font-size:11.5px;"><?= htmlspecialchars($dh2['trangThai'] ?? '—') ?></span></td>
                                        <td class="fw-bold text-success" style="white-space:nowrap;"><?= number_format($dh2['tongTien'],0,',','.') ?> đ</td>
                                        <td style="font-size:12px;color:var(--text-muted);max-width:180px;"><?= htmlspecialchars($dh2['ghiChu'] ?: '—') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Nội dung sub-tab: Sửa chữa -->
                        <div class="ls-tab-pane" id="ls-suachua">
                            <div class="table-responsive p-2">
                                <table class="qa-table" id="tblSuaChua">
                                    <thead><tr><th>#</th><th>Mã phiếu</th><th>Thiết bị</th><th>Mô tả lỗi</th><th>Ngày nhận</th><th>Ngày trả</th><th>Chi phí</th><th>Trạng thái</th></tr></thead>
                                    <tbody>
                                    <?php
                                    $phieu_sua->data_seek(0);
                                    $stt_ps = 1;
                                    while ($ps2 = $phieu_sua->fetch_assoc()):
                                        $status_ps_class = match($ps2['trangThai'] ?? '') {
                                            'Hoàn thành' => 'badge-success',
                                            'Đang sửa'   => 'badge-warning',
                                            'Tiếp nhận'  => 'badge-primary',
                                            default      => 'badge-muted'
                                        };
                                    ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-size:12px;"><?= $stt_ps++ ?></td>
                                        <td><span class="fw-bold text-warning">#SC-<?= $ps2['maPhieu'] ?></span></td>
                                        <td style="font-size:13px;max-width:140px;"><?= htmlspecialchars($ps2['tenThietBi'] ?: '—') ?></td>
                                        <td style="font-size:12px;max-width:180px;color:var(--text-muted);"><?= htmlspecialchars($ps2['moTaLoi'] ?: '—') ?></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= date('d/m/Y', strtotime($ps2['ngayNhan'])) ?></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= $ps2['ngayTra'] ? date('d/m/Y', strtotime($ps2['ngayTra'])) : '—' ?></td>
                                        <td class="fw-bold text-warning" style="white-space:nowrap;"><?= number_format($ps2['chiPhi'],0,',','.') ?> đ</td>
                                        <td><span class="badge-qa <?= $status_ps_class ?>" style="font-size:11.5px;"><?= htmlspecialchars($ps2['trangThai'] ?? '—') ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Nội dung sub-tab: Bảo hành -->
                        <div class="ls-tab-pane" id="ls-baohanh">
                            <div class="table-responsive p-2">
                                <table class="qa-table" id="tblBaoHanh">
                                    <thead><tr><th>#</th><th>Mã BH</th><th>Sản phẩm</th><th>Thời hạn</th><th>Ngày bắt đầu</th><th>Ngày kết thúc</th><th>Điều kiện</th><th>Trạng thái</th></tr></thead>
                                    <tbody>
                                    <?php
                                    $bao_hanh->data_seek(0);
                                    $stt_bh = 1;
                                    while ($bh2 = $bao_hanh->fetch_assoc()):
                                        $status_bh_class = match($bh2['trangThai'] ?? '') {
                                            'Còn bảo hành'  => 'badge-success',
                                            'Hết bảo hành'  => 'badge-danger',
                                            default         => 'badge-muted'
                                        };
                                    ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-size:12px;"><?= $stt_bh++ ?></td>
                                        <td><span class="fw-bold text-info">#BH-<?= $bh2['maBaoHanh'] ?></span></td>
                                        <td style="font-size:13px;max-width:160px;"><?= htmlspecialchars($bh2['tenSP']) ?></td>
                                        <td style="font-size:12.5px;"><?= htmlspecialchars($bh2['thoiHan'] ?: '—') ?></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= date('d/m/Y', strtotime($bh2['ngayBatDau'])) ?></td>
                                        <td style="white-space:nowrap;font-size:12.5px;"><?= date('d/m/Y', strtotime($bh2['ngayKetThuc'])) ?></td>
                                        <td style="font-size:12px;max-width:180px;color:var(--text-muted);"><?= htmlspecialchars($bh2['dieuKienBaoHanh'] ? mb_substr($bh2['dieuKienBaoHanh'],0,60).'...' : '—') ?></td>
                                        <td><span class="badge-qa <?= $status_bh_class ?>" style="font-size:11.5px;"><?= htmlspecialchars($bh2['trangThai'] ?? '—') ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ===== PHẦN 2: KHO CHỨNG TỪ FILE ===== -->
                        <div class="section-header" style="margin-top:28px;border-top:2px solid var(--border);padding-top:18px;">
                            <span class="section-title"><i class="fas fa-folder-open text-warning me-2"></i>Kho Lưu Trữ Chứng Từ File</span>
                            <button class="btn-qa-primary" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="fas fa-cloud-upload-alt"></i> Tải lên</button>
                        </div>
                        <div class="table-responsive">
                            <table class="qa-table">
                                <thead>
                                    <tr><th>Phân loại</th><th>Mô tả giao dịch</th><th>Ngày tải lên</th><th class="text-center">Tác vụ</th></tr>
                                </thead>
                                <tbody>
                                <?php
                                $modals_tai_lieu = "";
                                $bo_tai_lieu_res->data_seek(0);
                                if ($bo_tai_lieu_res->num_rows > 0):
                                    while ($tl = $bo_tai_lieu_res->fetch_assoc()):
                                        $maBo_cur  = $tl['maBo'];
                                        $sub_files = $conn->query("SELECT * FROM chi_tiet_tai_lieu WHERE maBo=$maBo_cur");
                                        $total_files = $sub_files->num_rows;
                                        $sub_list = [];
                                        $thumb_path = "";
                                        while ($sf = $sub_files->fetch_assoc()) {
                                            $sub_list[] = $sf;
                                            if (in_array(strtolower(pathinfo($sf['duongDan'], PATHINFO_EXTENSION)), ['jpg','jpeg','png']) && empty($thumb_path)) { $thumb_path = $sf['duongDan']; }
                                        }
                                        $icon_map = ['Hợp đồng'=>'fa-file-signature text-primary','Hóa đơn'=>'fa-file-invoice-dollar text-success'];
                                        $icon = $icon_map[$tl['loaiTaiLieu']] ?? 'fa-folder text-warning';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($thumb_path)): ?>
                                            <img src="../<?= $thumb_path ?>" style="width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                                            <?php else: ?>
                                            <div style="width:40px;height:40px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas <?= $icon ?>"></i></div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold" style="font-size:13.5px;"><?= htmlspecialchars($tl['loaiTaiLieu']) ?></div>
                                                <small class="badge-qa badge-muted" style="font-size:11px;"><?= $total_files ?> tập tin</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($tl['tenTaiLieu']) ?></td>
                                    <td style="font-size:12.5px;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($tl['ngayTaiLen'])) ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#detailBoTL_<?= $maBo_cur ?>" title="Xem chi tiết"><i class="fas fa-eye"></i></button>
                                            <button class="btn-qa-icon" data-bs-toggle="modal" data-bs-target="#editBoTL_<?= $maBo_cur ?>" title="Sửa"><i class="fas fa-edit"></i></button>
                                            <button class="btn-qa-icon danger" onclick="confirmDelete('chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_bo_tl=<?= $maBo_cur ?>', 'Xóa hồ sơ?', 'Toàn bộ file đính kèm sẽ bị xóa!')" title="Xóa"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php ob_start(); ?>
                                <!-- Modal Sửa Bộ Tài Liệu -->
                                <div class="modal fade" id="editBoTL_<?= $maBo_cur ?>" tabindex="-1">
                                    <div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit text-warning me-2"></i>Sửa Hồ Sơ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <form method="POST"><div class="modal-body">
                                        <input type="hidden" name="maBo" value="<?= $maBo_cur ?>">
                                        <div class="mb-3"><label class="form-label">Phân loại</label><select name="loaiTaiLieu" class="form-select"><?php foreach (['Hợp đồng','Hóa đơn','Phiếu nhập/xuất','Phiếu bảo hành','Hình ảnh thực tế','Tài liệu khác'] as $l): ?><option value="<?= $l ?>" <?= ($tl['loaiTaiLieu']==$l)?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                                        <div class="mb-3"><label class="form-label">Mô tả</label><input type="text" name="tenTaiLieu" class="form-control" value="<?= htmlspecialchars($tl['tenTaiLieu']) ?>" required></div>
                                    </div><div class="modal-footer"><button type="submit" name="sua_bo_tl" class="btn-qa-primary">Lưu</button></div></form>
                                    </div></div>
                                </div>
                                <!-- Modal Chi Tiết Bộ Tài Liệu -->
                                <div class="modal fade" id="detailBoTL_<?= $maBo_cur ?>" tabindex="-1">
                                    <div class="modal-dialog modal-xl modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-file-invoice text-warning me-2"></i>Chi Tiết Hồ Sơ #QA-DOC-<?= $maBo_cur ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <div class="row g-3 mb-4 p-3 bg-light rounded">
                                                    <div class="col-md-3"><small class="text-muted d-block">Phân loại</small><span class="badge-qa badge-primary"><?= htmlspecialchars($tl['loaiTaiLieu']) ?></span></div>
                                                    <div class="col-md-6"><small class="text-muted d-block">Mô tả</small><strong><?= htmlspecialchars($tl['tenTaiLieu']) ?></strong></div>
                                                    <div class="col-md-3"><small class="text-muted d-block">Thời gian</small><strong><?= date('d/m/Y H:i', strtotime($tl['ngayTaiLen'])) ?></strong></div>
                                                </div>
                                                <h6 class="fw-bold mb-3"><i class="fas fa-paperclip text-muted me-2"></i>Tệp Đính Kèm (<?= $total_files ?> file)</h6>
                                                <div class="table-responsive"><table class="qa-table"><thead><tr><th>Xem trước</th><th>Tên tệp</th><th>Định dạng</th><th class="text-center">Tác vụ</th></tr></thead><tbody>
                                                <?php foreach ($sub_list as $fi):
                                                    $fx = strtolower(pathinfo($fi['duongDan'], PATHINFO_EXTENSION));
                                                    $fn = basename($fi['duongDan']);
                                                    $is_img = in_array($fx, ['jpg','jpeg','png']);
                                                ?>
                                                <tr>
                                                    <td><?php if ($is_img): ?><img src="../<?= $fi['duongDan'] ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--border);"><?php else: ?><div style="width:48px;height:48px;background:#fee2e2;border-radius:8px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-file-pdf text-danger"></i></div><?php endif; ?></td>
                                                    <td><span style="font-size:12.5px;"><?= htmlspecialchars($fn) ?></span></td>
                                                    <td><span class="text-muted text-uppercase fw-bold" style="font-size:12px;"><?= $fx ?></span></td>
                                                    <td class="text-center d-flex gap-1 justify-content-center">
                                                        <a href="../<?= $fi['duongDan'] ?>" target="_blank" class="btn-qa-icon" title="Xem"><i class="fas fa-eye"></i></a>
                                                        <a href="../<?= $fi['duongDan'] ?>" download class="btn-qa-icon" title="Tải về"><i class="fas fa-download"></i></a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                </tbody></table></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php
                                    $modals_tai_lieu .= ob_get_clean();
                                    endwhile;
                                else:
                                ?>
                                <tr><td colspan="4"><div class="empty-state"><i class="fas fa-folder-open"></i><p>Chưa có chứng từ nào được tải lên.</p></div></td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div><!-- end tab-content-qa -->
            </div><!-- end card-qa -->
        </div><!-- end col -->
    </div><!-- end row -->
</div><!-- end main-content -->

<!-- ====================================================
     TẤT CẢ MODALS
     ==================================================== -->
<?= $modals_nhat_ky ?? '' ?>
<?= $modals_don_hang ?? '' ?>
<?= $modals_phieu_sua ?? '' ?>
<?= $modals_bao_hanh ?? '' ?>
<?= $modals_tai_lieu ?? '' ?>

<!-- Modal Tạo Đơn Hàng Mới -->
<div class="modal fade" id="addDHModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#0f172a,#134e4a);color:white;">
                <h5 class="modal-title" style="color:white;"><i class="fas fa-shopping-cart me-2"></i>Tạo Đơn Hàng / Hóa Đơn Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body" style="background:#f8fafc;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3"><label class="form-label">Ngày đặt</label><input type="date" name="ngayDat" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-md-3"><label class="form-label">Kênh bán hàng</label>
                            <select name="kenhBanHang" class="form-select"><option value="Tại shop">🏪 Tại shop</option><option value="Online">🌐 Online</option><option value="Điện thoại">📞 Điện thoại</option></select>
                        </div>
                        <div class="col-md-3"><label class="form-label">Phương thức thanh toán</label>
                            <select name="phuongThucThanhToan" class="form-select"><option value="Tiền mặt">💵 Tiền mặt</option><option value="Chuyển khoản">🏦 Chuyển khoản</option><option value="Trả góp">📋 Trả góp</option></select>
                        </div>
                        <div class="col-md-3"><label class="form-label">Tình trạng TT</label>
                            <select name="tinhTrangThanhToan" class="form-select"><option value="Chưa thanh toán">⏳ Chưa thanh toán</option><option value="Đã thanh toán">✅ Đã thanh toán</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Trạng thái đơn hàng</label>
                            <select name="trangThai" class="form-select"><option value="Chờ duyệt">Chờ duyệt</option><option value="Đang giao">Đang giao</option><option value="Đã hoàn thành">Đã hoàn thành</option></select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Địa chỉ giao hàng (nếu có)</label><input type="text" name="diaChiGiaoHang" class="form-control" placeholder="Để trống nếu nhận tại shop"></div>
                        <div class="col-12"><label class="form-label">Ghi chú đơn hàng</label><input type="text" name="ghiChu" class="form-control" placeholder="Ghi chú về thanh toán, giao hàng..."></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold mb-0">Danh sách mặt hàng</label>
                        <button type="button" class="btn-qa-outline" onclick="addOrderItem()"><i class="fas fa-plus"></i> Thêm dòng</button>
                    </div>
                    <div class="table-responsive bg-white border rounded">
                        <table class="qa-table">
                            <thead>
                                <tr><th style="width:110px;">Mã SP</th><th>Tên sản phẩm / Dịch vụ</th><th style="width:80px;">SL</th><th style="width:140px;">Đơn giá (đ)</th><th style="width:140px;">Thành tiền</th><th style="width:44px;"></th></tr>
                            </thead>
                            <tbody id="orderItemsTable">
                                <tr>
                                    <td><input type="text" name="maSP[]" class="form-control form-control-sm" placeholder="Mã..."></td>
                                    <td><input type="text" name="tenSP[]" class="form-control form-control-sm" placeholder="Tên sản phẩm..." required></td>
                                    <td><input type="number" name="soLuong[]" class="form-control form-control-sm qty-input" value="1" min="1" required oninput="calcTotal()"></td>
                                    <td><input type="number" name="donGia[]" class="form-control form-control-sm price-input" value="0" min="0" required oninput="calcTotal()"></td>
                                    <td class="fw-bold text-success row-total">0 đ</td>
                                    <td class="text-center"><button type="button" class="btn-qa-icon danger" onclick="removeRow(this)"><i class="fas fa-times"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr style="background:#f0fdf4;">
                                    <td colspan="4" class="text-end fw-bold" style="padding:12px 14px;">TỔNG CỘNG:</td>
                                    <td colspan="2" class="fw-bold text-danger" id="grandTotalDisplay" style="padding:12px 14px;font-size:16px;">0 đ</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="them_don_hang_chi_tiet" class="btn-qa-primary"><i class="fas fa-check"></i> Xác nhận tạo đơn</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tạo Phiếu Sửa Chữa -->
<div class="modal fade" id="addPSModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#78350f,#d97706);color:white;">
                <h5 class="modal-title" style="color:white;"><i class="fas fa-tools me-2"></i>Tạo Phiếu Tiếp Nhận Sửa Chữa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formAddPhieuSua">
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Tên thiết bị / Model máy <span class="text-danger">*</span></label>
                            <input type="text" name="tenThietBi" class="form-control" placeholder="VD: Laptop Dell Inspiron 15, SN: ABC123" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Trạng thái ban đầu</label>
                            <select name="trangThai" class="form-select">
                                <option value="Tiếp nhận">Tiếp nhận</option>
                                <option value="Đang kiểm tra">Đang kiểm tra</option>
                                <option value="Đang xử lý">Đang xử lý</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Ngày nhận máy</label>
                            <input type="date" name="ngayNhan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ngày trả dự kiến</label>
                            <input type="date" name="ngayTra" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Mô tả lỗi / Yêu cầu của khách hàng</label>
                            <textarea name="moTaLoi" class="form-control" rows="2" placeholder="VD: Máy không lên nguồn, pin phồng, màn hình bị sọc..."></textarea>
                        </div>
                    </div>

                    <!-- BÁO GIÁ CHI TIẾT -->
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold mb-0"><i class="fas fa-file-invoice-dollar text-success me-1"></i>BÁO GIÁ CHI TIẾT (Linh kiện / Công sửa)</label>
                        <button type="button" class="btn-qa-outline btn-sm" onclick="addBaoGiaItem()">
                            <i class="fas fa-plus"></i> Thêm dòng
                        </button>
                    </div>
                    
                    <div class="table-responsive bg-white border rounded mb-3">
                        <table class="qa-table" id="baoGiaItemsTable" style="font-size:13px;">
                            <thead>
                                <tr>
                                    <th style="width:100px;">Loại</th>
                                    <th>Tên linh kiện / Dịch vụ</th>
                                    <th style="width:80px;">SL</th>
                                    <th style="width:140px;">Đơn giá (đ)</th>
                                    <th style="width:140px;">Thành tiền</th>
                                    <th style="width:30px;">BH</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="baoGiaItemsBody">
                                <tr>
                                    <td>
                                        <select name="loaiHang[]" class="form-select form-select-sm">
                                            <option value="Linh kiện">Linh kiện</option>
                                            <option value="Công sửa">Công sửa</option>
                                            <option value="Phụ kiện">Phụ kiện</option>
                                            <option value="Khác">Khác</option>
                                        </select>
                                    </td>
                                    <td><input type="text" name="tenHang[]" class="form-control form-control-sm" placeholder="VD: Pin Dell XPS"></td>
                                    <td><input type="number" name="soLuongBG[]" class="form-control form-control-sm bg-qty" value="1" min="1" oninput="calcBaoGiaTotal()"></td>
                                    <td><input type="number" name="donGiaBG[]" class="form-control form-control-sm bg-price" value="0" min="0" oninput="calcBaoGiaTotal()"></td>
                                    <td class="bg-total fw-bold text-success align-middle">0 đ</td>
                                    <td><input type="text" name="baoHanhBG[]" class="form-control form-control-sm" placeholder="12 tháng" style="width:70px;"></td>
                                    <td class="text-center"><button type="button" class="btn-qa-icon danger btn-sm" onclick="removeBaoGiaRow(this)"><i class="fas fa-times"></i></button></td>
                                </tr>
                            </tbody>
                            <tfoot style="background:#f0fdf4;">
                                <tr>
                                    <td colspan="4" class="text-end fw-bold">TỔNG BÁO GIÁ:</td>
                                    <td colspan="3" class="fw-bold text-danger fs-5" id="baoGiaGrandTotal">0 đ</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <input type="hidden" name="chiPhiTong" id="chiPhiTongHidden" value="0">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="them_phieu_sua" class="btn-qa-primary"><i class="fas fa-clipboard-check"></i> Lập Phiếu & Lưu Báo Giá</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cấp Thẻ Bảo Hành (nội dung chi tiết) -->
<div class="modal fade" id="addBHModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1e3a8a,#2563eb);color:white;">
                <h5 class="modal-title" style="color:white;"><i class="fas fa-shield-alt me-2"></i>Cấp Phiếu / Thẻ Bảo Hành</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Tên sản phẩm / Serial Number <span class="text-danger">*</span></label>
                            <input type="text" name="tenSP" class="form-control" placeholder="VD: Dell XPS 13 9310 - SN: 7XXXXXXX" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ngày bắt đầu <span class="text-danger">*</span></label>
                            <input type="date" name="ngayBatDau" class="form-control" value="<?= date('Y-m-d') ?>" required onchange="calcWarrantyEndAdd()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Thời hạn bảo hành <span class="text-danger">*</span></label>
                            <select name="thoiHan" class="form-select" id="thoiHanSelectAdd" onchange="calcWarrantyEndAdd()">
                                <option value="3 tháng">3 tháng</option>
                                <option value="6 tháng">6 tháng</option>
                                <option value="12 tháng" selected>12 tháng</option>
                                <option value="24 tháng">24 tháng</option>
                                <option value="36 tháng">36 tháng</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ngày kết thúc <span class="text-danger">*</span></label>
                            <input type="date" name="ngayKetThuc" class="form-control" id="ngayKetThucBHAdd" value="<?= date('Y-m-d', strtotime('+12 months')) ?>" required>
                        </div>
                        
                        <!-- Phần điều kiện bảo hành chi tiết -->
                        <div class="col-12">
                            <label class="form-label">Điều kiện bảo hành <span class="text-danger">*</span></label>
                            <textarea name="dieuKienBaoHanh" class="form-control" rows="12" style="font-size: 12px; line-height: 1.5;" required><?php echo htmlspecialchars('CHÍNH SÁCH BẢO HÀNH - MÁY TÍNH QUANG ANH

📌 Laptop NEW: Bảo hành 12 tháng theo quy định của hãng (đổi mới trong vòng 30 ngày kể từ ngày mua hàng nếu phát sinh lỗi phần cứng).

📌 Laptop CŨ: Bảo hành 3-6 tháng 1 ĐỔI (tùy mã máy – trong vòng 15 ngày kể từ ngày mua hàng được đổi sang bất kỳ mã máy nào khác tại Quang Anh không cần lý do).

✅ Cài win, hỗ trợ cài đặt các phần mềm (không bản quyền): MIỄN PHÍ trọn đời máy.

✅ Vệ sinh chuyên sâu máy (tra keo tản nhiệt, tra dầu quạt…): MIỄN PHÍ trong vòng 24 tháng kể từ ngày mua. Hết thời gian 24 tháng: phí hỗ trợ 50.000VNĐ/lần (máy ngoài: 150.000VNĐ/lần).

⚠️ Quang Anh KHÔNG NHẬP LẠI MÁY trong thời gian 12 THÁNG kể từ mua hàng.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

📋 ĐIỀU KIỆN NHẬN BẢO HÀNH MIỄN PHÍ (phải thỏa mãn đủ 03 điều kiện):

1. TEM NIÊM PHONG của Quang Anh dán trên sản phẩm phải còn nguyên vẹn, không bị tẩy xóa, đọc rõ được nội dung. Tem không bị bong, rách hoặc bị dán tem khác.

2. Sản phẩm KHÔNG có dấu hiệu hư hỏng ngoại quan như dính chất lỏng, bị vỡ, móp, nứt vỡ, trầy tróc, bong vênh chi tiết, thiếu ốc...

3. Máy phát sinh LỖI KỸ THUẬT ảnh hưởng đến khả năng hoạt động. Lỗi kỹ thuật là lỗi do quy trình sản xuất từ nhà sản xuất, không bao gồm lỗi do sử dụng sai quy cách, lỗi phần mềm, thiên tai, cháy nổ...

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

⚠️ CÁC TRƯỜNG HỢP TỪ CHỐI BẢO HÀNH:

• Quang Anh KHÔNG BẢO HÀNH các chức năng: Đèn bàn phím, Báo mặt vân tay, Camera (chỉ hỗ trợ thay thế linh kiện cơ bản tùy điều kiện thực tế).

• Đối với màn hình và Pin laptop cũ: điểm chấm/điểm chết màn hình và độ chai pin (không vượt quá 50%) được coi là HAO MÒN, không được bảo hành.

• TỪ CHỐI nếu phát hiện: máy bị ẩm ướt/dính chất lỏng, côn trùng phá hoại, sử dụng sai nguồn sạc, bị chập cháy bảng mạch do sét đánh, hỏa hoạn, lũ lụt...

• Màn hình cong/trên máy cũ chỉ bảo hành tối đa 03 THÁNG.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

📌 MỘT SỐ LƯU Ý QUAN TRỌNG:

• Lỗi laptop quên hoặc mất password (vân tay/khuôn mặt/khóa BIOS) sẽ KHÔNG được bảo hành.

• Không nên tháo pin ra rồi cắm sạc trực tiếp, hay dùng cạn kiệt pin.

• Ảnh hưởng từ virus máy tính, sự không tương thích giữa các phần mềm không nằm trong phạm vi bảo hành.

• Bảo hành áp dụng tại cửa hàng. Trường hợp cần giữ máy kiểm tra, Quang Anh hỗ trợ thiết bị tạm thời để sử dụng.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

📞 Mọi thắc mắc xin liên hệ: 0934322199 để được hỗ trợ.'); ?></textarea>
                            <small class="text-muted">Nội dung chính sách bảo hành đã được điền sẵn theo quy định của công ty.</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Tình trạng</label>
                            <select name="trangThai" class="form-select">
                                <option value="Còn bảo hành" selected>Còn bảo hành</option>
                                <option value="Hết hạn">Hết hạn</option>
                                <option value="Đang xử lý">Đang xử lý</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="them_bao_hanh" class="btn-qa-primary"><i class="fas fa-certificate"></i> Kích Hoạt Bảo Hành</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload Tài Liệu -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-cloud-upload-alt text-primary me-2"></i>Tải Lên Đợt Chứng Từ Mới</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Phân loại chứng từ</label>
                            <select name="loaiTaiLieu" class="form-select" required>
                                <option value="Hợp đồng">📋 Hợp đồng mua bán / Dịch vụ</option>
                                <option value="Hóa đơn">🧾 Hóa đơn điện tử / VAT</option>
                                <option value="Phiếu nhập/xuất">📦 Phiếu xuất kho / Biên bản bàn giao</option>
                                <option value="Phiếu bảo hành">🛡️ Phiếu bảo hành gốc</option>
                                <option value="Hình ảnh thực tế">🖼️ Hình ảnh thiết bị thực tế</option>
                                <option value="Tài liệu khác">📁 Khác</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Mô tả giao dịch</label>
                            <input type="text" name="tenTaiLieu" class="form-control" placeholder="VD: HĐ mua Dell Latitude 9520 - Tháng 5/2026" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Chọn file đính kèm <small class="text-muted">(JPG, PNG, PDF, DOC, DOCX – cho phép chọn nhiều)</small></label>
                            <input type="file" name="fileTaiLieu[]" id="fileInput" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" multiple required>
                        </div>
                        <div class="col-12">
                            <div id="imagePreviewContainer" class="d-flex flex-wrap gap-2 p-3 rounded" style="min-height:90px;background:#f8fafc;border:2px dashed var(--border);">
                                <span class="text-muted w-100 text-center pt-3" id="previewPlaceholder"><i class="fas fa-images fa-2x mb-2 d-block opacity-25"></i>Xem trước file sẽ hiển thị tại đây</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="tai_len_tai_lieu" class="btn-qa-primary"><i class="fas fa-upload"></i> Lưu Bộ Hồ Sơ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload Ảnh -->
<div class="modal fade" id="uploadImageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white"><i class="fas fa-cloud-upload-alt me-2"></i>Tải Ảnh Minh Họa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formUploadImage" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="maPhieu" id="uploadMaPhieu">
                    <div class="mb-3">
                        <label class="form-label">Loại ảnh</label>
                        <select name="loaiAnh" class="form-select" required>
                            <option value="truoc">📸 Trước khi sửa</option>
                            <option value="sau">✅ Sau khi sửa</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chọn ảnh <span class="text-danger">*</span></label>
                        <input type="file" name="fileAnh" class="form-control" accept="image/jpeg,image/png,image/jpg" required>
                        <small class="text-muted">Hỗ trợ JPG, PNG. Dung lượng tối đa 5MB</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả (không bắt buộc)</label>
                        <textarea name="moTa" class="form-control" rows="2" placeholder="VD: Vết nứt trên màn hình, chân cắm bị gãy..."></textarea>
                    </div>
                    <div id="imagePreview" class="mt-2 text-center" style="display:none;">
                        <img id="previewImg" src="#" style="max-width: 100%; max-height: 200px; border-radius: 8px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="upload_anh_sua" class="btn-qa-primary"><i class="fas fa-upload"></i> Tải lên</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Xem Ảnh Lớn -->
<div class="modal fade" id="imageViewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark">
            <div class="modal-body text-center p-3">
                <img id="viewImage" src="" style="max-width: 100%; max-height: 70vh;" alt="">
                <p id="imageCaption" class="text-white mt-2"></p>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn-qa-outline" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script></script>
<script>
    
    // ĐẶT LÊN ĐẦU TIÊN
    window.switchTab = function(tabId, btn) {
        document.querySelectorAll('.tab-pane-qa').forEach(function(p) { p.classList.remove('active'); });
        document.querySelectorAll('.qa-tab-btn').forEach(function(b) { b.classList.remove('active'); });
        var pane = document.getElementById('tab-' + tabId);
        if (pane) pane.classList.add('active');
        if (btn) btn.classList.add('active');
        console.log('switchTab called: ' + tabId);
    };
    
    window.confirmDelete = function(url, title, text) {
        Swal.fire({
            title: title, text: text, icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444', cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash"></i> Xóa ngay!',
            cancelButtonText: 'Hủy bỏ', reverseButtons: true
        }).then(r => { if (r.isConfirmed) window.location.href = url; });
    };
    
    console.log('Các hàm đã được định nghĩa!');
    console.log('typeof switchTab:', typeof switchTab);
    console.log('typeof confirmDelete:', typeof confirmDelete);
// ... phần còn lại của script
    // ---- TAB SWITCHING ----
    function switchTab(tabId, btn) {
        document.querySelectorAll('.tab-pane-qa').forEach(function(p) { p.classList.remove('active'); });
        document.querySelectorAll('.qa-tab-btn').forEach(function(b) { b.classList.remove('active'); });
        var pane = document.getElementById('tab-' + tabId);
        if (pane) pane.classList.add('active');
        if (btn) btn.classList.add('active');
    }
    // ---- CONFIRM DELETE ----
    function confirmDelete(url, title, text) {
        Swal.fire({
            title: title, text: text, icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444', cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-trash"></i> Xóa ngay!',
            cancelButtonText: 'Hủy bỏ', reverseButtons: true
        }).then(r => { if (r.isConfirmed) window.location.href = url; });
    }

    // ---- PRINT INVOICE ----
    function printInvoice(areaId) {
        const content = document.getElementById(areaId).innerHTML;
        const w = window.open('', '', 'width=800,height=600');
        w.document.write('<html><head><title>Hóa Đơn QA Tech</title>');
        w.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
        w.document.write('<style>body{font-family:Arial,sans-serif;padding:20px;font-size:13px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;}th{background:#f5f5f5;}</style>');
        w.document.write('</head><body>' + content + '</body></html>');
        w.document.close();
        w.focus();
        setTimeout(() => w.print(), 500);
    }

    // ---- ORDER ITEMS TABLE ----
    function addOrderItem() {
        const tbody = document.getElementById('orderItemsTable');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="maSP[]" class="form-control form-control-sm" placeholder="Mã..."></td>
            <td><input type="text" name="tenSP[]" class="form-control form-control-sm" placeholder="Tên sản phẩm / dịch vụ..." required></td>
            <td><input type="number" name="soLuong[]" class="form-control form-control-sm qty-input" value="1" min="1" required oninput="calcTotal()"></td>
            <td><input type="number" name="donGia[]" class="form-control form-control-sm price-input" value="0" min="0" required oninput="calcTotal()"></td>
            <td class="fw-bold text-success row-total">0 đ</td>
            <td class="text-center"><button type="button" class="btn-qa-icon danger" onclick="removeRow(this)"><i class="fas fa-times"></i></button></td>
        `;
        tbody.appendChild(tr);
    }
    function removeRow(btn) { btn.closest('tr').remove(); calcTotal(); }
    function calcTotal() {
        let grand = 0;
        document.querySelectorAll('#orderItemsTable tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
            const price = parseFloat(row.querySelector('.price-input')?.value) || 0;
            const sub = qty * price;
            if (row.querySelector('.row-total')) row.querySelector('.row-total').innerText = sub.toLocaleString('vi-VN') + ' đ';
            grand += sub;
        });
        document.getElementById('grandTotalDisplay').innerText = grand.toLocaleString('vi-VN') + ' đ';
    }

    // ---- WARRANTY DATE AUTO CALC ----
    function calcWarrantyEnd() {
        const startInput = document.querySelector('input[name="ngayBatDau"]');
        const thoiHanSelect = document.getElementById('thoiHanSelect');
        const endInput = document.getElementById('ngayKetThucBH');
        if (!startInput || !thoiHanSelect || !endInput) return;
        const start = new Date(startInput.value);
        if (isNaN(start)) return;
        const months = parseInt(thoiHanSelect.value);
        if (!months) return;
        start.setMonth(start.getMonth() + months);
        endInput.value = start.toISOString().split('T')[0];
    }
    
    // ---- TÍNH NGÀY KẾT THÚC BẢO HÀNH (CHO MODAL CẤP MỚI) ----
    function calcWarrantyEndAdd() {
        const startInput = document.querySelector('#addBHModal input[name="ngayBatDau"]');
        const thoiHanSelect = document.getElementById('thoiHanSelectAdd');
        const endInput = document.getElementById('ngayKetThucBHAdd');
        if (!startInput || !thoiHanSelect || !endInput) return;
        const start = new Date(startInput.value);
        if (isNaN(start.getTime())) return;
        let months = parseInt(thoiHanSelect.value);
        if (isNaN(months)) return;
        const end = new Date(start);
        end.setMonth(end.getMonth() + months);
        endInput.value = end.toISOString().split('T')[0];
    }

    // ---- PRINT TICKET ----
    function printTicket(areaId) {
        const content = document.getElementById(areaId).innerHTML;
        const w = window.open('', '', 'width=800,height=600');
        w.document.write('<html><head><title>In phiếu QA Tech</title>');
        w.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
        w.document.write('<style>body{font-family:Arial,sans-serif;padding:20px;font-size:13px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;}th{background:#f5f5f5;}</style>');
        w.document.write('</head><body>' + content + '</body></html>');
        w.document.close();
        w.focus();
        setTimeout(() => w.print(), 500);
    }

    // ---- BÁO GIÁ CHI TIẾT (PHIẾU SỬA MỚI) ----
    function addBaoGiaItem() {
        const tbody = document.getElementById('baoGiaItemsBody');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select name="loaiHang[]" class="form-select form-select-sm">
                    <option value="Linh kiện">Linh kiện</option>
                    <option value="Công sửa">Công sửa</option>
                    <option value="Phụ kiện">Phụ kiện</option>
                    <option value="Khác">Khác</option>
                </select>
            </td>
            <td><input type="text" name="tenHang[]" class="form-control form-control-sm" placeholder="VD: Pin Dell XPS"></td>
            <td><input type="number" name="soLuongBG[]" class="form-control form-control-sm bg-qty" value="1" min="1" oninput="calcBaoGiaTotal()"></td>
            <td><input type="number" name="donGiaBG[]" class="form-control form-control-sm bg-price" value="0" min="0" oninput="calcBaoGiaTotal()"></td>
            <td class="bg-total fw-bold text-success align-middle">0 đ</td>
            <td><input type="text" name="baoHanhBG[]" class="form-control form-control-sm" placeholder="12 tháng" style="width:70px;"></td>
            <td class="text-center"><button type="button" class="btn-qa-icon danger btn-sm" onclick="removeBaoGiaRow(this)"><i class="fas fa-times"></i></button></td>
        `;
        tbody.appendChild(tr);
    }
    function removeBaoGiaRow(btn) { btn.closest('tr').remove(); calcBaoGiaTotal(); }
    function calcBaoGiaTotal() {
        let grand = 0;
        document.querySelectorAll('#baoGiaItemsBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.bg-qty')?.value) || 0;
            const price = parseFloat(row.querySelector('.bg-price')?.value) || 0;
            const sub = qty * price;
            const totalCell = row.querySelector('.bg-total');
            if (totalCell) totalCell.innerText = sub.toLocaleString('vi-VN') + ' đ';
            grand += sub;
        });
        document.getElementById('baoGiaGrandTotal').innerText = grand.toLocaleString('vi-VN') + ' đ';
        document.getElementById('chiPhiTongHidden').value = grand;
    }

    // ---- BÁO GIÁ CHI TIẾT (CHO MODAL SỬA PHIẾU) ----
    function addBaoGiaItemEdit(maPhieu) {
        const tbody = document.getElementById('baoGiaItemsBodyEdit_' + maPhieu);
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select name="loaiHang_edit[]" class="form-select form-select-sm">
                    <option value="Linh kiện">Linh kiện</option>
                    <option value="Công sửa">Công sửa</option>
                    <option value="Phụ kiện">Phụ kiện</option>
                    <option value="Khác">Khác</option>
                </select>
            </td>
            <td><input type="text" name="tenHang_edit[]" class="form-control form-control-sm" placeholder="VD: Pin Dell XPS"></td>
            <td><input type="number" name="soLuongBG_edit[]" class="form-control form-control-sm bg-qty-edit" value="1" min="1" oninput="calcBaoGiaTotalEdit(${maPhieu})"></td>
            <td><input type="number" name="donGiaBG_edit[]" class="form-control form-control-sm bg-price-edit" value="0" min="0" oninput="calcBaoGiaTotalEdit(${maPhieu})"></td>
            <td class="bg-total-edit fw-bold text-success align-middle">0 đ</td>
            <td><input type="text" name="baoHanhBG_edit[]" class="form-control form-control-sm" placeholder="12 tháng" style="width:70px;"></td>
            <td class="text-center">
                <input type="hidden" name="maCTBG_edit[]" value="new_${Date.now()}_${Math.random()}">
                <button type="button" class="btn-qa-icon danger btn-sm" onclick="removeBaoGiaRowEdit(this, ${maPhieu})"><i class="fas fa-times"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    }
    function removeBaoGiaRowEdit(btn, maPhieu) { btn.closest('tr').remove(); calcBaoGiaTotalEdit(maPhieu); }
    function calcBaoGiaTotalEdit(maPhieu) {
        let grand = 0;
        const tbody = document.getElementById('baoGiaItemsBodyEdit_' + maPhieu);
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach(row => {
            const qty = parseFloat(row.querySelector('.bg-qty-edit')?.value) || 0;
            const price = parseFloat(row.querySelector('.bg-price-edit')?.value) || 0;
            const sub = qty * price;
            const totalCell = row.querySelector('.bg-total-edit');
            if (totalCell) totalCell.innerText = sub.toLocaleString('vi-VN') + ' đ';
            grand += sub;
        });
        const grandSpan = document.getElementById('baoGiaGrandTotalEdit_' + maPhieu);
        const hiddenInput = document.getElementById('chiPhiTongHiddenEdit_' + maPhieu);
        if (grandSpan) grandSpan.innerText = grand.toLocaleString('vi-VN') + ' đ';
        if (hiddenInput) hiddenInput.value = grand;
    }

    // Khi modal sửa phiếu mở ra, tính lại tổng tiền
    document.querySelectorAll('[id^="editPS_"]').forEach(modal => {
        modal.addEventListener('shown.bs.modal', function() {
            const id = this.id.replace('editPS_', '');
            if (id && !isNaN(id)) {
                calcBaoGiaTotalEdit(parseInt(id));
            }
        });
    });

    // ---- LƯU PDF (Print to PDF) ----
    function saveAsPDF(maPhieu) {
        var content = document.getElementById('printPSArea_' + maPhieu).innerHTML;
        var win = window.open('', '_blank');
        var html = '<!DOCTYPE html><html><head><meta charset="UTF-8">'
            + '<title>Phieu Sua Chua #SC-' + maPhieu + '</title>'
            + '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">'
            + '<style>'
            + 'body{padding:30px;font-family:Arial,sans-serif;font-size:14px;}'
            + '.info-table{width:100%;border-collapse:collapse;margin-bottom:20px;}'
            + '.info-table td{border:1px solid #ddd;padding:8px;vertical-align:top;}'
            + '.info-table td.label{width:20%;font-weight:bold;background:#f5f5f5;}'
            + '.product-table{width:100%;border-collapse:collapse;margin-bottom:20px;}'
            + '.product-table th{background:#f5f5f5;border:1px solid #ddd;padding:8px;text-align:center;font-weight:bold;}'
            + '.product-table td{border:1px solid #ddd;padding:8px;}'
            + '.text-end{text-align:right;}.text-center{text-align:center;}.fw-bold{font-weight:bold;}'
            + '.status-badge{display:inline-block;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold;color:white;}'
            + '.status-processing{background:#17a2b8;}.status-done{background:#28a745;}'
            + '.status-waiting{background:#ffc107;color:#333;}.status-pending{background:#6c757d;}'
            + 'hr{margin:15px 0;}@media print{body{padding:0;}}'
            + '</style></head><body>'
            + content
            + '<scr' + 'ipt>window.onload=function(){setTimeout(function(){window.print();},500);}<\/scr' + 'ipt>'
            + '</body></html>';
        win.document.write(html);
        win.document.close();
    }
    
    // Tạo wrapper cho từng phiếu
    <?php
    $ps_reset = $phieu_sua;
    if ($phieu_sua->num_rows > 0):
        $phieu_sua->data_seek(0);
        while ($ps = $phieu_sua->fetch_assoc()):
    ?>
    function saveAsPDF_<?= $ps['maPhieu'] ?>() {
        saveAsPDF(<?= $ps['maPhieu'] ?>);
    }
    <?php 
        endwhile;
    endif;
    ?>

    // ---- HIỂN THỊ MODAL UPLOAD ẢNH ----
    function showUploadModal(maPhieu) {
        document.getElementById('uploadMaPhieu').value = maPhieu;
        document.getElementById('formUploadImage').reset();
        document.getElementById('imagePreview').style.display = 'none';
        new bootstrap.Modal(document.getElementById('uploadImageModal')).show();
    }
    
    // ---- XEM TRƯỚC ẢNH TRƯỚC KHI UPLOAD ----
    document.querySelector('input[name="fileAnh"]')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                const preview = document.getElementById('imagePreview');
                const img = document.getElementById('previewImg');
                img.src = ev.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
    
    // ---- XEM ẢNH LỚN ----
    function showImageModal(src, caption) {
        document.getElementById('viewImage').src = src;
        document.getElementById('imageCaption').innerHTML = caption || 'Không có mô tả';
        new bootstrap.Modal(document.getElementById('imageViewModal')).show();
    }
    
    // ---- XÓA ẢNH ----
    function deleteImage(maPhieu, maAnh) {
        Swal.fire({
            title: 'Xóa ảnh?',
            text: 'Hành động này không thể hoàn tác!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Xóa ngay',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'chi_tiet_khach_hang.php?id=<?= $maKH ?>&xoa_anh=' + maAnh + '&maPhieu=' + maPhieu;
            }
        });
    }

    // ---- LICH SU SUB-TAB SWITCHING ----
    function switchLsTab(tabId, btn) {
        document.querySelectorAll('.ls-tab-pane').forEach(function(p) { p.classList.remove('active'); });
        document.querySelectorAll('.ls-tab-btn').forEach(function(b) { b.classList.remove('active'); });
        var pane = document.getElementById('ls-' + tabId);
        if (pane) pane.classList.add('active');
        if (btn) btn.classList.add('active');
    }

    // ---- IN LICH SU KHACH HANG ----
    function printLichSu() {
        var tenKH = <?= json_encode($khach_hang['tenKH']) ?>;
        var sdt   = <?= json_encode($khach_hang['soDienThoai'] ?? '') ?>;
        var email = <?= json_encode($khach_hang['email'] ?? '') ?>;
        var ngayIn = new Date().toLocaleDateString('vi-VN');

        function tableHtml(tableId) {
            var tbl = document.getElementById(tableId);
            if (!tbl) return '<p><i>Không có dữ liệu.</i></p>';
            return '<table border="1" cellpadding="7" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:12px;">' + tbl.innerHTML + '</table>';
        }

        var content = '\
            <div style="text-align:center;margin-bottom:20px;">\
                <h2 style="color:#059669;margin:0;">QA TECH</h2>\
                <h3 style="margin:6px 0 2px;">HỒ SƠ LỊCH SỬ KHÁCH HÀNG</h3>\
                <p style="margin:0;color:#64748b;">Ngày in: ' + ngayIn + '</p>\
            </div>\
            <table style="width:100%;margin-bottom:18px;font-size:13px;">\
                <tr><td><b>Khách hàng:</b> ' + tenKH + '</td><td><b>SĐT:</b> ' + (sdt||'—') + '</td><td><b>Email:</b> ' + (email||'—') + '</td></tr>\
            </table>\
            <h4 style="background:#f0fdf4;padding:8px 12px;border-left:4px solid #059669;margin:18px 0 8px;">1. Nhật Ký Giao Tiếp</h4>' + tableHtml('tblNhatKy') +
            '<h4 style="background:#fffbeb;padding:8px 12px;border-left:4px solid #f59e0b;margin:18px 0 8px;">2. Đơn Hàng</h4>' + tableHtml('tblDonHang') +
            '<h4 style="background:#fff7ed;padding:8px 12px;border-left:4px solid #f97316;margin:18px 0 8px;">3. Phiếu Sửa Chữa</h4>' + tableHtml('tblSuaChua') +
            '<h4 style="background:#eff6ff;padding:8px 12px;border-left:4px solid #3b82f6;margin:18px 0 8px;">4. Bảo Hành</h4>' + tableHtml('tblBaoHanh');

        var w = window.open('', '_blank', 'width=1000,height=700');
        w.document.write('<html><head><meta charset="UTF-8"><title>Ho So ' + tenKH + '</title>');
        w.document.write('<style>body{font-family:Arial,sans-serif;padding:30px;color:#1e293b;}th{background:#f1f5f9;text-align:left;}tr:nth-child(even){background:#f8fafc;}@media print{body{padding:15px;}}</style>');
        w.document.write('</head><body>' + content);
        w.document.write('<script>window.onload=function(){setTimeout(function(){window.print();},400);}<\/script>');
        w.document.write('</body></html>');
        w.document.close();
    }

    // ---- XUAT EXCEL LICH SU KHACH HANG ----
    function exportExcelLichSu() {
        var tenKH = <?= json_encode($khach_hang['tenKH']) ?>;

        function tableToArr(tableId) {
            var tbl = document.getElementById(tableId);
            if (!tbl) return [[]];
            var rows = [];
            tbl.querySelectorAll('tr').forEach(function(tr) {
                var row = [];
                tr.querySelectorAll('th, td').forEach(function(cell) {
                    row.push(cell.innerText.trim());
                });
                rows.push(row);
            });
            return rows;
        }

        var wb = XLSX.utils.book_new();

        // Sheet 1: Thong tin chung
        var infoData = [
            ['HO SO LICH SU KHACH HANG - QA TECH'],
            [],
            ['Ten khach hang', <?= json_encode($khach_hang['tenKH']) ?>],
            ['So dien thoai',  <?= json_encode($khach_hang['soDienThoai'] ?? '') ?>],
            ['Email',          <?= json_encode($khach_hang['email'] ?? '') ?>],
            ['Dia chi',        <?= json_encode($khach_hang['diaChi'] ?? '') ?>],
            ['Loai khach',     <?= json_encode($khach_hang['loaiKhachHang'] ?? '') ?>],
            ['Ngay xuat',      new Date().toLocaleDateString('vi-VN')],
        ];
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(infoData), 'Thong Tin KH');

        // Sheet 2: Nhat ky
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(tableToArr('tblNhatKy')), 'Nhat Ky Giao Tiep');

        // Sheet 3: Don hang
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(tableToArr('tblDonHang')), 'Don Hang');

        // Sheet 4: Sua chua
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(tableToArr('tblSuaChua')), 'Sua Chua');

        // Sheet 5: Bao hanh
        XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(tableToArr('tblBaoHanh')), 'Bao Hanh');

        var filename = 'LichSu_' + tenKH.replace(/\s+/g,'_') + '_' + new Date().toISOString().slice(0,10) + '.xlsx';
        XLSX.writeFile(wb, filename);
    }

    document.getElementById('fileInput')?.addEventListener('change', function(e) {
        const container = document.getElementById('imagePreviewContainer');
        container.innerHTML = '';
        Array.from(e.target.files).forEach(file => {
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = ev => {
                    const img = document.createElement('img');
                    img.src = ev.target.result;
                    Object.assign(img.style, { height:'90px', width:'90px', objectFit:'cover', borderRadius:'8px', border:'2px solid #fff', boxShadow:'0 2px 8px rgba(0,0,0,.12)' });
                    container.appendChild(img);
                };
                reader.readAsDataURL(file);
            } else {
                const div = document.createElement('div');
                div.innerHTML = `<div style="height:90px;width:90px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:white;border-radius:8px;border:1px solid #ddd;font-size:10px;text-align:center;padding:8px;gap:4px;"><i class="fas fa-file-alt" style="font-size:22px;color:#64748b;"></i>${file.name}</div>`;
                container.appendChild(div);
            }
        });
        if (e.target.files.length === 0) {
            container.innerHTML = '<span class="text-muted w-100 text-center pt-3"><i class="fas fa-images fa-2x mb-2 d-block opacity-25"></i>Xem trước file sẽ hiển thị tại đây</span>';
        }
    });
</script>

</body>
</html>