<?php
session_start();
require_once 'products.php';
require_once 'auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_count = array_sum($_SESSION['cart']);

$featured = array_merge(
    array_slice($all_products['rackets'] ?? [], 0, 2),
    array_slice($all_products['shoes'] ?? [], 0, 2)
);

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cửa Hàng Linh Kiện Điện Tử - Trang Chủ</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .category-card:hover {
            transform: translateY(-8px);
        }
        .product-card:hover {
            transform: translateY(-8px);
        }
        .category-card, .product-card {
            transition: all 0.3s ease;
        }
        .gradient-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
        .gradient-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .gradient-purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
        .gradient-orange { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); }
        /* Menu Dropdown Styles */
        .dropdown-menu {
            animation: fadeIn 0.2s ease-in-out;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .group:hover .dropdown-menu {
            display: block;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-green-50">
    <!-- Header -->
    <header class="bg-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-4 lg:space-x-8">
                    <!-- Mobile Menu Button -->
                    <button id="mobileMenuBtn" class="lg:hidden text-gray-700 hover:text-blue-600 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <h1 class="text-xl lg:text-2xl font-bold bg-gradient-to-r from-blue-600 to-green-600 bg-clip-text text-transparent">
                        ELECTRONICS STORE⚡
                    </h1>
                    <nav class="hidden lg:flex space-x-6 items-center">
                        <a href="index.php" class="text-blue-600 font-semibold hover:text-blue-700 transition">Trang chủ</a>
                        <!-- Menu Danh mục Dropdown -->
                        <div class="relative group">
                            <button class="flex items-center text-gray-700 hover:text-blue-600 transition font-medium">
                                <span>Danh mục</span>
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute left-0 mt-2 w-64 bg-white rounded-lg shadow-xl py-2 hidden group-hover:block z-50 border border-gray-200 dropdown-menu">
                                <?php foreach ($categories as $id => $cat): ?>
                                    <a href="category.php?id=<?= $id ?>" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition">
                                        <span class="text-xl mr-3"><?= $cat['icon'] ?></span>
                                        <span class="font-medium"><?= $cat['name'] ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </nav>
                </div>
                <div class="flex items-center space-x-4">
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
                                <div id="userMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-2 hidden z-50 border border-gray-200">
                                    <a href="my_orders.php" class="block px-4 py-2 text-sm text-blue-600 hover:bg-blue-50 font-semibold flex items-center">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                        </svg>
                                        Đơn hàng của tôi
                                    </a>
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

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="lg:hidden fixed inset-0 bg-black bg-opacity-50 z-40 hidden">
        <div class="bg-white w-64 h-full shadow-xl transform transition-transform">
            <div class="p-4 border-b">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-gray-800">Menu</h2>
                    <button id="closeMobileMenu" class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <nav class="p-4 space-y-2">
                <a href="index.php" class="block px-4 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition font-medium">
                    Trang chủ
                </a>
                <div class="border-t my-2"></div>
                <div class="px-4 py-2 text-sm font-semibold text-gray-500 uppercase">Danh mục</div>
                <?php foreach ($categories as $id => $cat): ?>
                    <a href="category.php?id=<?= $id ?>" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-lg transition">
                        <span class="text-xl mr-3"><?= $cat['icon'] ?></span>
                        <span><?= $cat['name'] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>

    <!-- Thông báo -->
    <?php if (isset($_GET['message']) && $_GET['message'] === 'logout_success'): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-md">
                <div class="flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <p class="font-semibold">Đăng xuất thành công! Bạn đã đăng xuất khỏi tài khoản.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Hero Banner -->
    <div class="gradient-blue text-white py-20 px-4">
        <div class="max-w-7xl mx-auto text-center">
            <h2 class="text-5xl font-bold mb-4">⚡ Chuyên Linh Kiện Điện Tử Chính Hãng</h2>
            <p class="text-xl mb-8 opacity-90">Resistor - Capacitor - IC - Transistor | Giảm giá lên đến 30%</p>
            <button class="bg-white text-blue-600 px-8 py-3 rounded-full font-semibold hover:shadow-2xl hover:scale-105 transition transform">
                Xem ngay
            </button>
        </div>
    </div>

    <!-- Categories -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h3 class="text-3xl font-bold text-gray-800 mb-8 text-center">Danh Mục Sản Phẩm</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($categories as $id => $category): ?>
                <a href="category.php?id=<?= $id ?>" class="category-card gradient-<?= $category['color'] ?> text-white rounded-2xl p-8 shadow-lg hover:shadow-2xl block">
                    <div class="text-6xl mb-4 text-center"><?= $category['icon'] ?></div>
                    <h4 class="text-xl font-bold mb-2 text-center"><?= $category['name'] ?></h4>
                    <div class="flex items-center justify-center text-sm opacity-90">
                        Xem thêm
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Featured Products -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 bg-gray-50 rounded-3xl">
        <h3 class="text-3xl font-bold text-gray-800 mb-8 text-center">Sản Phẩm Nổi Bật</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($featured as $product): ?>
                <div class="product-card bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl">
                    <a href="product_detail.php?id=<?= $product['id'] ?>" class="block">
                        <div class="relative overflow-hidden">
                            <img src="<?= $product['image'] ?>" alt="<?= $product['name'] ?>" class="w-full h-48 object-cover">
                            <span class="absolute top-4 left-4 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
                                Hot
                            </span>
                        </div>
                    </a>
                    <div class="p-4">
                        <a href="product_detail.php?id=<?= $product['id'] ?>" class="block hover:text-blue-600 transition">
                            <h4 class="text-lg font-bold text-gray-800 mb-1"><?= $product['name'] ?></h4>
                        </a>
                        <p class="text-sm text-gray-600 mb-2"><?= $product['desc'] ?></p>
                        <div class="flex items-center mb-3">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <svg class="w-4 h-4 <?= $i < floor($product['rating']) ? 'text-yellow-400 fill-current' : 'text-gray-300' ?>" viewBox="0 0 24 24">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                            <?php endfor; ?>
                            <span class="ml-2 text-sm text-gray-600">(<?= $product['rating'] ?>)</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xl font-bold text-blue-600"><?= number_format($product['price']) ?>đ</span>
                            <form action="add_to_cart.php" method="POST" class="inline">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <button type="submit" class="bg-gradient-to-r from-blue-600 to-green-600 text-white px-4 py-2 rounded-full text-sm font-semibold hover:shadow-lg hover:scale-105 transition transform">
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
                    <h5 class="text-xl font-bold mb-4">ELECTRONICS STORE</h5>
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

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const closeMobileMenu = document.getElementById('closeMobileMenu');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.remove('hidden');
            });
        }
        
        if (closeMobileMenu) {
            closeMobileMenu.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
            });
        }
        
        // Close menu when clicking outside
        if (mobileMenu) {
            mobileMenu.addEventListener('click', (e) => {
                if (e.target === mobileMenu) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>