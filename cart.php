<?php
session_start();

// --- XỬ LÝ CÁC NÚT: XÓA, CỘNG, TRỪ TRONG GIỎ HÀNG ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($action === 'remove' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }
    if ($action === 'update' && isset($_GET['qty']) && isset($_SESSION['cart'][$id])) {
        $qty = (int)$_GET['qty'];
        if ($qty > 0) {
            $_SESSION['cart'][$id]['quantity'] = $qty;
        } else {
            unset($_SESSION['cart'][$id]); // Về 0 thì xóa luôn
        }
    }
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
    header("Location: cart.php");
    exit();
}

// Tính toán tổng tiền
$subtotal = 0;
$total_items = 0;
if(isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price_number'] * $item['quantity'];
        $total_items += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ hàng của bạn - Quang Anh Tech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f8; color: #333; }
        
        /* HEADER ĐƠN GIẢN NHƯNG HIỆN ĐẠI */
        .header-simple { background: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02);}
        .header-simple .logo { color: #0b8a2e; text-decoration: none; font-weight: 900; font-size: 26px; letter-spacing: -1px;}
        .header-simple .back-link { color: #475569; text-decoration: none; font-size: 15px; font-weight: 600; transition: color 0.2s;}
        .header-simple .back-link:hover { color: #0b8a2e; }

        .cart-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .cart-title { font-size: 28px; font-weight: 800; margin-bottom: 30px; color: #1e293b; display: flex; align-items: center; gap: 10px;}
        .cart-title i { color: #0b8a2e; }
        
        .cart-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        
        /* BẢNG SẢN PHẨM (THIẾT KẾ MỚI MINIMALIST) */
        .cart-items-section { background: white; border-radius: 16px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .cart-table { width: 100%; border-collapse: collapse; }
        .cart-table th { color: #64748b; padding-bottom: 15px; text-align: center; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f1f5f9; font-weight: 700;}
        .cart-table td { padding: 20px 10px; text-align: center; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .cart-table tr:last-child td { border-bottom: none; }
        
        .product-cell { display: flex; align-items: center; gap: 20px; text-align: left; }
        .product-cell img { width: 80px; height: 80px; object-fit: contain; background: #fff; border: 1px solid #e2e8f0; padding: 5px; border-radius: 10px; transition: 0.3s;}
        .product-cell img:hover { transform: scale(1.05); }
        .product-info { display: flex; flex-direction: column; gap: 5px; }
        .product-name { font-size: 15px; font-weight: 600; color: #334155; line-height: 1.4; }
        
        /* Nút xoá thay bằng icon thùng rác */
        .btn-remove { color: #cbd5e1; cursor: pointer; text-decoration: none; font-size: 18px; transition: 0.2s; padding: 10px;}
        .btn-remove:hover { color: #ef4444; }
        
        /* Cụm cộng trừ số lượng bo tròn */
        .qty-control { display: inline-flex; align-items: center; background: #f8fafc; border-radius: 50px; border: 1px solid #e2e8f0; padding: 2px; }
        .qty-control a { text-decoration: none; color: #475569; width: 30px; height: 30px; display: flex; justify-content: center; align-items: center; border-radius: 50%; font-weight: bold; transition: 0.2s;}
        .qty-control a:hover { background: #e2e8f0; color: #0f172a;}
        .qty-control span { width: 40px; text-align: center; font-weight: 700; font-size: 14px; }
        
        .item-price { font-weight: 600; color: #64748b; }
        .item-subtotal { font-weight: 800; color: #0b8a2e; font-size: 16px;}
        
        .cart-footer { display: flex; justify-content: flex-end; margin-top: 20px; padding-top: 20px; border-top: 2px dashed #f1f5f9;}
        .clear-cart { color: #ef4444; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 5px; transition: 0.2s;}
        .clear-cart:hover { color: #b91c1c; }

        /* BẢNG TÓM TẮT ĐƠN HÀNG */
        .order-summary { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); height: fit-content; position: sticky; top: 20px;}
        .order-summary h3 { margin-bottom: 25px; font-size: 18px; font-weight: 800; color: #1e293b; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 18px; font-size: 15px; color: #475569;}
        .summary-row.total { font-weight: 900; color: #0f172a; font-size: 20px; border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 10px;}
        .summary-row.total .price { color: #ef4444; } /* Tổng tiền màu đỏ nổi bật */
        
        .btn-checkout { display: block; text-align: center; background: #0b8a2e; color: white; text-decoration: none; padding: 16px; border-radius: 12px; font-weight: bold; font-size: 16px; margin-top: 25px; transition: all 0.3s; box-shadow: 0 4px 15px rgba(11, 138, 46, 0.2);}
        .btn-checkout:hover { background: #047857; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(11, 138, 46, 0.3);}
        
        .empty-cart { text-align: center; padding: 60px 20px;}
        .empty-cart i { font-size: 80px; color: #e2e8f0; margin-bottom: 20px;}
        .empty-cart p { color: #64748b; font-size: 18px; font-weight: 600; margin-bottom: 25px;}
        .btn-shop-now { background: #0b8a2e; color: white; text-decoration: none; padding: 12px 30px; border-radius: 8px; font-weight: bold; transition: 0.2s;}
        .btn-shop-now:hover { background: #047857;}
    </style>
</head>
<body>
    <div class="header-simple">
        <a href="index.php" class="logo">QUANG ANH TECH</a>
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Tiếp tục mua sắm</a>
    </div>

    <div class="cart-container">
        <h1 class="cart-title"><i class="fas fa-shopping-bag"></i> Giỏ Hàng Của Bạn</h1>
        
        <div class="cart-layout">
            <div class="cart-items-section">
                <?php if($total_items > 0): ?>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th style="text-align: left; padding-left: 20px;">Sản Phẩm</th>
                            <th>Đơn Giá</th>
                            <th>Số Lượng</th>
                            <th>Thành Tiền</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($_SESSION['cart'] as $id => $item): 
                            $item_subtotal = $item['price_number'] * $item['quantity'];
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <img src="<?php echo $item['image']; ?>" alt="img">
                                    <div class="product-info">
                                        <span class="product-name"><?php echo $item['title']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="item-price"><?php echo $item['price']; ?></td>
                            <td>
                                <div class="qty-control">
                                    <a href="cart.php?action=update&id=<?php echo $id; ?>&qty=<?php echo $item['quantity'] - 1; ?>"><i class="fas fa-minus" style="font-size: 10px;"></i></a>
                                    <span><?php echo $item['quantity']; ?></span>
                                    <a href="cart.php?action=update&id=<?php echo $id; ?>&qty=<?php echo $item['quantity'] + 1; ?>"><i class="fas fa-plus" style="font-size: 10px;"></i></a>
                                </div>
                            </td>
                            <td class="item-subtotal">
                                <?php echo number_format($item_subtotal, 0, ',', '.') . 'đ'; ?>
                            </td>
                            <td>
                                <a href="cart.php?action=remove&id=<?php echo $id; ?>" class="btn-remove" title="Xóa sản phẩm"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="cart-footer">
                    <a href="cart.php?action=clear" class="clear-cart" onclick="return confirm('Bạn có chắc chắn muốn xóa toàn bộ giỏ hàng?');">
                        <i class="fas fa-times-circle"></i> Xóa toàn bộ giỏ hàng
                    </a>
                </div>
                <?php else: ?>
                    <div class="empty-cart">
                        <i class="fas fa-cart-arrow-down"></i>
                        <p>Giỏ hàng của bạn hiện đang trống!</p>
                        <a href="index.php" class="btn-shop-now">Mua sắm ngay</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="order-summary">
                <h3>Thông Tin Đơn Hàng</h3>
                <div class="summary-row">
                    <span>Tổng số lượng:</span>
                    <span style="font-weight: 600; color: #0f172a;"><?php echo $total_items; ?> sản phẩm</span>
                </div>
                <div class="summary-row">
                    <span>Tạm tính:</span>
                    <span style="font-weight: 600; color: #0f172a;"><?php echo number_format($subtotal, 0, ',', '.') . 'đ'; ?></span>
                </div>
                <div class="summary-row">
                    <span>Thuế (VAT):</span>
                    <span>0đ</span>
                </div>
                <div class="summary-row total">
                    <span>Tổng cộng:</span>
                    <span class="price"><?php echo number_format($subtotal, 0, ',', '.') . 'đ'; ?></span>
                </div>
<a href="checkout.php" class="btn-checkout">TIẾN HÀNH THANH TOÁN</a>            </div>
        </div>
    </div>
</body>
</html>