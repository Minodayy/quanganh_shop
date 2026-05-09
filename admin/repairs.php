<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Cập nhật trạng thái sửa chữa
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $req_id = $_POST['request_id'];
    $new_status = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE repair_requests SET status='$new_status' WHERE id=$req_id");
    header("Location: repairs.php");
    exit();
}

// Xóa yêu cầu
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $conn->query("DELETE FROM repair_requests WHERE id = $del_id");
    header("Location: repairs.php"); 
    exit();
}

// Lấy danh sách yêu cầu
$sql = "SELECT * FROM repair_requests ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý sửa chữa - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root { --sidebar-bg: #1e293b; --sidebar-hover: #334155; --main-bg: #f3f4f6; --primary-color: #0b8a2e; --text-dark: #333; --text-light: #f8fafc; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; display: flex; height: 100vh; background-color: var(--main-bg); overflow: hidden; }
        
        .sidebar { width: 250px; background-color: var(--sidebar-bg); color: var(--text-light); display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 20px; font-weight: bold; color: #4ade80;}
        .sidebar-menu { list-style: none; padding: 0; margin: 0; overflow-y: auto; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 15px 20px; color: #cbd5e1; text-decoration: none; font-size: 15px;}
        .sidebar-menu li a i { width: 25px; font-size: 18px; }
        .sidebar-menu li a:hover, .sidebar-menu li.active a { background-color: var(--sidebar-hover); color: white; border-left: 4px solid var(--primary-color); }
        
        .main-wrapper { flex-grow: 1; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { background-color: white; height: 60px; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .content { padding: 20px; flex-grow: 1; overflow-y: auto; }
        .card { background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 12px; text-align: left; }
        th { background-color: #f8fafc; color: #475569; }
        
        .badge { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; }
        .badge-pending { background: #fef08a; color: #854d0e; }
        .badge-processing { background: #bfdbfe; color: #1e40af; }
        .badge-done { background: #bbf7d0; color: #166534; }
        .badge-canceled { background: #fecaca; color: #991b1b; }
        
        .status-form { display: flex; gap: 5px; }
        .status-select { padding: 5px; border: 1px solid #ccc; border-radius: 4px; outline: none;}
        .btn-update { background: var(--primary-color); color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header"><i class="fas fa-microchip"></i> QA TECH</div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fas fa-box"></i> Quản lý sản phẩm</a></li>
            <li class="active"><a href="repairs.php"><i class="fas fa-tools"></i> Yêu cầu bảo hành</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> Xem trang Web</a></li>
        </ul>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div style="font-weight: bold;"><i class="fas fa-bars"></i></div>
            <div>Admin Dashboard</div>
        </header>

        <main class="content">
            <h2 style="margin-top:0;">Danh sách yêu cầu Bảo Hành / Sửa Chữa</h2>
            
            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Ngày gửi</th>
                            <th>Khách hàng</th>
                            <th>Thiết bị</th>
                            <th>Tình trạng lỗi</th>
                            <th>Trạng thái</th>
                            <th>Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): 
                                $badge_class = 'badge-pending';
                                if($row['status'] == 'Đang sửa') $badge_class = 'badge-processing';
                                if($row['status'] == 'Đã xong') $badge_class = 'badge-done';
                                if($row['status'] == 'Đã hủy') $badge_class = 'badge-canceled';
                            ?>
                            <tr>
                                <td style="color: #666; font-size:13px;"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo $row['customer_name']; ?></strong><br>
                                    <span style="color:#0b8a2e;"><i class="fas fa-phone"></i> <?php echo $row['customer_phone']; ?></span>
                                </td>
                                <td><strong><?php echo $row['device_name']; ?></strong></td>
                                <td style="max-width: 200px; color:#555;"><?php echo $row['issue_description']; ?></td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo $row['status']; ?></span></td>
                                <td>
                                    <form method="POST" action="repairs.php" class="status-form">
                                        <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                                        <select name="status" class="status-select">
                                            <option value="Chờ xử lý" <?php if($row['status']=='Chờ xử lý') echo 'selected'; ?>>Chờ xử lý</option>
                                            <option value="Đang sửa" <?php if($row['status']=='Đang sửa') echo 'selected'; ?>>Đang sửa</option>
                                            <option value="Đã xong" <?php if($row['status']=='Đã xong') echo 'selected'; ?>>Đã xong</option>
                                            <option value="Đã hủy" <?php if($row['status']=='Đã hủy') echo 'selected'; ?>>Đã hủy</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn-update"><i class="fas fa-check"></i></button>
                                        <a href="repairs.php?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Xóa yêu cầu này?');" style="color: #ef4444; padding: 5px 10px;"><i class="fas fa-trash"></i></a>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; padding:20px;">Chưa có yêu cầu sửa chữa nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>