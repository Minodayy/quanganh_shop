<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_POST['product_id'])) {
    $id = (int)$_POST['product_id'];

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity']++;
    } else {
        $stmt = $conn->query("SELECT * FROM products WHERE id = $id");
        if ($stmt && $stmt->num_rows > 0) {
            $product = $stmt->fetch_assoc();
            
        
            $price_number = (int)str_replace(['.', 'đ', ' '], '', $product['price']);

            $_SESSION['cart'][$id] = [
                'id' => $product['id'],
                'title' => $product['title'],
                'price' => $product['price'], 
                'price_number' => $price_number, 
                'image' => $product['image'],
                'quantity' => 1
            ];
        }
    }
}


$total_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_count += $item['quantity'];
}

echo json_encode(['status' => 'success', 'total_count' => $total_count]);
?>