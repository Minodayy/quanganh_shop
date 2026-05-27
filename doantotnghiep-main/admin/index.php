<?php
session_start();
require_once '../db.php'; // Quay lại thư mục gốc để kết nối DB

// Kiểm tra quyền truy cập (Chỉ Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Lấy thông tin thống kê nhanh cho Dashboard
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM customer_orders")->fetch_assoc()['count'];
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$recent_orders = $conn->query("SELECT * FROM customer_orders ORDER BY id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Trị Hệ Thống - Quang Anh Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0b8a2e;
            --sidebar-bg: #1e293b;
            --main-bg: #f8fafc;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--main-bg); }
        
        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            background: var(--sidebar-bg);
            color: white;
            transition: all 0.3s;
            z-index: 1000;
        }
        .sidebar-header { padding: 20px; text-align: center; background: rgba(0,0,0,0.1); }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 12px 25px;
            display: flex;
            align-items: center;
            border-left: 4px solid transparent;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.05);
            border-left-color: var(--primary-color);
        }
        .sidebar .nav-link i { width: 25px; font-size: 1.1rem; }

        /* Main Content */
        .main-content { margin-left: 260px; padding: 0; min-height: 100vh; }
        .top-navbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        /* Dashboard Cards */
        .stat-card {
            border: none;
            border-radius: 12px;
            padding: 25px;
            transition: transform 0.3s;
            background: white;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        .stat-card:hover { transform: translateY(-5px); }
        .icon-shape {
            width: 48px;
            height: 48px;
            background: #eef2ff;
            color: var(--primary-color);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            border: none;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h4 class="fw-bold mb-0 text-white">QA TECH <span class="text-success">ADMIN</span></h4>
    </div>
    <div class="py-4">
        <nav class="nav flex-column">
            <a class="nav-link active" href="index.php"><i class="fas fa-chart-pie"></i> Tổng quan</a>
            <a class="nav-link" href="users.php"><i class="fas fa-user-shield"></i> Phân quyền</a>
            <a class="nav-link" href="promotions.php"><i class="fas fa-percentage"></i> Khuyến mãi</a>
            <a class="nav-link" href="advertising.php"><i class="fas fa-ad"></i> Nội dung quảng bá</a>
            <a class="nav-link" href="quan_ly_khach_hang.php"><i class="fas fa-users"></i> Quản lý khách hàng</a>
            <a class="nav-link" href="system_logs.php"><i class="fas fa-clipboard-list"></i> Nhật ký hoạt động của hệ thống</a>
            <hr class="mx-3 bg-secondary">
            <a class="nav-link text-danger" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </nav>
    </div>
</div>

<div class="main-content">
    <div class="top-navbar d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Quang Anh xin chào!</h5>
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown">
                <img src="https://ui-avatars.com/api/?name=Admin&background=0b8a2e&color=fff" class="rounded-circle me-2" width="35">
                <span><?php echo $_SESSION['fullname'] ?? 'Quản trị viên'; ?></span>
            </a
            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li><a class="dropdown-item" href="#"><i class="fas fa-user-circle me-2"></i> Hồ sơ</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Đăng xuất</a></li>
            </ul>
        </div>
    </div>

    <div class="p-4">
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center">
                    <div class="icon-shape me-3 bg-success-subtle">
                        <i class="fas fa-users text-success"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?php echo $total_users; ?></h3>
                        <p class="text-muted mb-0">Người dùng hệ thống</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center">
                    <div class="icon-shape me-3 bg-primary-subtle">
                        <i class="fas fa-box text-primary"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?php echo $total_products; ?></h3>
                        <p class="text-muted mb-0">Sản phẩm hiện có</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center">
                    <div class="icon-shape me-3 bg-warning-subtle">
                        <i class="fas fa-shopping-cart text-warning"></i>
                    </div>
                    <div>
                        <h3 class="mb-0 fw-bold"><?php echo $total_orders; ?></h3>
                        <p class="text-muted mb-0">Tổng số đơn hàng</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card table-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Theo dõi hoạt động: Đơn hàng mới nhất</h5>
                        <a href="customers.php" class="btn btn-sm btn-outline-success">Xem tất cả</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>SĐT</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                    <th class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recent_orders->num_rows > 0): ?>
                                    <?php while($row = $recent_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#QA-<?php echo $row['id']; ?></td>
                                        <td class="fw-bold"><?php echo $row['customer_name']; ?></td>
                                        <td><?php echo $row['phone']; ?></td>
                                        <td>
                                            <?php 
                                                $status = $row['status'];
                                                $class = "bg-info";
                                                if($status == 'Đã hoàn thành') $class = "bg-success";
                                                if($status == 'Đã hủy') $class = "bg-danger";
                                                echo "<span class='badge $class'>$status</span>";
                                            ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($row['order_date'])); ?></td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-light border"><i class="fas fa-eye text-primary"></i></button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center">Chưa có dữ liệu</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>