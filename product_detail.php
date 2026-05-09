<?php 
session_start(); 
require_once 'db.php';

// Kiểm tra xem có truyền id lên URL không
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<h2 style='text-align:center; margin-top:50px;'>Không tìm thấy mã sản phẩm!</h2>");
}

$id = (int)$_GET['id'];

// Lấy thông tin sản phẩm từ database
$sql = "SELECT * FROM products WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    die("<h2 style='text-align:center; margin-top:50px;'>Sản phẩm không tồn tại hoặc đã bị xóa!</h2>");
}

$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo $product['title']; ?> - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS DÀNH RIÊNG CHO TRANG CHI TIẾT SẢN PHẨM */
        .detail-container { max-width: 1200px; margin: 40px auto; display: flex; gap: 40px; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .detail-image { flex: 1; text-align: center; border-right: 1px solid #f3f4f6; padding-right: 30px; }
        .detail-image img { max-width: 100%; height: auto; border-radius: 8px; }
        
        .detail-info { flex: 1.5; }
        .detail-title { font-size: 24px; font-weight: bold; color: #1f2937; margin-bottom: 10px; line-height: 1.4; }
        .detail-meta { display: flex; gap: 20px; font-size: 14px; color: #6b7280; margin-bottom: 20px; border-bottom: 1px solid #f3f4f6; padding-bottom: 15px; }
        .detail-meta span i { color: #0b8a2e; }
        
        .detail-price-box { background: #fdf2f8; padding: 20px; border-radius: 8px; margin-bottom: 25px; border: 1px dashed #fbcfe8; }
        .detail-price { font-size: 32px; font-weight: 900; color: #d32f2f; margin-bottom: 5px; display: block; }
        .detail-old-price { font-size: 16px; color: #9ca3af; text-decoration: line-through; }
        .detail-saving { font-size: 14px; color: white; background: #d32f2f; padding: 3px 8px; border-radius: 4px; font-weight: bold; margin-left: 10px; }
        
        .detail-specs-box { border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 25px; overflow: hidden; }
        .detail-specs-header { background: #f9fafb; padding: 12px 15px; font-weight: bold; font-size: 16px; color: #374151; border-bottom: 1px solid #e5e7eb; }
        .detail-specs-list { padding: 15px; list-style: none; margin: 0; }
        .detail-specs-list li { margin-bottom: 10px; font-size: 15px; color: #4b5563; display: flex; align-items: flex-start; gap: 10px; }
        .detail-specs-list li i { color: #0b8a2e; margin-top: 3px; }
        
        .action-buttons { display: flex; gap: 15px; margin-top: 20px; }
        .btn-buy-now { flex: 1; background: #d32f2f; color: white; border: none; padding: 15px; font-size: 18px; font-weight: bold; border-radius: 8px; cursor: pointer; transition: 0.2s; text-transform: uppercase; }
        .btn-buy-now:hover { background: #b91c1c; }
        .btn-add-cart-detail { flex: 1; background: white; color: #0b8a2e; border: 2px solid #0b8a2e; padding: 15px; font-size: 18px; font-weight: bold; border-radius: 8px; cursor: pointer; transition: 0.2s; }
        .btn-add-cart-detail:hover { background: #f0fdf4; }

        /* Toast thông báo */
        #toast { visibility: hidden; min-width: 250px; background-color: #0b8a2e; color: #fff; text-align: center; border-radius: 8px; padding: 15px 20px; position: fixed; z-index: 10000; left: 50%; bottom: 30px; transform: translateX(-50%); font-size: 15px; font-weight: bold; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        #toast.show { visibility: visible; animation: fadein 0.5s, fadeout 0.5s 2.5s; }
        @keyframes fadein { from {bottom: 0; opacity: 0;} to {bottom: 30px; opacity: 1;} }
        @keyframes fadeout { from {bottom: 30px; opacity: 1;} to {bottom: 0; opacity: 0;} }
    </style>
</head>
<body style="background-color: #f3f4f6;">

    <div class="top-bar">
        <div class="info-list">
            <span class="info-item"><i class="fas fa-eye"></i> Xem tại cửa hàng</span>
            <span class="info-item"><i class="fas fa-phone-alt"></i> Liên hệ</span>
            <span class="info-item"><i class="fas fa-headset"></i> HOTLINE: 09xx.xxx.xxx</span>
        </div>
        <div class="auth-links">
            <a href="index.php" style="color: white;"><i class="fas fa-home"></i> Quay lại Trang chủ</a>
        </div>
    </div>

    <header class="main-header">
        <a href="index.php" class="logo"><span style="color: #0b8a2e; font-size: 28px; font-weight: 900; letter-spacing: -1px;">QUANG ANH TECH</span></a>
        <div class="search-bar">
            <input type="text" placeholder="Nhập tên sản phẩm...">
            <button class="search-btn"><i class="fas fa-search"></i></button>
        </div>
        <div class="header-icons">
            <div class="header-icon" onclick="window.location.href='cart.php'" style="cursor:pointer;">
                <i class="fas fa-shopping-cart"></i>
                <span class="count">
                    <?php 
                    $cart_count = 0;
                    if(isset($_SESSION['cart'])) { foreach($_SESSION['cart'] as $item) $cart_count += $item['quantity']; }
                    echo $cart_count; 
                    ?>
                </span>
                <span>Giỏ hàng</span>
            </div>
        </div>
    </header>
    <div class="detail-container">
        <div class="detail-image">
            <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
        </div>

        <div class="detail-info">
            <h1 class="detail-title"><?php echo $product['title']; ?></h1>
            
            <div class="detail-meta">
                <span>Mã SP: <b><?php echo $product['code']; ?></b></span>
                <span>Tình trạng: <b style="color: #0b8a2e;"><i class="fas fa-check-circle"></i> Còn hàng</b></span>
                <span>Bảo hành: <b><?php echo $product['warranty']; ?></b></span>
            </div>

            <div class="detail-price-box">
                <span class="detail-price"><?php echo number_format((int)str_replace('.', '', $product['price'])); ?>đ</span>
                <?php if(!empty($product['old_price']) && $product['saving'] > 0): ?>
                    <span class="detail-old-price"><?php echo number_format((int)str_replace('.', '', $product['old_price'])); ?>đ</span>
                    <span class="detail-saving">-<?php echo $product['saving']; ?>%</span>
                <?php endif; ?>
            </div>

            <div class="detail-specs-box">
                <div class="detail-specs-header"><i class="fas fa-list"></i> Thông số kỹ thuật nổi bật</div>
                <ul class="detail-specs-list">
                    <?php 
                    $specs_list = !empty($product['specs']) ? explode(',', $product['specs']) : ['Đang cập nhật thông số'];
                    foreach ($specs_list as $spec): 
                    ?>
                        <li><i class="fas fa-check"></i> <?php echo trim($spec); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="action-buttons">
                <button class="btn-add-cart-detail add-to-cart" data-id="<?php echo $product['id']; ?>">
                    <i class="fas fa-cart-plus"></i> Thêm vào giỏ hàng
                </button>
                <button class="btn-buy-now" onclick="buyNow(<?php echo $product['id']; ?>)">
                    Mua Ngay <br><span style="font-size:12px; font-weight:normal;">(Giao tận nơi hoặc nhận tại cửa hàng)</span>
                </button>
            </div>
        </div>
    </div>

    <div id="toast"><i class="fas fa-check-circle"></i> Đã thêm vào giỏ hàng thành công!</div>

    <script>
        // Xử lý nút Thêm vào giỏ (AJAX)
        document.querySelectorAll('.add-to-cart').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault(); 
                let productId = this.getAttribute('data-id');
                let formData = new FormData(); 
                formData.append('product_id', productId);
                
                fetch('cart_action.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        // Cập nhật số lượng trên icon giỏ hàng
                        document.querySelector('.fa-shopping-cart').nextElementSibling.innerText = data.total_count;
                        // Hiện thông báo Toast
                        let toast = document.getElementById("toast"); 
                        toast.className = "show";
                        setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
                    }
                }).catch(error => console.error('Lỗi:', error));
            });
        });

        // Xử lý nút Mua Ngay
        function buyNow(productId) {
            let formData = new FormData(); 
            formData.append('product_id', productId);
            fetch('cart_action.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    // Chuyển hướng thẳng sang trang giỏ hàng
                    window.location.href = 'cart.php';
                }
            });
        }
    </script>
</body>
</html>