<?php
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $is_logged_in = false;

    // 1. Kiểm tra xem có phải ADMIN không
    $res_admin = $conn->query("SELECT * FROM admins WHERE username='$username'");
    if ($res_admin && $res_admin->num_rows > 0) {
        $admin = $res_admin->fetch_assoc();
        // Cho phép nhập mật khẩu thường (admin123) hoặc mật khẩu mã hóa
        if (password_verify($password, $admin['password']) || $password === $admin['password']) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['full_name'] = 'Admin';
            $_SESSION['role'] = 'admin'; // Quan trọng nhất: Cấp quyền Admin
            $is_logged_in = true;
        }
    }

    // 2. Nếu không phải Admin, kiểm tra xem có phải KHÁCH HÀNG không
    if (!$is_logged_in) {
        $res_user = $conn->query("SELECT * FROM users WHERE username='$username' OR email='$username'");
        if ($res_user && $res_user->num_rows > 0) {
            $user = $res_user->fetch_assoc();
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['username']; 
                $_SESSION['role'] = 'customer'; // Chỉ là Khách
                $is_logged_in = true;
            }
        }
    }

    // 3. Xử lý chuyển hướng
    if ($is_logged_in) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Sai tên đăng nhập hoặc mật khẩu!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3f4f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: white; width: 100%; max-width: 900px; display: flex; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        /* Cột bên trái (Chứa Logo) */
        .image-section { flex: 1; display: flex; justify-content: center; align-items: center; background: #e5e7eb; padding: 20px;}
        .image-section img { width: 100%; max-width: 350px; border-radius: 10px; }
        
        /* Cột bên phải (Chứa Form) */
        .form-section { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
        .company-name { text-align: center; font-size: 14px; font-weight: bold; color: #111; margin-bottom: 30px; text-transform: uppercase; }
        .form-title { font-size: 24px; font-weight: 700; margin-bottom: 5px; }
        .form-subtitle { color: #6b7280; font-size: 13px; margin-bottom: 25px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 8px; color: #374151; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; }
        .form-group input:focus { border-color: #047857; }
        
        /* Khối mật khẩu có con mắt */
        .password-container { position: relative; width: 100%; }
        .password-container input { padding-right: 40px; }
        .password-container i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6b7280; font-size: 16px; }
        .password-container i:hover { color: #047857; }

        .btn-submit { width: 100%; padding: 12px; background-color: #047857; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: bold; cursor: pointer; margin-top: 10px; transition: 0.2s;}
        .btn-submit:hover { background-color: #059669; }
        
        .footer-text { text-align: center; margin-top: 20px; font-size: 13px; color: #4b5563; }
        .footer-text a { color: #047857; text-decoration: none; font-weight: 600; }
        .alert-error { padding: 10px; background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 5px; margin-bottom: 15px; font-size: 13px; text-align: center;}
    </style>
</head>
<body>
<div class="container">
    <div class="image-section">
        <img src="QA1.jpg" alt="Logo Quang Anh Tech">
    </div>
    
    <div class="form-section">
        <div class="company-name">CÔNG TY TNHH THƯƠNG MẠI VÀ PHÁT TRIỂN<br>CÔNG NGHỆ QUANG ANH</div>
        <h2 class="form-title">Đăng nhập</h2>
        <p class="form-subtitle">Đăng nhập tài khoản của bạn để tiếp tục</p>

        <?php if(isset($error)) echo "<div class='alert-error'>$error</div>"; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label>Username / Email *</label>
                <input type="text" name="username" placeholder="" required autocomplete="off">
            </div>
            
            <div class="form-group">
                <label>Password *</label>
                <div class="password-container">
                    <input type="password" name="password" id="pwd" placeholder="" required autocomplete="new-password">
                    <i class="fas fa-eye" id="toggle-pwd"></i>
                </div>
            </div>

            <button type="submit" class="btn-submit">Đăng nhập</button>
        </form>

        <div class="footer-text">
            Chưa có tài khoản? <a href="register.php">Đăng ký</a>
        </div>
    </div>
</div>

<script>
    // JS điều khiển con mắt ẩn/hiện mật khẩu
    const pwdInput = document.getElementById('pwd');
    const toggleIcon = document.getElementById('toggle-pwd');

    toggleIcon.addEventListener('click', function () {
        if (pwdInput.type === 'password') {
            pwdInput.type = 'text';
            this.classList.remove('fa-eye');
            this.classList.add('fa-eye-slash'); // Mắt gạch chéo
        } else {
            pwdInput.type = 'password';
            this.classList.remove('fa-eye-slash');
            this.classList.add('fa-eye'); // Mắt thường
        }
    });
</script>
</body>
</html>