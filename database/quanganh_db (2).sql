-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th4 23, 2026 lúc 06:36 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `quanganh_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `customer_orders`
--

CREATE TABLE `customer_orders` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `purchased_items` text DEFAULT NULL,
  `used_services` text DEFAULT NULL,
  `total_amount` varchar(50) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'Chờ xác nhận',
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `customer_orders`
--

INSERT INTO `customer_orders` (`id`, `customer_name`, `phone`, `purchased_items`, `used_services`, `total_amount`, `order_date`, `status`, `user_id`) VALUES
(1, 'Nguyễn Văn A', '0912345678', 'PC Gaming Core I5 12400F, Chuột Logitech', 'Lắp ráp tận nhà, Cài Win 11', '16.500.000', '2026-03-29 01:56:06', 'Chờ xác nhận', NULL),
(2, 'Trần Thị B', '0987654321', 'Laptop Dell XPS 13', 'Gia hạn bảo hành 1 năm', '25.000.000', '2026-03-29 01:56:06', 'Chờ xác nhận', NULL),
(3, 'Nguyễn Thị An', '0378189456', 'PC Gaming core i7', 'cài win', '19000000', '2026-03-29 04:14:11', 'Chờ xác nhận', NULL),
(4, 'Trang Anh Nguyễn', '0378189456', '1x PC Đồ Họa Core I5 14600K | RTX 3060 12G | RAM 32G | NVME 512G (27.790.000)\n', 'Giao hàng tới: thành phố Hải Phòng.\nGhi chú: Lắp đặt tại nhà', '27.790.000đ', '2026-04-06 16:02:00', 'Chờ xác nhận', NULL),
(5, 'Nguyet', '0378189456', '1x TẶNG KÈM MÀN HÌNH 24 Inch {Core I5 12400F | GTX 1060 6G |Ram 16G | NVME 256G}{Q} (15.808.000)\n', 'Giao hàng tới: 57 nam trung hành.\nGhi chú: không có', '15.808.000đ', '2026-04-06 16:06:22', 'Chờ xác nhận', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `price` varchar(50) NOT NULL,
  `old_price` varchar(50) DEFAULT NULL,
  `saving` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `warranty` varchar(100) DEFAULT NULL,
  `specs` text DEFAULT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'pc_gaming_intel'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `code`, `title`, `price`, `old_price`, `saving`, `image`, `warranty`, `specs`, `category`) VALUES
(1, 'PC3060', 'PC GAMING CORE I5 12400F | RAM 16G | RTX 3060 12G | NVME 256G', '19.390.000đ', '23.190.000đ', 16, 'images/PC3060.png', '36 Tháng', 'MAIN: H610M\r\nCPU: CORE I5 12400F\r\nRAM 16GB DDR4\r\nSSD: NVME 256G\r\nVGA rời: RTX 3060 12G', 'pc_gaming_intel'),
(2, 'PC1060', 'PC Gaming CORE I5 12400F | Ram 16G| GTX 1060 6G| NVME 256G', '14.850.000đ', '17.800.000đ', 16, 'images/PC1060.png', '36 Tháng', 'Core I5 12400F\r\nRam 16G\r\nGTX 1060 6G\r\nNVME 256G', 'pc_gaming_intel'),
(3, 'PC1063', 'PC Gaming CORE I5 12400F | Ram 16G| GTX 1060 3G| NVME 256G', '13.890.000đ', '16.400.000đ', 16, 'images/PC1063.png', '36 Tháng', 'Core I5 12400F\r\nRam 16G\r\nGTX 1060 3G\r\nNVME 256G', 'pc_gaming_intel'),
(4, 'PC305LD', 'PC Gaming Core I5 12400F| RTX 3050 6G hoặc GTX 1660 SUPER 6G| Ram 16G| NVME 256G', '16.150.000đ', '20.555.555đ', 22, 'images/PC305LD.png', '36 Tháng', 'CPU: I5 12400F\r\nRAM: 16GB DDR4\r\nSSD: Nvme 256GB\r\nVGA: RTX 3050 6G hoặc GTX 1660 SUPER 6G', 'pc_gaming_intel'),
(5, 'PC30611', 'PC GAMING CORE I5 12400F | RAM 16G | RTX 3060 12G | NVME 512G', '20.290.000', '24.500.000', 18, 'images/PC30611.png', '36 Tháng', 'MAIN h610m\r\nRAM 16GB\r\nNVME 512G\r\nCPU CORE I5 12400F\r\nVGA rời RTX 3060 12G', 'pc_gaming_intel'),
(6, 'PC3061', 'PC Đồ Họa Core I5 14600K | RTX 3060 12G | RAM 32G | NVME 512G', '27.790.000', '29.990.000', 8, 'images/PC3061.jpg', '36 Tháng', 'CPU Intel Core i5 14600K\r\nRam 32G\r\nỔ cứng NVME 500G\r\nRTX 3060 12G', 'pc_gaming_intel'),
(7, 'PC124106', 'TẶNG KÈM MÀN HÌNH 24 Inch {Core I5 12400F | GTX 1060 6G |Ram 16G | NVME 256G}{Q}', '15.808.000', '18.990.000', 17, 'images/PC124106.png', '36 Tháng', 'CPU: Intel Core i5 12400F\r\nRam: 16G DDR4\r\n Ổ cứng: NVME 256G\r\n VGA: GTX 1060 6G\r\nTặng kèm màn hình AIVISION 24Inch 100 Hz', 'pc_gaming_intel'),
(8, 'PC30601', 'PC Gaming Core I5 14600KF | RTX 3060 12G | RAM 16G | NVME 512G', '24.850.000', '28.500.000', 13, 'images/PC30601.jpg', '36 Tháng', 'CPU: Intel Core i5 14600KF\r\nRam: 16GB DDR4\r\nỔ cứng: NVME 512G\r\nVGA: RTX 3060 12G', 'pc_gaming_intel'),
(9, 'PC106_3', 'PC Gaming Core I3 14100F | GTX 1060 3G |Ram 16G | NVME 256G', '12.490.000', '12.570.000', 1, 'images/PC106_3.jpg', '36 Tháng', 'CPU Intel Core i3 14100F\r\nRam 16G\r\nỔ cứng NVME 256G\r\nGTX 1060 3G', 'pc_gaming_intel'),
(10, 'PC146', 'PC Đồ Họa Core I5 14600K | RTX 3060 12G | RAM 32G | NVME 512G', '27.450.000', '29.990.000', 9, 'images/1775493884_PC146.jpg', '36 Tháng', 'CPU Intel Core i5 14600K\r\nRam 32G\r\nỔ cứng NVME 500G\r\nRTX 3060 12G', 'pc_gaming_intel'),
(11, 'PC146.30601', 'PC Gaming Core I5 14600KF | RTX 3060 12G | RAM 16G | NVME 512G', '24.790.000', '28.500.000', 14, 'images/1775494068_PC146_30601.jpg', '36 Tháng', 'CPU: Intel Core i5 14600KF\r\nRam: 16GB DDR4\r\nỔ cứng: NVME 512G\r\nVGA: RTX 3060 12G', 'pc_gaming_intel'),
(12, 'GA141.106.3', 'PC Gaming Core I3 14100F | GTX 1060 3G |Ram 16G | NVME 256G', '12.430.000', '12.519.000', 1, 'images/1775494191_GA141.106.3.jpg', '36 Tháng', 'CPU Intel Core i3 14100F\r\nRam 16G\r\nỔ cứng NVME 256G\r\nGTX 1060 3G', 'pc_gaming_intel'),
(13, 'GA141.106', 'PC Gaming Core I3 14100F | GTX 1060 6G |Ram 16G | NVME 256G', '13.478.000', '', 0, 'images/1775494382_GA141.106.jpg', '36 Tháng', 'CPU Intel Core i3 14100F\r\nRam 16G\r\nỔ cứng NVME 256G\r\nGTX 1060 6G', 'pc_gaming_intel'),
(14, 'PC4060T', 'PC ĐỒ HỌA CORE I5 14600KF | RAM 32G | RTX 4060TI 16G | NVME 512G WIFI', '32.320.000', '38.000.000', 15, 'images/1775494553_PC4060T.jpg', '36 Tháng', 'CPU Intel Core i5 14600KF\r\nRam 32G\r\nỔ cứng NVME 512G\r\nRTX 4060TI 16G', 'pc_gaming_intel'),
(15, 'BGA124', 'Bộ PC CORE I5 12400F | RAM 16G | RTX 3060 12G | NVME 256G | MÀN 24 INCH', '21.090.000', '24.500.000', 14, 'images/1775494647_BGA124.jpg', '36 Tháng', 'MAIN h610m\r\nRAM 16GB\r\nNVME 256G\r\nCPU CORE I5 12400F\r\nVGA rời RTX 3060 12G', 'pc_gaming_intel'),
(16, 'GA146', 'PC Đồ Họa Core I5 14600KF | Ram 32G | RTX 5060 Ti 16G | NVME 500G', '34.300.000', '39.900.000', 15, 'images/1775494777_GA146.jpg', '36 Tháng', 'CPU Intel Core i5 14600KF\r\nRam 32G\r\nỔ cứng NVME 500G\r\nVGA RTX 5060 Ti 16G', 'pc_gaming_intel'),
(17, 'DH146', 'PC ĐỒ HỌA Core I5 14600KF | RAM 32G | RTX 3060 12G | NVME 512G WIFI', '27.720.000', '31.500.000', 12, 'images/1775494871_DH146.jpg', '36 Tháng', 'CPU Intel Core i5 14600KF\r\nRam 32G\r\nỔ cứng NVME 500G\r\nRTX 3060 12G', 'pc_gaming_intel'),
(18, 'DH146.406', 'PC ĐỒ HỌA Core I5 14600KF | RAM 32G | RTX 5060 8G | NVME 512G(LV2)', '27.990.000', '31.000.000', 10, 'images/1775494972_DH146.406.jpg', '36 Tháng', 'CPU Intel Core i5 14600KF\r\nRam 32G\r\nỔ cứng NVME 500G\r\nRTX 5060 8G', 'pc_gaming_intel'),
(19, 'V509', 'PC Văn Phòng CORE I5 4570 | RAM 8G | NVME 256G | WIFI', '4.320.000', '6.990.000', 39, 'images/1775496594_V509.jpg', '36 Tháng', 'Toàn bộ linh kiện mới 100%, riêng CPU like new – đã test kỹ, chạy ổn định – giúp tối ưu chi phí mà vẫn đảm bảo như ý hiệu năng.\r\nCPU CORE I5 4570\r\nRAM 8G\r\nNVME 256G\r\nNguồn 450W', 'pc_van_phong');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `role`) VALUES
(1, 'admin', 'admin1235@gmail.com', '', '2026-03-27 11:42:36', 'customer'),
(2, 'admin', 'admin1234@gmail.com', '$2y$10$NihMxr8Zt8evcB4NbdOYUuCSqHt5wp0ZqI.qodN2NNYZdXOwMW9EW', '2026-03-27 12:00:54', 'customer'),
(3, 'Nguyet', '', '$2y$10$9mY7ACTBw1GlEwo78LuVEO6E420SUS7SP3BR52NT3fRhD6O4S32GW', '2026-04-06 16:05:38', 'customer');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Chỉ mục cho bảng `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `customer_orders`
--
ALTER TABLE `customer_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
