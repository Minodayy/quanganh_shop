<?php 
session_start(); 
require_once 'db.php';

// XÁC ĐỊNH DANH MỤC ĐANG XEM 
$current_cat = isset($_GET['category']) ? $_GET['category'] : 'home'; 

// DANH SÁCH 11 DANH MỤC ĐỂ HIỂN THỊ
$all_categories = [
    'pc_gaming_intel' => 'PC GAMING INTEL',
    'pc_van_phong' => 'PC VĂN PHÒNG - GAME NHẸ',
    'bo_may_tinh_choi_game' => 'BỘ MÁY TÍNH CHƠI GAME',
    'pc_do_hoa' => 'PC ĐỒ HOẠ',
    'pc_gaming_amd' => 'PC GAMING AMD',
    'laptop' => 'LAPTOP - MÁY TÍNH XÁCH TAY',
    'vo_case' => 'VỎ CASE',
    'man_hinh' => 'MÀN HÌNH MÁY TÍNH',
    'phim_chuot' => 'PHÍM CHUỘT - GAMING GEAR',
    'thiet_bi_mang' => 'THIẾT BỊ MẠNG - MÁY IN...',
    'tan_nhiet' => 'TẢN NHIỆT - COOLING'
];

$categories_to_render = [];
$page_title = "TẤT CẢ SẢN PHẨM";

if ($current_cat == 'home') {
    $categories_to_render = $all_categories;
} else {
    $page_title = isset($all_categories[$current_cat]) ? $all_categories[$current_cat] : "DANH MỤC";
    $categories_to_render = [ $current_cat => $page_title ];
}

$fake_tags = [
    'pc_gaming_intel' => ['PC I3', 'PC I5', 'PC I7', 'PC I9'],
    'pc_van_phong' => ['PC VĂN PHÒNG', 'PC ĐỒNG BỘ'],
    'bo_may_tinh_choi_game' => ['BỘ PC I3', 'BỘ PC I5', 'BỘ PC I7'],
    'pc_do_hoa' => ['PC I5', 'PC I7', 'PC I9', 'WORKSTATION'],
    'laptop' => ['DELL', 'ASUS', 'HP', 'LENOVO'],
    'man_hinh' => ['24 INCH', '27 INCH', '144HZ']
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quang Anh Tech - Cửa hàng Công nghệ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    
    <style>
        .nav-header .main-nav a { transition: 0.2s ease; padding-bottom: 4px; }
        .nav-header .main-nav a:hover { color: #facc15 !important; }
        .nav-header .main-nav a.active-menu { color: #facc15 !important; border-bottom: 3px solid #facc15 !important; font-weight: bold; }

        .categories-list .category-item a { display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; font-size: 14px; color: #333; transition: 0.2s; border-bottom: 1px solid #e5e7eb;}
        .categories-list .category-item a span i { width: 25px; text-align: center; color: #666; margin-right: 5px; font-size: 16px;}
        .categories-list .category-item a:hover, .categories-list .category-item.active-sidebar a { background-color: #f0fff4; color: var(--main-green); font-weight: bold;}
        .categories-list .category-item a:hover span i, .categories-list .category-item.active-sidebar a span i { color: var(--main-green); }

        .cat-block-header {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 3px solid #e5e7eb; margin-bottom: 20px; margin-top: 40px;
            position: relative;
        }
        .cat-block-header h2 {
            background-color: var(--main-green); color: white; margin: 0; 
            padding: 10px 40px 10px 20px; font-size: 20px; font-weight: 800; 
            text-transform: uppercase;
            clip-path: polygon(0 0, 92% 0, 100% 100%, 0% 100%);
            display: inline-block;
        }
        .cat-tags { display: flex; gap: 10px; }
        .cat-tags span { background: #bbf7d0; color: #166534; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: pointer; transition: 0.2s;}
        .cat-tags span:hover { background: #86efac; }
        .cat-tags a.view-all { background: #f1f5f9; color: #475569; text-decoration: none; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: bold; transition: 0.2s; }
        .cat-tags a.view-all:hover { background: #e2e8f0; color: var(--main-green); }

        .flash-sale-wrapper { background: linear-gradient(135deg, #0bc139, #27db48, #cde01a); border-radius: 12px; margin: 0 40px 30px 40px; padding: 25px; position: relative; max-width: 1400px; margin-left: auto; margin-right: auto;}
        .flash-sale-header { text-align: center; margin-bottom: 20px; }
        .flash-sale-header h2 { color: #facc15; font-size: 26px; font-weight: 900; margin: 0; text-transform: uppercase; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); letter-spacing: 1px;}
        
        .fs-slider-container { overflow-x: hidden; position: relative; padding: 10px 0; -ms-overflow-style: none; scrollbar-width: none; }
        .fs-slider-container::-webkit-scrollbar { display: none; }
        .fs-track { display: flex; gap: 15px; width: max-content; }
        
        .fs-item { background: white; width: 220px; border-radius: 10px; padding: 15px; position: relative; display: flex; flex-direction: column; box-shadow: 0 4px 10px rgba(0,0,0,0.15); transition: transform 0.2s; flex-shrink: 0; }
        .fs-item:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.25); }
        .fs-discount-tag { position: absolute; top: 10px; right: 10px; background: #0b8a2e; color: white; padding: 4px 8px; border-radius: 6px; font-size: 12px; font-weight: bold; z-index: 2; }
        .fs-item img { width: 100%; height: 160px; object-fit: contain; margin-bottom: 10px; }
        .fs-title { font-size: 13px; color: #333; line-height: 1.4; height: 36px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; margin-bottom: 10px; }
        .fs-price-row { display: flex; align-items: baseline; gap: 10px; margin-bottom: 10px; flex-wrap: wrap;}
        .fs-price-current { color: #d32f2f; font-weight: 900; font-size: 17px; }
        .fs-price-old { color: #94a3b8; text-decoration: line-through; font-size: 12px; }
        .fs-add-btn { background: #d32f2f; color: white; border: none; padding: 10px; border-radius: 20px; font-weight: bold; font-size: 13px; cursor: pointer; text-align: center; margin-top: auto; margin-bottom: 10px; transition: 0.2s;}
        .fs-add-btn:hover { background: #b91c1c; }
        .fs-progress-container { background: #fee2e2; border-radius: 10px; height: 16px; position: relative; overflow: hidden; }
        .fs-progress-bar { background: linear-gradient(90deg, #f59e0b, #ea580c); height: 100%; border-radius: 10px; }
        .fs-progress-text { position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; justify-content: center; align-items: center; font-size: 10px; font-weight: bold; color: #7f1d1d; }
        .fs-footer { text-align: center; margin-top: 25px; }
        .fs-view-all { display: inline-block; background: rgba(0,0,0,0.3); color: white; border: 1px solid rgba(255,255,255,0.5); padding: 8px 25px; border-radius: 20px; font-weight: bold; text-decoration: none; font-size: 14px; transition: 0.2s;}
        .fs-view-all:hover { background: rgba(0,0,0,0.6); }

        #toast { visibility: hidden; min-width: 250px; background-color: #0b8a2e; color: #fff; text-align: center; border-radius: 8px; padding: 15px 20px; position: fixed; z-index: 10000; left: 50%; bottom: 30px; transform: translateX(-50%); font-size: 15px; font-weight: bold; box-shadow: 0 5px 15px rgba(0,0,0,0.2); display: flex; align-items: center; gap: 10px; }
        #toast.show { visibility: visible; animation: fadein 0.5s, fadeout 0.5s 2.5s; }
        @keyframes fadein { from {bottom: 0; opacity: 0;} to {bottom: 30px; opacity: 1;} }
        @keyframes fadeout { from {bottom: 30px; opacity: 1;} to {bottom: 0; opacity: 0;} }

        /* --- CSS CHO THANH CHÍNH SÁCH --- */
        .policy-container { display: flex; justify-content: space-between; gap: 15px; max-width: 1400px; margin: 20px auto 30px auto; padding: 0 40px; }
        .policy-item { background-color: #0b8a2e; color: white; flex: 1; display: flex; align-items: center; justify-content: center; padding: 12px 15px; border-radius: 6px; font-weight: bold; font-size: 14px; gap: 12px; cursor: pointer; transition: all 0.2s ease; }
        .policy-item:hover { background-color: #097526; transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.15); }
        .policy-item i { font-size: 26px; }
        .policy-item .fa-dollar-sign { border: 2px solid white; border-radius: 50%; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-size: 16px; }

        /* --- NÚT LIÊN HỆ NỔI (MESSENGER, ZALO, PHONE) --- */
        .floating-contact {
            position: fixed;
            bottom: 30px;
            right: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            z-index: 9999;
        }

        .float-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            transition: transform 0.2s ease;
            background-color: white; 
        }

        .float-btn:hover {
            transform: scale(1.1);
        }

        .float-btn img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .btn-phone {
            background-color: #0b8a2e; 
            color: white;
            font-size: 22px;
            position: relative;
        }

        .btn-phone::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-color: #0b8a2e;
            border-radius: 50%;
            z-index: -1;
            opacity: 0.7;
            animation: pulse-ring 1.5s infinite ease-out;
        }

        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.7; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        /* --- BANNER QUẢNG CÁO 2 BÊN LỀ (ÉP HIỂN THỊ 100%) --- */
        .side-banner {
            position: fixed;
            top: 170px; 
            z-index: 9999; /* Đẩy lên lớp cao nhất */
            display: block !important; /* Lệnh "bùa chú" ép phải hiển thị */
            transition: transform 0.3s ease;
        }

        .side-banner:hover {
            transform: translateY(-5px);
        }

        .side-banner a img {
            width: 140px; /* Thu nhỏ lại 140px để lọt vừa laptop */
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            display: block;
        }

        /* Bám sát 2 bên mép trình duyệt */
        .left-banner { left: 10px; }
        .right-banner { right: 10px; }
        /* --- FIX LỖI BANNER CHE NỘI DUNG --- */
        
        /* 1. Ép tất cả các khối nội dung chính bo gọn vào giữa (kích thước chuẩn 1200px) */
        .hero-section,
        .policy-container,
        .flash-sale-wrapper,
        .product-section,
        .top-bar,
        .main-header,
        .nav-header {
            max-width: 1200px !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }

        /* 2. Đẩy banner ra sát mép màn hình */
        .left-banner { left: 0px !important; }
        .right-banner { right: 0px !important; }

        /* 3. Tự động ẩn banner 2 bên nếu màn hình nhỏ hơn 1500px (Laptop nhỏ, iPad, Điện thoại) */
        @media (max-width: 1500px) {
            .side-banner {
                display: none !important; 
            }
        }
    </style>
</head>
<body>

    <div class="side-banner left-banner">
        <a href="index.php?category=pc_van_phong">
            <img src="images/BN_PCVP.png" alt="PC Văn Phòng Giá Rẻ">
        </a>
    </div>
    
    <div class="side-banner right-banner">
        <a href="index.php?category=pc_gaming_intel">
            <img src="images/MUA_PC.jpg" alt="Mua PC Tặng Màn">
        </a>
    </div>
    <div class="top-bar">
        <div class="info-list">
            <span class="info-item"><i class="fas fa-eye"></i> Xem tại cửa hàng</span>
            <span class="info-item"><i class="fas fa-phone-alt"></i> Liên hệ</span>
            <span class="info-item"><i class="fas fa-headset"></i> HOTLINE: 09xx.xxx.xxx</span>
        </div>
        <div class="auth-links">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="order_history.php" style="text-decoration: underline; color: #0b8a2e; font-weight: bold;">
                    <i class="fas fa-user"></i> Xin chào: <?php echo isset($_SESSION['fullname']) ? $_SESSION['fullname'] : 'Khách'; ?> 
                </a>
                <a href="logout.php" style="color: #ef4444; margin-left: 15px;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
            <?php else: ?>
                <a href="login.php" style="background:var(--main-green); color:white; padding: 5px 15px; border-radius:15px; font-weight:bold; text-decoration:none;"><i class="fas fa-sign-in-alt"></i> Đăng nhập / Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>

    <header class="main-header">
        <a href="index.php" class="logo"><span style="color: #0b8a2e; font-size: 28px; font-weight: 900; letter-spacing: -1px;">QUANG ANH TECH</span></a>
        
        <div class="search-bar">
            <input type="text" placeholder="Nhập tên sản phẩm...">
            <button class="search-btn"><i class="fas fa-search"></i></button>
        </div>
        
        <div class="header-icons">
            <div class="header-icon"><i class="fas fa-file-invoice"></i><span>Xây dựng cấu hình</span></div>
            <div class="header-icon"><i class="fas fa-heart"></i><span class="count">0</span><span>Yêu thích</span></div>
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

    <nav class="nav-header">
        <div class="all-categories-btn"><i class="fas fa-bars"></i> TẤT CẢ DANH MỤC</div>
        <div class="main-nav">
            <a href="index.php" class="<?php echo ($current_cat == 'home') ? 'active-menu' : ''; ?>">TRANG CHỦ</a>
            <a href="index.php?category=pc_gaming_intel" class="<?php echo ($current_cat == 'pc_gaming_intel') ? 'active-menu' : ''; ?>">PC GAMING</a>
            <a href="index.php?category=laptop" class="<?php echo ($current_cat == 'laptop') ? 'active-menu' : ''; ?>">LAPTOP</a>
            <a href="index.php?category=linh_kien" class="<?php echo ($current_cat == 'linh_kien') ? 'active-menu' : ''; ?>">LINH KIỆN PC</a>
            <a href="#">BLOG</a>
        </div>
    </nav>

    <main class="hero-section">
        <aside class="categories-sidebar">
            <h3 style="padding: 15px 20px; font-size: 16px; color: #111; background-color: #f9fafb; margin:0;">DANH MỤC SẢN PHẨM</h3>
            <ul class="categories-list" style="margin:0; padding:0;">
                <li class="category-item <?php echo ($current_cat == 'pc_gaming_intel') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=pc_gaming_intel"><span><i class="fas fa-desktop"></i> PC GAMING INTEL</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'pc_van_phong') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=pc_van_phong"><span><i class="fas fa-tv"></i> PC VĂN PHÒNG - GAME NHẸ</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'bo_may_tinh_choi_game') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=bo_may_tinh_choi_game"><span><i class="fas fa-gamepad"></i> BỘ MÁY TÍNH CHƠI GAME</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'pc_do_hoa') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=pc_do_hoa"><span><i class="fas fa-paint-brush"></i> PC ĐỒ HOẠ</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'pc_gaming_amd') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=pc_gaming_amd"><span><i class="fas fa-microchip"></i> PC GAMING AMD</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'laptop') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=laptop"><span><i class="fas fa-laptop"></i> LAPTOP - MÁY TÍNH XÁCH TAY</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'vo_case') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=vo_case"><span><i class="fas fa-server"></i> VỎ CASE</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'man_hinh') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=man_hinh"><span><i class="fas fa-desktop"></i> MÀN HÌNH MÁY TÍNH</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'phim_chuot') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=phim_chuot"><span><i class="fas fa-mouse"></i> PHÍM CHUỘT - GAMING GEAR</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'thiet_bi_mang') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=thiet_bi_mang"><span><i class="fas fa-network-wired"></i> THIẾT BỊ MẠNG - MÁY IN...</span><i class="fas fa-angle-right"></i></a></li>
                <li class="category-item <?php echo ($current_cat == 'tan_nhiet') ? 'active-sidebar' : ''; ?>"><a href="index.php?category=tan_nhiet"><span><i class="fas fa-fan"></i> TẢN NHIỆT - COOLING</span><i class="fas fa-angle-right"></i></a></li>
            </ul>
        </aside>

        <?php if($current_cat == 'home'): ?>
        <div class="banner-grid">
            <div class="main-banner">
                <div class="carousel-track" id="carousel-track">
                    <img src="images/banner_chinh.png" alt="Main Banner">
                    <img src="images/banner1.jpg" alt="Banner 2">
                    <img src="images/banner2.jpg" alt="Banner 3">
                </div>
                <div class="carousel-dots"><span class="dot active"></span><span class="dot"></span><span class="dot"></span></div>
            </div>
            <div class="sub-banner sub-banner1"><img src="images/banner1.jpg" alt="Ad 1"></div>
            <div class="sub-banner sub-banner2"><img src="images/banner2.jpg" alt="Ad 2"></div>
        </div>
        <?php endif; ?>
    </main>

    <?php if($current_cat == 'home'): ?>
    <div class="policy-container">
        <a href="chinh-sach-doi-tra.php" class="policy-item" style="text-decoration: none;">
            <i class="fas fa-box-open"></i>
            <span>ĐỔI TRẢ TRONG 3 NGÀY</span>
        </a>
        
        <a href="chinh-sach-tra-gop.php" class="policy-item" style="text-decoration: none;">
            <i class="fas fa-dollar-sign"></i>
            <span>TRẢ GÓP LINH HOẠT</span>
        </a>

        <a href="chinh-sach-bao-hanh.php" class="policy-item" style="text-decoration: none;">
            <i class="fas fa-truck"></i>
            <span>BẢO HÀNH TẠI NHÀ</span>
        </a>

        <a href="chinh-sach-van-chuyen.php" class="policy-item" style="text-decoration: none;">
            <i class="fas fa-cogs"></i>
            <span>CHÍNH SÁCH VẬN CHUYỂN</span>
        </a>

        <a href="gop-y-khach-hang.php" class="policy-item" style="text-decoration: none;">
            <i class="fas fa-clipboard-check"></i>
            <span>TIẾP NHẬN Ý KIẾN KHÁCH HÀNG</span>
        </a>
    </div>
    <?php endif; ?>

    <?php if($current_cat == 'home'): ?>
    <div class="flash-sale-wrapper">
        <div class="flash-sale-header">
            <h2><i class="fas fa-bolt"></i> FLASH SALE CHỚP NHOÁNG - SĂN NGAY KẺO HẾT!</h2>
        </div>
        <div class="fs-slider-container" id="fs-slider">
            <div class="fs-track" id="fs-track">
                <?php
                $fs_sql = "SELECT * FROM products WHERE saving > 0 ORDER BY id DESC LIMIT 10";
                $fs_result = $conn->query($fs_sql);
                if ($fs_result && $fs_result->num_rows > 0) {
                    while($fs_item = $fs_result->fetch_assoc()):
                        $sold = ($fs_item['id'] * 7) % 100; if($sold < 10) $sold += 15;
                        $total_stock = 100; $percent_sold = ($sold / $total_stock) * 100;
                ?>
                <div class="fs-item">
                    <div class="fs-discount-tag">-<?php echo $fs_item['saving']; ?>%</div>
                    <img src="<?php echo $fs_item['image']; ?>" alt="Flash Sale Product">
                    <div class="fs-title"><?php echo $fs_item['title']; ?></div>
                    <div class="fs-price-row">
                        <span class="fs-price-current"><?php echo $fs_item['price']; ?></span>
                        <span class="fs-price-old"><?php echo $fs_item['old_price']; ?></span>
                    </div>
                    <button class="fs-add-btn add-to-cart" data-id="<?php echo $fs_item['id']; ?>">Thêm vào giỏ</button>
                    <div class="fs-progress-container">
                        <div class="fs-progress-bar" style="width: <?php echo $percent_sold; ?>%;"></div>
                        <span class="fs-progress-text">Còn lại <?php echo ($total_stock - $sold); ?>/<?php echo $total_stock; ?></span>
                    </div>
                </div>
                <?php 
                    endwhile; 
                }
                ?>
            </div>
        </div>
        <div class="fs-footer">
            <a href="#" class="fs-view-all">XEM TẤT CẢ +</a>
        </div>
    </div>
    <?php endif; ?>

    <section class="product-section">
        <?php 
        foreach ($categories_to_render as $cat_key => $cat_name): 
            if ($current_cat == 'home') {
                $sql = "SELECT * FROM products WHERE category='$cat_key' ORDER BY id DESC LIMIT 10";
            } else {
                $sql = "SELECT * FROM products WHERE category='$cat_key' ORDER BY id DESC";
            }
            $result = $conn->query($sql);
            
            if (($result && $result->num_rows > 0) || $current_cat != 'home'):
        ?>
        
        <div class="cat-block-header">
            <h2><?php echo $cat_name; ?></h2>
            <?php if($current_cat == 'home' && $result->num_rows > 0): ?>
                <div class="cat-tags">
                    <?php 
                    if(isset($fake_tags[$cat_key])) {
                        foreach($fake_tags[$cat_key] as $tag) { echo "<span>$tag</span>"; }
                    }
                    ?>
                    <a href="index.php?category=<?php echo $cat_key; ?>" class="view-all">Xem tất cả <i class="fas fa-angle-double-right"></i></a>
                </div>
            <?php endif; ?>
        </div>

        <div class="product-grid" style="margin-bottom: 50px;">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($product = $result->fetch_assoc()): ?>
                    <div class="product-card">
                        <img src="<?php echo $product['image']; ?>" alt="Product">
                        <div class="product-code">Mã SP: <?php echo $product['code']; ?></div>
                        <div class="product-title"><?php echo $product['title']; ?></div>
                        <div class="product-price"><?php echo $product['price']; ?></div>
                        
                        <?php if(!empty($product['old_price'])): ?>
                        <div class="product-old-price"><del><?php echo $product['old_price']; ?></del> <span class="saving">(Tiết kiệm: <?php echo $product['saving']; ?>%)</span></div>
                        <?php else: ?><div class="product-old-price" style="visibility: hidden;"><del>0đ</del></div><?php endif; ?>

                        <div class="product-actions">
                            <span class="status"><i class="fas fa-check"></i> Còn hàng</span>
                            <span class="add-to-cart" data-id="<?php echo $product['id']; ?>" style="cursor:pointer;"><i class="fas fa-shopping-cart"></i> Thêm vào giỏ</span>
                        </div>

                        <div class="product-popup">
                            <div class="popup-title"><?php echo $product['title']; ?></div>
                            <div class="popup-price-row"><span class="label">Giá bán:</span><span class="popup-price"><?php echo $product['price']; ?></span></div>
                            <div class="popup-row"><span class="label">Bảo hành:</span><span class="popup-text"><?php echo $product['warranty']; ?></span></div>
                            <div class="popup-row"><span class="label">Thông số sản phẩm:</span>
                                <ul class="popup-specs">
                                    <?php $specs_list = !empty($product['specs']) ? explode(',', $product['specs']) : [];
                                    foreach ($specs_list as $spec): ?><li><i class="fas fa-check"></i> <?php echo trim($spec); ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style='grid-column: 1 / -1; text-align: center; color: #666; padding: 40px; background: white; border-radius: 8px;'>Chưa có sản phẩm nào trong danh mục này.</p>
            <?php endif; ?>
        </div>
        <?php 
            endif;
        endforeach; 
        ?>
    </section>

    <div class="floating-contact">
        <a href="https://m.me/your_facebook_page_id" target="_blank" class="float-btn btn-messenger" title="Chat Messenger">
            <img src="https://upload.wikimedia.org/wikipedia/commons/b/be/Facebook_Messenger_logo_2020.svg" alt="Messenger">
        </a>

        <a href="https://zalo.me/09xxxxxxxx" target="_blank" class="float-btn btn-zalo" title="Chat Zalo">
            <img src="https://cdn.haitrieu.com/wp-content/uploads/2022/01/Logo-Zalo-App-Rec.png" alt="Zalo" style="padding: 2px;">
        </a>

        <a href="tel:09xxxxxxxx" class="float-btn btn-phone" title="Gọi ngay">
            <i class="fas fa-phone-alt"></i>
        </a>
    </div>

    <div id="toast"><i class="fas fa-check-circle"></i> Đã thêm vào giỏ hàng thành công!</div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const track = document.getElementById('carousel-track');
            const dots = document.querySelectorAll('.carousel-dots .dot');
            if (track && dots.length > 0) {
                let currentIndex = 0; const totalImages = dots.length;
                function moveToSlide(index) {
                    track.style.transform = `translateX(-${index * 100}%)`;
                    dots.forEach(dot => dot.classList.remove('active')); dots[index].classList.add('active'); currentIndex = index;
                }
                dots.forEach((dot, index) => { dot.addEventListener('click', () => { moveToSlide(index); }); });
                setInterval(() => { let nextIndex = (currentIndex + 1) % totalImages; moveToSlide(nextIndex); }, 5000);
            }

            const fsSlider = document.getElementById('fs-slider');
            const fsTrack = document.getElementById('fs-track');
            if(fsSlider && fsTrack && fsTrack.children.length > 0) {
                fsTrack.innerHTML += fsTrack.innerHTML;
                let scrollPos = 0; let isHovered = false;
                fsSlider.addEventListener('mouseenter', () => isHovered = true);
                fsSlider.addEventListener('mouseleave', () => isHovered = false);
                function autoScroll() {
                    if(!isHovered) {
                        scrollPos += 1;
                        if (scrollPos >= fsTrack.scrollWidth / 2) { scrollPos = 0; }
                        fsSlider.scrollLeft = scrollPos;
                    }
                    requestAnimationFrame(autoScroll);
                }
                requestAnimationFrame(autoScroll);
            }

            function bindAddToCart() {
                const addToCartBtns = document.querySelectorAll('.add-to-cart');
                const cartCountElement = document.querySelector('.fa-shopping-cart').nextElementSibling;
                if(cartCountElement) {
                    addToCartBtns.forEach(btn => { btn.replaceWith(btn.cloneNode(true)); });
                    document.querySelectorAll('.add-to-cart').forEach(btn => {
                        btn.addEventListener('click', function(e) {
                            e.preventDefault(); 
                            let productId = this.getAttribute('data-id');
                            let formData = new FormData(); formData.append('product_id', productId);
                            fetch('cart_action.php', { method: 'POST', body: formData })
                            .then(response => response.json())
                            .then(data => {
                                if(data.status === 'success') {
                                    cartCountElement.innerText = data.total_count;
                                    cartCountElement.classList.remove('cart-bump'); void cartCountElement.offsetWidth; cartCountElement.classList.add('cart-bump');
                                    let toast = document.getElementById("toast"); toast.className = "show";
                                    setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
                                }
                            }).catch(error => console.error('Lỗi thêm giỏ hàng:', error));
                        });
                    });
                }
            }
            bindAddToCart();
        });
    </script>
</body>
</html>