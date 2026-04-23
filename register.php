<?php
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check_user = $conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
    $check_admin = $conn->query("SELECT id FROM admins WHERE username='$username'");
    
    if (($check_user && $check_user->num_rows > 0) || ($check_admin && $check_admin->num_rows > 0)) {
        $error = "Tên đăng nhập hoặc Email này đã tồn tại!";
    } else {
        $sql = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')";
        if ($conn->query($sql) === TRUE) {
            echo "<script>alert('Đăng ký thành công! Chuyển tới Đăng nhập.'); window.location='login.php';</script>";
            exit();
        } else {
            $error = "Có lỗi xảy ra, vui lòng thử lại!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f3f4f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background-color: white; width: 100%; max-width: 900px; display: flex; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .image-section { flex: 1; display: flex; justify-content: center; align-items: center; background: #e5e7eb; padding: 20px;}
        .image-section img { width: 100%; max-width: 350px; border-radius: 10px; }
        .form-section { flex: 1; padding: 50px 40px; display: flex; flex-direction: column; justify-content: center; }
        .company-name { text-align: center; font-size: 14px; font-weight: bold; color: #111; margin-bottom: 30px; text-transform: uppercase; }
        .form-title { font-size: 24px; font-weight: 700; margin-bottom: 5px; }
        .form-subtitle { color: #6b7280; font-size: 13px; margin-bottom: 20px; }
        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 6px; color: #374151; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; }
        .form-group input:focus { border-color: #047857; }
        
        /* Cấu hình con mắt mật khẩu */
        .password-container { position: relative; width: 100%; }
        .password-container input { padding-right: 40px; }
        .password-container i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6b7280; font-size: 16px; }
        .password-container i:hover { color: #047857; }

        .btn-submit { width: 100%; padding: 12px; background-color: #047857; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: bold; cursor: pointer; margin-top: 5px; }
        .btn-submit:hover { background-color: #059669; }
        .footer-text { text-align: center; margin-top: 15px; font-size: 13px; color: #4b5563; }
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
        <h2 class="form-title">Đăng ký</h2>
        <p class="form-subtitle">Vui lòng điền thông tin để tạo tài khoản Khách hàng</p>

        <?php if(isset($error)) echo "<div class='alert-error'>$error</div>"; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" placeholder="" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly');">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" placeholder="" required autocomplete="off" readonly onfocus="this.removeAttribute('readonly');">
            </div>
            <div class="form-group">
                <label>Password *</label>
                <div class="password-container">
                    <input type="password" name="password" id="reg-pwd" placeholder="" required autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
                    <i class="fas fa-eye" id="toggle-reg-pwd"></i>
                </div>
            </div>
            <button type="submit" class="btn-submit">Tiếp tục</button>
        </form>

        <div class="footer-text">
            Đã có tài khoản? <a href="login.php">Đăng nhập</a>
        </div>
    </div>
</div>

<script>
    // Tính năng con mắt mật khẩu
    const pwdInput = document.getElementById('reg-pwd');
    const toggleIcon = document.getElementById('toggle-reg-pwd');

    toggleIcon.addEventListener('click', function () {
        if (pwdInput.type === 'password') {
            pwdInput.type = 'text';
            this.classList.remove('fa-eye');
            this.classList.add('fa-eye-slash');
        } else {
            pwdInput.type = 'password';
            this.classList.remove('fa-eye-slash');
            this.classList.add('fa-eye');
        }
    });
</script>
</body>
</html>