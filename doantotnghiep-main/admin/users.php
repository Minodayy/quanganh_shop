<?php
session_start();
require_once '../db.php';

// Nạp thủ công PHPMailer
require 'phpmailer/Exception.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit();
}

// --- XỬ LÝ KHÓA / MỞ KHÓA TÀI KHOẢN ---
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $current_status = (int)$_GET['current'];
    $new_status = ($current_status == 1) ? 0 : 1;
    $conn->query("UPDATE users SET status = $new_status WHERE id = $id");
    header("Location: users.php"); exit();
}

// Logic trong trang quản lý của Admin
if (isset($_POST['create_user_by_admin'])) {
    $email = $_POST['email'];
    $fullname = $_POST['fullname'];
    $raw_password = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 8);
    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (email, password, full_name, role) VALUES ('$email', '$hashed_password', '$fullname', 'customer')";
    if ($conn->query($sql)) {
        $subject = "Tài khoản Quang Anh Tech của bạn";
        $msg = "Chào $fullname, Admin đã tạo tài khoản cho bạn.<br>Mật khẩu: <b>$raw_password</b>";
        sendQuangAnhMail($email, $subject, $msg);
    }
}

// KHỞI TẠO BIẾN ĐỂ TRÁNH LỖI UNDEFINED
$msg = "";
$msg_type = "info"; 

// 1. XỬ LÝ THÊM TÀI KHOẢN
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    $u_name = $conn->real_escape_string($_POST['u_name']);
    $u_email = $conn->real_escape_string($_POST['u_email']);
    $u_role = $conn->real_escape_string($_POST['u_role']);
    $u_raw_pass = $_POST['u_pass'];
    $u_pass = password_hash($u_raw_pass, PASSWORD_DEFAULT);

    $check = $conn->query("SELECT id FROM users WHERE email = '$u_email'");
    if ($check->num_rows > 0) {
        $msg = "Lỗi: Email này đã tồn tại!";
        $msg_type = "danger";
    } else {
        $sql = "INSERT INTO users (username, email, role, password, status, created_at) VALUES ('$u_name', '$u_email', '$u_role', '$u_pass', 1, NOW())";
        if ($conn->query($sql)) {
            $msg = "Thành công: Đã tạo tài khoản và gửi email thông báo. Hãy kiểm tra email để biết tài khoản và mật khẩu!";
            $msg_type = "success";
            
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'kimhoa0594@gmail.com'; 
                $mail->Password   = 'pnhivqspwshxexsq';      
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';
                $mail->setFrom('kimhoa0594@gmail.com', 'Quang Anh Tech');
                $mail->addAddress($u_email, $u_name);
                $mail->isHTML(true);
                $mail->Subject = "Thông báo cấp tài khoản hệ thống máy tính Quang Anh!";
                $mail->Body    = "<h3>Quang Anh xin chào $u_name,</h3><p>Tài khoản của bạn đã được tạo thành công.</p><p><b>Email:</b> $u_email<br><b>Mật khẩu:</b> $u_raw_pass</p>";
                $mail->send();
            } catch (Exception $e) {
                $msg = "Tài khoản đã tạo nhưng không thể gửi email.";
            }
        }
    }
}

// 2. XỬ LÝ CẬP NHẬT TÀI KHOẢN
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_user'])) {
    $u_id = (int)$_POST['u_id'];
    $u_name = $conn->real_escape_string($_POST['u_name']);
    $u_email = $conn->real_escape_string($_POST['u_email']);
    $u_role = $conn->real_escape_string($_POST['u_role']);
    $u_pass = $_POST['u_pass'];

    if (!empty($u_pass)) {
        $hashed_pass = password_hash($u_pass, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET username='$u_name', email='$u_email', role='$u_role', password='$hashed_pass' WHERE id=$u_id";
    } else {
        $sql = "UPDATE users SET username='$u_name', email='$u_email', role='$u_role' WHERE id=$u_id";
    }

    if ($conn->query($sql)) {
        $msg = "Cập nhật tài khoản #$u_id thành công!";
        $msg_type = "success";
    }
}

// 3. XỬ LÝ XÓA TÀI KHOẢN
if (isset($_GET['del'])) {
    $del_id = (int)$_GET['del'];
    if ($conn->query("DELETE FROM users WHERE id = $del_id")) {
        header("Location: users.php?msg=deleted");
        exit();
    }
}
if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'){
    $msg = "Đã xóa tài khoản thành công!";
    $msg_type = "success";
}

// 4. LẤY SỐ LIỆU THỐNG KÊ
$stats = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$count_data = ['admin'=>0, 'staff'=>0, 'technician'=>0, 'customer'=>0];
while($s = $stats->fetch_assoc()) { $count_data[$s['role']] = $s['count']; }
$total_users = array_sum($count_data);

// 5. TRUY VẤN
$tab = $_GET['tab'] ?? 'all';
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$date_f = isset($_GET['date_f']) ? $conn->real_escape_string($_GET['date_f']) : '';

$where = " WHERE 1=1 ";
if ($tab != 'all') { $where .= " AND role='$tab' "; }
if (!empty($search)) { $where .= " AND (username LIKE '%$search%' OR email LIKE '%$search%') "; }
if (!empty($date_f)) { $where .= " AND DATE(created_at) = '$date_f' "; }

$users = $conn->query("SELECT *, (created_at >= NOW() - INTERVAL 1 DAY) as is_new FROM users $where ORDER BY is_new DESC, id DESC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản trị viên - QA Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --primary: #0b8a2e; --secondary: #64748b; --dark: #0f172a; --light-bg: #f1f5f9; }
        body { background-color: var(--light-bg); font-family: 'Inter', sans-serif; color: var(--dark); }
        .sidebar { width: 260px; height: 100vh; position: fixed; background: var(--dark); color: white; padding-top: 20px; z-index: 100; }
        .sidebar .nav-link { color: #94a3b8; padding: 12px 25px; margin: 4px 15px; border-radius: 8px; font-weight: 500; text-decoration: none; display: block; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar .nav-link.active { background: var(--primary); }
        .main-content { margin-left: 260px; padding: 40px; }
        .stat-card { background: white; border: none; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .table-container { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .search-wrapper { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 5px 15px; }
        .search-input { border: none; background: transparent; padding: 8px 10px; font-size: 14px; width: 100%; outline: none; }
        .btn-filter { background: var(--primary); color: white; border-radius: 12px; padding: 10px 20px; border: none; font-weight: 600; }
        .role-badge { padding: 6px 12px; border-radius: 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-admin { background: #fee2e2; color: #ef4444; }
        .badge-staff { background: #e0f2fe; color: #0ea5e9; }
        .badge-technician { background: #fef3c7; color: #d97706; }
        .badge-customer { background: #f1f5f9; color: #64748b; }
        .new-indicator { width: 8px; height: 8px; background: #ef4444; border-radius: 50%; display: inline-block; margin-right: 5px; }
        
        /* CSS bổ sung cho Modal xem chi tiết */
        .view-label { font-size: 12px; font-weight: 700; color: var(--secondary); text-transform: uppercase; margin-bottom: 2px; }
        .view-value { font-size: 15px; font-weight: 500; color: var(--dark); margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="px-4 mb-4 text-center"><h4 class="fw-bold mb-0 text-white">QA TECH <span class="text-success">ADMIN</span></h4></div>
    <nav class="nav flex-column">
        <a class="nav-link" href="index.php"><i class="fas fa-th-large me-2"></i>Tổng quan</a>
        <a class="nav-link active" href="users.php"><i class="fas fa-user-lock me-2"></i> Phân quyền</a>
        <a class="nav-link text-danger mt-5" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Đăng xuất</a>
    </nav>
</div>

<div class="main-content">
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold mb-0">Quản lý Nhân sự</h2>
            <p class="text-secondary small">Tra cứu và điều chỉnh quyền hạn người dùng.</p>
        </div>
        <button class="btn btn-primary px-4 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus-circle me-2"></i>Thêm tài khoản
        </button>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3"><div class="stat-card d-flex align-items-center"><div class="stat-icon bg-primary bg-opacity-10 text-primary p-3 rounded me-3"><i class="fas fa-users"></i></div><div><small class="text-secondary">Tổng số</small><h4 class="mb-0 fw-bold"><?php echo $total_users; ?></h4></div></div></div>
        <div class="col-md-3"><div class="stat-card d-flex align-items-center"><div class="stat-icon bg-info bg-opacity-10 text-info p-3 rounded me-3"><i class="fas fa-user-tie"></i></div><div><small class="text-secondary">Quản trị viên (Admin)</small><h4 class="mb-0 fw-bold"><?php echo $count_data['admin']; ?></h4></div></div></div>
        <div class="col-md-3"><div class="stat-card d-flex align-items-center"><div class="stat-icon bg-info bg-opacity-10 text-info p-3 rounded me-3"><i class="fas fa-user-tie"></i></div><div><small class="text-secondary">Nhân viên</small><h4 class="mb-0 fw-bold"><?php echo $count_data['staff']; ?></h4></div></div></div>
        <div class="col-md-3"><div class="stat-card d-flex align-items-center"><div class="stat-icon bg-warning bg-opacity-10 text-warning p-3 rounded me-3"><i class="fas fa-tools"></i></div><div><small class="text-secondary">Kỹ thuật</small><h4 class="mb-0 fw-bold"><?php echo $count_data['technician']; ?></h4></div></div></div>
        <div class="col-md-3"><div class="stat-card d-flex align-items-center"><div class="stat-icon bg-danger bg-opacity-10 text-danger p-3 rounded me-3"><i class="fas fa-user-tag"></i></div><div><small class="text-secondary">Khách hàng</small><h4 class="mb-0 fw-bold"><?php echo $count_data['customer']; ?></h4></div></div></div>
    </div>

    <div class="table-container">
        <div class="row g-3 mb-4">
            <div class="col-xl-5">
                <ul class="nav nav-pills bg-light p-1 rounded-3">
                    <li class="nav-item"><a class="nav-link <?php if($tab=='all') echo 'active'; ?>" href="?tab=all">Tất cả</a></li>
                    <li class="nav-item"><a class="nav-link <?php if($tab=='admin') echo 'active'; ?>" href="?tab=admin">Quản trị viên (Admin)</a></li>
                    <li class="nav-item"><a class="nav-link <?php if($tab=='staff') echo 'active'; ?>" href="?tab=staff">Nhân viên</a></li>
                    <li class="nav-item"><a class="nav-link <?php if($tab=='technician') echo 'active'; ?>" href="?tab=technician">Kỹ thuật viên</a></li>
                    <li class="nav-item"><a class="nav-link <?php if($tab=='customer') echo 'active'; ?>" href="?tab=customer">Khách hàng</a></li>
                </ul>
            </div>
            <div class="col-xl-7">
                <form method="GET" class="row gx-2 gy-0 align-items-center">
                    <input type="hidden" name="tab" value="<?php echo $tab; ?>">
                    <div class="col-md-5">
                        <div class="search-wrapper d-flex align-items-center">
                            <i class="fas fa-search text-secondary"></i>
                            <input type="text" id="live_search" name="search" class="search-input" placeholder="Gõ tìm kiếm..." autocomplete="off" value="<?php echo $search; ?>">
                        </div>
                    </div>
                    <div class="col-md-4"><input type="date" name="date_f" class="form-control border-0 bg-light py-2 rounded-3" value="<?php echo $date_f; ?>"></div>
                    <div class="col-md-3"><button type="submit" class="btn-filter w-100">Lọc</button></div>
                </form>
            </div>
        </div>

        <?php if(!empty($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show border-0 shadow-sm mb-4"><?php echo $msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr class="text-secondary" style="font-size: 12px;">
                        <th class="pb-3">NGƯỜI DÙNG</th>
                        <th class="pb-3">VAI TRÒ</th>
                        <th class="pb-3">NGÀY THAM GIA</th>
                        <th class="pb-3 text-end">THAO TÁC</th>
                    </tr>
                </thead>
                
                <tbody id="user_list">
                    <?php while($row = $users->fetch_assoc()): ?>
                    <tr <?php if(isset($row['status']) && $row['status'] == 0) echo 'style="opacity: 0.6; background: #f8f9fa;"'; ?>>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary me-3" style="width:40px; height:40px;"><?php echo strtoupper(substr($row['username'],0,1)); ?></div>
                                <div>
                                    <div class="fw-bold small"><?php if($row['is_new']) echo '<span class="new-indicator"></span>'; ?><?php echo $row['username']; ?></div>
                                    <div class="text-secondary" style="font-size:11px;"><?php echo $row['email']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="role-badge badge-<?php echo $row['role']; ?>"><?php echo $row['role']; ?></span></td>
                        <td class="text-secondary small"><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                        <td class="text-end">
                            
                            <button onclick='viewUser(<?php echo json_encode($row); ?>)' class="btn btn-sm btn-light border text-info me-1"><i class="fas fa-eye"></i> Xem</button>

                            <?php if($row['status'] == 1): ?>
                                <a href="?toggle_status=<?= $row['id'] ?>&current=1" class="btn btn-sm btn-light border text-success me-1"><i class="fas fa-check-circle"></i> Khóa</a>
                            <?php else: ?>
                                <a href="?toggle_status=<?= $row['id'] ?>&current=0" class="btn btn-sm btn-light border text-danger me-1"><i class="fas fa-ban"></i> Mở</a>
                            <?php endif; ?>
                            <button onclick='editUser(<?php echo json_encode($row); ?>)' class="btn btn-sm btn-light border me-1"><i class="fas fa-edit text-primary"></i> Sửa</button>
                            <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-sm btn-light border text-danger"><i class="fas fa-trash"></i> Xóa</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 20px;">
            <div class="modal-body p-4">
                <h4 class="fw-bold mb-4">Chi tiết tài khoản</h4>
                <div class="text-center mb-4">
                    <div id="v_avatar" class="mx-auto bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold mb-2" style="width: 70px; height: 70px; font-size: 28px;"></div>
                    <h5 class="fw-bold mb-0" id="v_username_title"></h5>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="view-label">Mã tài khoản</div>
                        <div class="view-value" id="v_id"></div>
                    </div>
                    <div class="col-6">
                        <div class="view-label">Vai trò</div>
                        <div id="v_role"></div>
                    </div>
                    <div class="col-12">
                        <div class="view-label">Địa chỉ Email</div>
                        <div class="view-value" id="v_email"></div>
                    </div>
                    <div class="col-6">
                        <div class="view-label">Ngày tham gia</div>
                        <div class="view-value" id="v_date"></div>
                    </div>
                    <div class="col-6">
                        <div class="view-label">Trạng thái</div>
                        <div id="v_status"></div>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="button" class="btn btn-light w-100 py-2" data-bs-dismiss="modal">Đóng cửa sổ</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" style="border-radius: 20px;">
            <div class="modal-body p-4">
                <h4 class="fw-bold mb-4">Thêm tài khoản mới</h4>
                <div class="mb-3">
                    <label class="small fw-bold">TÊN ĐĂNG NHẬP</label>
                    <input type="text" name="u_name" class="form-control bg-light border-0 py-2" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">EMAIL</label>
                    <input type="email" name="u_email" class="form-control bg-light border-0 py-2" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="small fw-bold">VAI TRÒ</label>
                        <select name="u_role" class="form-select bg-light border-0 py-2">
                            <option value="customer">Khách hàng</option>
                            <option value="staff">Nhân viên</option>
                            <option value="technician">Kỹ thuật</option>
                            <option value="admin">Quản trị viên</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="small fw-bold">MẬT KHẨU</label>
                        <input type="text" name="u_pass" class="form-control bg-light border-0 py-2" value="<?= substr(md5(time()),0,8) ?>" required>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-light w-50 py-2" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="add_user" class="btn btn-primary w-50 py-2">Tạo tài khoản</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" style="border-radius: 20px;">
            <div class="modal-body p-4">
                <h4 class="fw-bold mb-4">Chỉnh sửa tài khoản</h4>
                <input type="hidden" name="u_id" id="m_id">
                <div class="mb-3">
                    <label class="small fw-bold">HỌ TÊN</label>
                    <input type="text" name="u_name" id="m_name" class="form-control bg-light border-0 py-2" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold">EMAIL</label>
                    <input type="email" name="u_email" id="m_email" class="form-control bg-light border-0 py-2" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="small fw-bold">VAI TRÒ</label>
                        <select name="u_role" id="m_role" class="form-select bg-light border-0 py-2">
                            <option value="admin">Quản trị</option>
                            <option value="staff">Nhân viên</option>
                            <option value="technician">Kỹ thuật</option>
                            <option value="customer">Khách hàng</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="small fw-bold text-danger">MẬT KHẨU MỚI</label>
                        <input type="text" name="u_pass" class="form-control bg-light border-0 py-2" placeholder="Để trống nếu không đổi">
                    </div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="button" class="btn btn-light w-50 py-2" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" name="edit_user" class="btn btn-primary w-50 py-2">Lưu thay đổi</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Hàm xem chi tiết
    function viewUser(u) {
        document.getElementById('v_avatar').innerText = u.username.charAt(0).toUpperCase();
        document.getElementById('v_username_title').innerText = u.username;
        document.getElementById('v_id').innerText = "#" + u.id;
        document.getElementById('v_email').innerText = u.email;
        document.getElementById('v_date').innerText = u.created_at;
        
        // Vai trò badge
        document.getElementById('v_role').innerHTML = `<span class="role-badge badge-${u.role}">${u.role}</span>`;
        
        // Trạng thái badge
        let statusHtml = u.status == 1 
            ? '<span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Hoạt động</span>' 
            : '<span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill">Bị khóa</span>';
        document.getElementById('v_status').innerHTML = statusHtml;

        var myModal = new bootstrap.Modal(document.getElementById('viewModal'));
        myModal.show();
    }

    function editUser(u) {
        document.getElementById('m_id').value = u.id;
        document.getElementById('m_name').value = u.username;
        document.getElementById('m_email').value = u.email;
        document.getElementById('m_role').value = u.role;
        var myModal = new bootstrap.Modal(document.getElementById('editModal'));
        myModal.show();
    }

    function confirmDelete(userId) {
        Swal.fire({
            title: 'Bạn có chắc chắn?',
            text: "Dữ liệu người dùng này sẽ bị xóa vĩnh viễn!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Đúng, xóa nó!',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'users.php?del=' + userId;
            }
        })
    }

    $(document).ready(function(){
        $('#live_search').on('keyup', function(){
            let query = $(this).val();
            let tab = '<?php echo $tab; ?>';
            $.ajax({
                url: 'fetch_users.php',
                method: 'POST',
                data: {query: query, tab: tab},
                success: function(data){
                    $('#user_list').html(data);
                }
            });
        });
    });
</script>
</body>
</html>