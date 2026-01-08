    <?php
    require_once '../auth.php';
    requireAdmin();
    require_once '../config.php';


    $conn = getDBConnection();


    $result = $conn->query("SELECT SUM(final_amount) as total FROM orders WHERE status != 'cancelled'");
    $total_revenue = $result ? floatval($result->fetch_assoc()['total'] ?? 0) : 0;


    $result = $conn->query("SELECT SUM(final_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'");
    $today_revenue = $result ? floatval($result->fetch_assoc()['total'] ?? 0) : 0;


    $result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status != 'cancelled'");
    $total_orders = $result ? intval($result->fetch_assoc()['count'] ?? 0) : 0;


    $result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()");
    $today_orders = $result ? intval($result->fetch_assoc()['count'] ?? 0) : 0;


    $result = $conn->query("SELECT COUNT(*) as count FROM products");
    $total_products = $result ? intval($result->fetch_assoc()['count'] ?? 0) : 0;


    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
    $total_users = $result ? intval($result->fetch_assoc()['count'] ?? 0) : 0;


    $recent_orders = [];
    $result = $conn->query("SELECT o.*, u.username 
                            FROM orders o 
                            LEFT JOIN users u ON o.user_id = u.id 
                            ORDER BY o.created_at DESC 
                            LIMIT 10");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $recent_orders[] = $row;
        }
    }


    $top_products = [];
    $result = $conn->query("SELECT p.id, p.name, p.price, SUM(oi.quantity) as total_sold, SUM(oi.subtotal) as revenue
                            FROM order_items oi
                            JOIN orders o ON oi.order_id = o.id
                            JOIN products p ON oi.product_id = p.id
                            WHERE o.status != 'cancelled'
                            GROUP BY p.id
                            ORDER BY total_sold DESC
                            LIMIT 5");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $top_products[] = $row;
        }
    }

    closeDBConnection($conn);
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Quản trị - Dashboard</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <style>
            .gradient-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
            .gradient-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
            .gradient-purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
            .gradient-orange { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); }
        </style>
    </head>
    <body class="bg-gray-100">
        <!-- Header -->
        <header class="bg-white shadow-md sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center space-x-8">
                        <a href="../index.php" class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-green-600 bg-clip-text text-transparent">
                            ⚡ ELECTRONICS STORE
                        </a>
                        <nav class="hidden lg:flex space-x-6">
                            <a href="dashboard.php" class="text-blue-600 font-semibold">Dashboard</a>
                            <a href="products.php" class="text-gray-700 hover:text-blue-600">Sản phẩm</a>
                            <a href="orders.php" class="text-gray-700 hover:text-blue-600">Đơn hàng</a>
                            <a href="promotions.php" class="text-gray-700 hover:text-blue-600">Giảm giá</a>
                            <a href="images.php" class="text-gray-700 hover:text-blue-600">Quản lý Ảnh</a>
                        </nav>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="../index.php" class="text-gray-700 hover:text-blue-600">Về trang chủ</a>
                        <a href="../logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">Đăng xuất</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">📊 Dashboard - Tổng quan</h1>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Revenue -->
                <div class="gradient-blue text-white rounded-2xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-200 text-sm mb-1">Tổng doanh số</p>
                            <p class="text-3xl font-bold"><?= number_format($total_revenue) ?>đ</p>
                        </div>
                        <div class="text-4xl">💰</div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-blue-400">
                        <p class="text-sm text-blue-200">Hôm nay: <?= number_format($today_revenue) ?>đ</p>
                    </div>
                </div>

                <!-- Total Orders -->
                <div class="gradient-green text-white rounded-2xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-200 text-sm mb-1">Tổng đơn hàng</p>
                            <p class="text-3xl font-bold"><?= $total_orders ?></p>
                        </div>
                        <div class="text-4xl">📦</div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-green-400">
                        <p class="text-sm text-green-200">Hôm nay: <?= $today_orders ?> đơn</p>
                    </div>
                </div>

                <!-- Total Products -->
                <div class="gradient-purple text-white rounded-2xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-200 text-sm mb-1">Tổng sản phẩm</p>
                            <p class="text-3xl font-bold"><?= $total_products ?></p>
                        </div>
                        <div class="text-4xl">🏸</div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-purple-400">
                        <a href="products.php" class="text-sm text-purple-200 hover:underline">Quản lý →</a>
                    </div>
                </div>

                <!-- Total Users -->
                <div class="gradient-orange text-white rounded-2xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-200 text-sm mb-1">Tổng người dùng</p>
                            <p class="text-3xl font-bold"><?= $total_users ?></p>
                        </div>
                        <div class="text-4xl">👥</div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-orange-400">
                        <p class="text-sm text-orange-200">Người dùng đã đăng ký</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Recent Orders -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-gray-800">Đơn hàng gần đây</h2>
                        <a href="orders.php" class="text-blue-600 hover:underline text-sm">Xem tất cả →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-2">ID</th>
                                    <th class="text-left py-3 px-2">Khách hàng</th>
                                    <th class="text-left py-3 px-2">Tổng tiền</th>
                                    <th class="text-left py-3 px-2">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_orders)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-gray-500">Chưa có đơn hàng nào</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                                            <td class="py-3 px-2">#<?= $order['id'] ?></td>
                                            <td class="py-3 px-2"><?= htmlspecialchars($order['customer_name']) ?></td>
                                            <td class="py-3 px-2 font-semibold"><?= number_format($order['final_amount']) ?>đ</td>
                                            <td class="py-3 px-2">
                                                <span class="px-2 py-1 rounded-full text-xs <?php
                                                    switch($order['status']) {
                                                        case 'completed': echo 'bg-green-100 text-green-800'; break;
                                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                                        default: echo 'bg-blue-100 text-blue-800';
                                                    }
                                                ?>">
                                                    <?php
                                                        $status_names = [
                                                            'pending' => 'Chờ xử lý',
                                                            'confirmed' => 'Đã xác nhận',
                                                            'processing' => 'Đang xử lý',
                                                            'shipping' => 'Đang giao',
                                                            'completed' => 'Hoàn thành',
                                                            'cancelled' => 'Đã hủy'
                                                        ];
                                                        echo $status_names[$order['status']] ?? $order['status'];
                                                    ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Products -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-gray-800">Sản phẩm bán chạy</h2>
                        <a href="products.php" class="text-blue-600 hover:underline text-sm">Xem tất cả →</a>
                    </div>
                    <div class="space-y-4">
                        <?php if (empty($top_products)): ?>
                            <p class="text-center py-4 text-gray-500">Chưa có dữ liệu bán hàng</p>
                        <?php else: ?>
                            <?php foreach ($top_products as $product): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                    <div class="flex-1">
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($product['name']) ?></p>
                                        <p class="text-sm text-gray-600">Đã bán: <?= $product['total_sold'] ?> sản phẩm</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-blue-600"><?= number_format($product['revenue']) ?>đ</p>
                                        <p class="text-xs text-gray-500">Doanh thu</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>

