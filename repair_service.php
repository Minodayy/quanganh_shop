<?php 
session_start();
require_once 'db.php';

$success_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_repair'])) {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NULL';
    $name = $conn->real_escape_string($_POST['customer_name']);
    $phone = $conn->real_escape_string($_POST['customer_phone']);
    $device = $conn->real_escape_string($_POST['device_name']);
    $issue = $conn->real_escape_string($_POST['issue_description']);

    $sql = "INSERT INTO repair_requests (user_id, customer_name, customer_phone, device_name, issue_description) 
            VALUES ($user_id, '$name', '$phone', '$device', '$issue')";
    
    if ($conn->query($sql)) {
        $success_msg = "Gửi yêu cầu thành công! Bộ phận kỹ thuật sẽ sớm liên hệ với bạn qua số điện thoại $phone.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Yêu cầu sửa chữa & Bảo hành - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 0; }
        .header { background: #0b8a2e; color: white; padding: 15px 20px; text-align: center; }
        .header a { color: white; text-decoration: none; font-weight: bold; font-size: 20px;}
        .container { max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #0b8a2e; margin-top: 0; text-align: center; border-bottom: 2px solid #eee; padding-bottom: 10px;}
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; font-size: 14px;}
        input[type="text"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: inherit;}
        input:focus, textarea:focus { outline: none; border-color: #0b8a2e; }
        .btn-submit { background: #0b8a2e; color: white; border: none; padding: 12px 20px; width: 100%; border-radius: 4px; font-weight: bold; font-size: 16px; cursor: pointer; transition: 0.2s;}
        .btn-submit:hover { background: #166534; }
        .alert-success { background: #dcfce7; color: #166534; padding: 15px; border-radius: 4px; border: 1px solid #bbf7d0; margin-bottom: 20px; text-align: center; font-weight: bold;}
    </style>
</head>
<body>
    <div class="header">
        <a href="index.php"><i class="fas fa-arrow-left"></i> QUAY LẠI TRANG CHỦ</a>
    </div>

    <div class="container">
        <h2><i class="fas fa-tools"></i> Đăng Ký Sửa Chữa / Bảo Hành</h2>
        <p style="text-align: center; color: #666; font-size: 14px; margin-bottom: 25px;">Vui lòng điền thông tin thiết bị gặp sự cố, kỹ thuật viên của Quang Anh Tech sẽ tiếp nhận và xử lý cho bạn.</p>
        
        <?php if($success_msg != ''): ?>
            <div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $success_msg; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Họ và tên của bạn:</label>
                <input type="text" name="customer_name" required value="<?php echo isset($_SESSION['full_name']) ? $_SESSION['full_name'] : ''; ?>">
            </div>
            <div class="form-group">
                <label>Số điện thoại liên hệ:</label>
                <input type="text" name="customer_phone" required>
            </div>
            <div class="form-group">
                <label>Tên / Mã thiết bị (VD: PC Intel Core i5, Laptop Dell...):</label>
                <input type="text" name="device_name" required>
            </div>
            <div class="form-group">
                <label>Mô tả chi tiết tình trạng lỗi:</label>
                <textarea name="issue_description" rows="4" required placeholder="Máy không lên nguồn, màn hình bị sọc, quạt kêu to..."></textarea>
            </div>
            <button type="submit" name="submit_repair" class="btn-submit"><i class="fas fa-paper-plane"></i> Gửi Yêu Cầu</button>
        </form>
    </div>
</body>
</html>