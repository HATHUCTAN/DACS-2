<?php
session_start();
require_once 'config.php';
require_once 'products.php';
require_once 'auth.php';

$error_message = '';


if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


if (isset($_POST['action']) && in_array($_POST['action'], ['increase', 'decrease', 'remove'], true)) {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($_POST['action'] === 'increase') {
        $_SESSION['cart'][$product_id]++;
    } elseif ($_POST['action'] === 'decrease') {
        if ($_SESSION['cart'][$product_id] > 1) {
            $_SESSION['cart'][$product_id]--;
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
    } elseif ($_POST['action'] === 'remove') {
        unset($_SESSION['cart'][$product_id]);
    }
    
    header('Location: cart.php');
    exit;
}

$cart_items = [];
$total = 0;

foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $product = getProductById($product_id);
    if ($product) {
        $product['quantity'] = $quantity;
        $product['subtotal'] = $product['price'] * $quantity;
        $cart_items[] = $product;
        $total += $product['subtotal'];
    }
}

$cart_count = array_sum($_SESSION['cart']);
$shipping_fee = $total > 0 ? 30000 : 0;
$final_total = $total + $shipping_fee;

$qr_payment_image = 'uploads/images/payment_qr.png';
$qr_payment_fallback = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=ELECTRONICS%20STORE%20THANH%20TOAN';
$qr_image_url = file_exists($qr_payment_image) ? $qr_payment_image : $qr_payment_fallback;
$qr_note = 'Nội dung: Thanh toán đơn hàng Electronics Store';

if (isset($_POST['action']) && $_POST['action'] === 'mark_paid') {
    if (empty($cart_items)) {
        header('Location: cart.php');
        exit;
    }
    
    $conn = getDBConnection();
    $conn->begin_transaction();
    try {
        $user_id = isLoggedIn() ? intval($_SESSION['user_id']) : null;
        $customer_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Khách vãng lai';
        $customer_email = $_SESSION['email'] ?? 'guest@example.com';
        $customer_phone = $_SESSION['phone'] ?? '';
        $customer_address = '';
        $discount_amount = 0;
        $status = 'pending'; // Đơn hàng chờ admin xác nhận
        $payment_method = 'QR';
        $notes = 'Thanh toán QR thủ công - Chờ admin xác nhận';
        
        $sql_order = "INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, customer_address, total_amount, shipping_fee, discount_amount, final_amount, status, payment_method, notes) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_order = $conn->prepare($sql_order);
        $stmt_order->bind_param(
            "isssssdddsss",
            $user_id,
            $customer_name,
            $customer_email,
            $customer_phone,
            $customer_address,
            $total,
            $shipping_fee,
            $discount_amount,
            $final_total,
            $status,
            $payment_method,
            $notes
        );
        if (!$stmt_order->execute()) {
            throw new Exception($stmt_order->error);
        }
        $order_id = $conn->insert_id;
        $stmt_order->close();
        
        $sql_item = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);
        foreach ($cart_items as $item) {
            $stmt_item->bind_param(
                "iisdid",
                $order_id,
                $item['id'],
                $item['name'],
                $item['price'],
                $item['quantity'],
                $item['subtotal']
            );
            if (!$stmt_item->execute()) {
                throw new Exception($stmt_item->error);
            }
        }
        $stmt_item->close();
        
        $conn->commit();
        $_SESSION['cart'] = [];
        header('Location: cart.php?paid=1');
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = 'Không thể ghi nhận đơn hàng: ' . $e->getMessage();
    } finally {
        closeDBConnection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - Electronics Store</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .gradient-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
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
                            <button class="flex items-center text-gray-700 hover:text-blue-600 transition font-medium">
                                <span>Danh mục</span>
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute left-0 mt-2 w-64 bg-white rounded-lg shadow-xl py-2 hidden group-hover:block z-50 border border-gray-200">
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
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                <span class="text-blue-600 font-semibold">Giỏ hàng</span>
            </div>
        </div>
    </div>

    <!-- Cart Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h2 class="text-3xl font-bold text-gray-800 mb-8">🛒 Giỏ hàng của bạn</h2>

        <?php if (isset($_GET['paid']) && $_GET['paid'] == 1): ?>
            <div class="mb-6 p-4 bg-yellow-100 border border-yellow-300 text-yellow-800 rounded-lg flex items-start space-x-3">
                <svg class="w-5 h-5 mt-0.5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div>
                    <p class="font-semibold">Đơn hàng đã được tạo thành công!</p>
                    <p class="text-sm text-yellow-700">Đơn hàng của bạn đang chờ admin xác nhận. Vui lòng chờ trong giây lát, chúng tôi sẽ xác nhận đơn hàng sớm nhất có thể.</p>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-300 text-red-800 rounded-lg flex items-start space-x-3">
                <svg class="w-5 h-5 mt-0.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <p class="font-semibold">Có lỗi khi ghi nhận đơn hàng</p>
                    <p class="text-sm text-red-700"><?= htmlspecialchars($error_message) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <!-- Empty Cart -->
            <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                <div class="text-6xl mb-4">🛒</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Giỏ hàng trống</h3>
                <p class="text-gray-600 mb-6">Bạn chưa có sản phẩm nào trong giỏ hàng</p>
                <a href="index.php" class="inline-block bg-gradient-to-r from-blue-600 to-green-600 text-white px-8 py-3 rounded-full font-semibold hover:shadow-lg hover:scale-105 transition transform">
                    Tiếp tục mua sắm
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cart Items -->
                <div class="lg:col-span-2 space-y-4">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="bg-white rounded-2xl shadow-lg p-6 flex items-center space-x-6">
                            <img src="<?= $item['image'] ?>" alt="<?= $item['name'] ?>" class="w-24 h-24 object-cover rounded-lg">
                            
                            <div class="flex-1">
                                <h4 class="text-lg font-bold text-gray-800 mb-1"><?= $item['name'] ?></h4>
                                <p class="text-sm text-gray-600 mb-2"><?= $item['desc'] ?></p>
                                <p class="text-xl font-bold text-blue-600"><?= number_format($item['price']) ?>đ</p>
                            </div>

                            <div class="flex items-center space-x-3">
                                <form action="" method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="action" value="decrease">
                                    <button type="submit" class="w-8 h-8 bg-gray-200 hover:bg-gray-300 rounded-full flex items-center justify-center transition">
                                        <svg class="w-4 h-4 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                        </svg>
                                    </button>
                                </form>

                                <span class="w-12 text-center font-semibold text-gray-800"><?= $item['quantity'] ?></span>

                                <form action="" method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="action" value="increase">
                                    <button type="submit" class="w-8 h-8 bg-blue-600 hover:bg-blue-700 rounded-full flex items-center justify-center transition">
                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>

                            <div class="text-right">
                                <p class="text-lg font-bold text-gray-800 mb-2"><?= number_format($item['subtotal']) ?>đ</p>
                                <form action="" method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <button type="submit" class="text-red-500 hover:text-red-700 transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Order Summary -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-24">
                        <h3 class="text-xl font-bold text-gray-800 mb-6">Tóm tắt đơn hàng</h3>
                        
                        <div class="space-y-3 mb-6">
                            <div class="flex items-center justify-between text-gray-700">
                                <span>Tạm tính</span>
                                <span class="font-semibold"><?= number_format($total) ?>đ</span>
                            </div>
                            <div class="flex items-center justify-between text-gray-700">
                                <span>Phí vận chuyển</span>
                                <span class="font-semibold"><?= number_format($shipping_fee) ?>đ</span>
                            </div>
                            <div class="border-t border-gray-200 pt-3">
                                <div class="flex items-center justify-between text-lg font-bold text-gray-800">
                                    <span>Tổng cộng</span>
                                    <span class="text-blue-600"><?= number_format($final_total) ?>đ</span>
                                </div>
                            </div>
                        </div>

                        <button type="button" onclick="openPaymentModal()" class="w-full gradient-blue text-white py-3 rounded-full font-semibold hover:shadow-lg hover:scale-105 transition transform mb-3">
                            Thanh toán
                        </button>
                        
                        <a href="index.php" class="block text-center text-blue-600 hover:text-blue-700 font-semibold transition">
                            Tiếp tục mua sắm
                        </a>

                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <div class="flex items-center text-sm text-gray-600 mb-2">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Miễn phí vận chuyển cho đơn từ 500k
                            </div>
                            <div class="flex items-center text-sm text-gray-600 mb-2">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Đổi trả trong 7 ngày
                            </div>
                            <div class="flex items-center text-sm text-gray-600">
                                <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Bảo hành chính hãng
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal thanh toán QR -->
    <div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center px-4 hidden z-50">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 relative">
            <button type="button" onclick="closePaymentModal()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            <h3 class="text-xl font-bold text-gray-800 mb-3 text-center">Quét mã QR để thanh toán</h3>
            <p class="text-sm text-gray-600 mb-4 text-center">Sử dụng ứng dụng ngân hàng/VNPAY để quét mã</p>

            <div class="bg-gray-50 rounded-xl p-4 flex flex-col items-center space-y-3 border border-gray-100">
                <div class="w-64 h-64 bg-white rounded-xl flex items-center justify-center border border-gray-200">
                    <img src="<?= htmlspecialchars($qr_image_url) ?>" alt="QR Thanh toán" class="max-w-full max-h-full rounded-lg">
                </div>
                <div class="text-center">
                    <p class="text-sm text-gray-700 font-semibold"><?= htmlspecialchars($qr_note) ?></p>
                    <p class="text-xs text-gray-500">Vui lòng giữ nguyên nội dung chuyển khoản để hệ thống xác nhận nhanh</p>
                </div>
            </div>

            <form method="POST" class="mt-5 space-y-3">
                <input type="hidden" name="action" value="mark_paid">
                <button type="submit" class="w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition shadow-md">
                    ✅ Đã thanh toán
                </button>
                <button type="button" onclick="closePaymentModal()" class="w-full bg-gray-100 text-gray-700 py-3 rounded-xl font-semibold hover:bg-gray-200 transition">
                    Đóng
                </button>
            </form>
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

    <script>
        function openPaymentModal() {
            document.getElementById('paymentModal').classList.remove('hidden');
        }
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
        }
    </script>
</body>
</html>