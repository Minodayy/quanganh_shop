<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_POST['product_id'])) {
    $id = (int)$_POST['product_id'];

    // Nếu sản phẩm đã có trong giỏ -> tăng số lượng
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity']++;
    } else {
        // Lấy thông tin sản phẩm từ DB
        $stmt = $conn->query("SELECT * FROM products WHERE id = $id");
        if ($stmt && $stmt->num_rows > 0) {
            $product = $stmt->fetch_assoc();
            
            // Lọc bỏ chữ 'đ' và dấu chấm để lấy số nguyên tính tiền (VD: 15.000.000đ -> 15000000)
            $price_number = (int)str_replace(['.', 'đ', ' '], '', $product['price']);

            $_SESSION['cart'][$id] = [
                'id' => $product['id'],
                'title' => $product['title'],
                'price' => $product['price'], // Giá hiển thị (chữ)
                'price_number' => $price_number, // Giá để cộng toán học
                'image' => $product['image'],
                'quantity' => 1
            ];
        }
    }
}

// Trả về tổng số lượng sản phẩm đang có trong giỏ để icon nhảy số
$total_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_count += $item['quantity'];
}

echo json_encode(['status' => 'success', 'total_count' => $total_count]);
?>