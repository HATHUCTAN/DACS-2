<?php
session_start();
require_once 'products.php';
require_once 'auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$category_id = isset($_GET['id']) ? $_GET['id'] : 'rackets';

if (!isset($categories[$category_id])) {
    header('Location: index.php');
    exit;
}

$current_category = $categories[$category_id];
$category_products = $all_products[$category_id];

$cart_count = array_sum($_SESSION['cart']);

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'default';
if ($sort == 'price_asc') {
    usort($category_products, function($a, $b) { return $a['price'] - $b['price']; });
} elseif ($sort == 'price_desc') {
    usort($category_products, function($a, $b) { return $b['price'] - $a['price']; });
} elseif ($sort == 'rating') {
    usort($category_products, function($a, $b) { return $b['rating'] - $a['rating']; });
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $current_category['name'] ?> - Electronics Store</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .product-card:hover {
            transform: translateY(-8px);
        }
        .product-card {
            transition: all 0.3s ease;
        }
        .gradient-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .gradient-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .gradient-purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
        .gradient-orange { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="index.php" class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-green-600 bg-clip-text text-transparent">
                        ⚡ ELECTRONICS STORE
                    </a>
                    <nav class="hidden lg:flex space-x-6 items-center">
                        <a href="index.php" class="text-gray-700 hover:text-blue-600 transition">Trang chủ</a>
                        <!-- Menu Danh mục Dropdown -->
                        <div class="relative group">
                            <button class="flex items-center <?= in_array($category_id, array_keys($categories)) ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600' ?> transition font-medium">
                                <span>Danh mục</span>
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute left-0 mt-2 w-64 bg-white rounded-lg shadow-xl py-2 hidden group-hover:block z-50 border border-gray-200">
                                <?php foreach ($categories as $id => $cat): ?>
                                    <a href="category.php?id=<?= $id ?>" class="flex items-center px-4 py-3 <?= $id == $category_id ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-blue-50 hover:text-blue-600' ?> transition">
                                        <span class="text-xl mr-3"><?= $cat['icon'] ?></span>
                                        <span class="font-medium"><?= $cat['name'] ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </nav>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Search Box -->
                    <form action="search.php" method="GET" class="hidden md:flex items-center bg-gray-100 rounded-full px-4 py-2 flex-1 max-w-md">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input 
                            type="text" 
                            name="q" 
                            placeholder="Tìm kiếm sản phẩm..." 
                            class="bg-transparent outline-none flex-1"
                            value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>"
                        >
                        <button type="submit" class="text-blue-600 hover:text-blue-700 font-medium ml-2">
                            Tìm
                        </button>
                    </form>
                    
                    <a href="cart.php" class="relative hover:scale-110 transition">
                        <svg class="w-6 h-6 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-blue-600 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                                <?= $cart_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                        <!-- User đã đăng nhập -->
                        <div class="flex items-center space-x-3">
                            <div class="relative group">
                                <div class="flex items-center space-x-2 cursor-pointer hover:scale-110 transition" onclick="document.getElementById('userMenu').classList.toggle('hidden')">
                                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-white font-semibold text-sm">
                                        <?= strtoupper(substr($_SESSION['full_name'] ?? $_SESSION['username'], 0, 1)) ?>
                                    </div>
                                    <span class="hidden md:block text-sm font-medium text-gray-700">
                                        <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?>
                                        <?php if (isAdmin()): ?>
                                            <span class="ml-1 px-2 py-0.5 text-xs bg-red-500 text-white rounded-full">Admin</span>
                                        <?php endif; ?>
                                    </span>
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </div>
                                <!-- Dropdown menu -->
                                <div id="userMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-2 hidden z-50 border border-gray-200">
                                    <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 flex items-center">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                        </svg>
                                        Tài khoản của tôi
                                    </a>
                                    <?php if (isAdmin()): ?>
                                        <a href="admin/dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 flex items-center">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            🔧 Quản trị
                                        </a>
                                    <?php endif; ?>
                                    <div class="border-t border-gray-200 my-1"></div>
                                    <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium flex items-center">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                        </svg>
                                        Đăng xuất
                                    </a>
                                </div>
                            </div>
                            <!-- Nút đăng xuất rõ ràng -->
                            <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition flex items-center space-x-1 text-sm font-medium">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span class="hidden sm:inline">Đăng xuất</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Chưa đăng nhập -->
                        <div class="flex items-center space-x-3">
                            <a href="login.php" class="text-gray-700 hover:text-blue-600 font-medium transition">
                                Đăng nhập
                            </a>
                            <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-full font-medium hover:bg-blue-700 transition">
                                Đăng ký
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Breadcrumb -->
    <div class="bg-white py-4 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center text-sm text-gray-600">
                <a href="index.php" class="hover:text-blue-600">Trang chủ</a>
                <svg class="w-4 h-4 mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
                <span class="text-blue-600 font-semibold"><?= $current_category['name'] ?></span>
            </div>
        </div>
    </div>

    <!-- Category Header -->
    <div class="gradient-<?= $current_category['color'] ?> text-white py-12 px-4">
        <div class="max-w-7xl mx-auto text-center">
            <div class="text-6xl mb-4"><?= $current_category['icon'] ?></div>
            <h2 class="text-4xl font-bold mb-2"><?= $current_category['name'] ?></h2>
            <p class="text-lg opacity-90">Chất lượng cao - Giá tốt nhất thị trường</p>
        </div>
    </div>

    <!-- Products -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex items-center justify-between mb-8">
            <h3 class="text-2xl font-bold text-gray-800">
                <?= count($category_products) ?> sản phẩm
            </h3>
            <form method="GET" action="" class="flex items-center">
                <input type="hidden" name="id" value="<?= $category_id ?>">
                <label class="mr-2 text-gray-700">Sắp xếp:</label>
                <select name="sort" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-4 py-2 outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="default" <?= $sort == 'default' ? 'selected' : '' ?>>Mặc định</option>
                    <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                    <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                    <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
                </select>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($category_products as $product): ?>
                <div class="product-card bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl">
                    <a href="product_detail.php?id=<?= $product['id'] ?>" class="block">
                        <div class="relative overflow-hidden">
                            <img src="<?= $product['image'] ?>" alt="<?= $product['name'] ?>" class="w-full h-56 object-cover">
                            <span class="absolute top-4 left-4 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                -20%
                            </span>
                        </div>
                    </a>
                    <div class="p-5">
                        <a href="product_detail.php?id=<?= $product['id'] ?>" class="block hover:text-blue-600 transition">
                            <h4 class="text-xl font-bold text-gray-800 mb-2"><?= $product['name'] ?></h4>
                        </a>
                        <p class="text-sm text-gray-600 mb-3"><?= $product['desc'] ?></p>
                        <div class="flex items-center mb-3">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <svg class="w-4 h-4 <?= $i < floor($product['rating']) ? 'text-yellow-400 fill-current' : 'text-gray-300' ?>" viewBox="0 0 24 24">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            <?php endfor; ?>
                            <span class="ml-2 text-sm text-gray-600">(<?= $product['rating'] ?>)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-2xl font-bold text-blue-600"><?= number_format($product['price']) ?>đ</span>
                            <form action="add_to_cart.php" method="POST" class="inline">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="category_id" value="<?= $category_id ?>">
                                <button type="submit" class="bg-gradient-to-r from-blue-600 to-green-600 text-white px-5 py-2 rounded-full text-sm font-semibold hover:shadow-lg hover:scale-105 transition transform">
                                    Thêm vào giỏ
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h5 class="text-xl font-bold mb-4">⚡ ELECTRONICS STORE</h5>
                    <p class="text-gray-400">Chuyên cung cấp linh kiện điện tử chính hãng</p>
                </div>
                <div>
                    <h6 class="font-semibold mb-4">Danh mục</h6>
                    <ul class="space-y-2 text-gray-400">
                        <?php foreach ($categories as $id => $cat): ?>
                            <li>
                                <a href="category.php?id=<?= $id ?>" class="hover:text-white transition">
                                    <?= $cat['name'] ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div>
                    <h6 class="font-semibold mb-4">Hỗ trợ</h6>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#" class="hover:text-white transition">Chính sách đổi trả</a></li>
                        <li><a href="#" class="hover:text-white transition">Hướng dẫn mua hàng</a></li>
                        <li><a href="#" class="hover:text-white transition">Bảo hành sản phẩm</a></li>
                    </ul>
                </div>
                <div>
                    <h6 class="font-semibold mb-4">Liên hệ</h6>
                    <ul class="space-y-2 text-gray-400">
                        <li>📧 support@electronics.vn</li>
                        <li>📞 Hotline: 1900 xxxx</li>
                        <li>📍 Đà Nẵng, Việt Nam</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2025 Electronics Store. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>