<?php
require_once '../auth.php';
requireAdmin();

require_once '../config.php';

$conn = getDBConnection();
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $sql = "UPDATE orders SET status=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $order_id);
    
    if ($stmt->execute()) {
        $message = 'Đã cập nhật trạng thái đơn hàng thành công!';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}


$status_filter = $_GET['status'] ?? 'all';


$total_revenue = 0;
$sql_revenue = "SELECT SUM(final_amount) as total FROM orders WHERE status != 'cancelled'";
$result = $conn->query($sql_revenue);
if ($result) {
    $total_revenue = floatval($result->fetch_assoc()['total'] ?? 0);
}


$month_revenue = 0;
$sql_month = "SELECT SUM(final_amount) as total FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status != 'cancelled'";
$result = $conn->query($sql_month);
if ($result) {
    $month_revenue = floatval($result->fetch_assoc()['total'] ?? 0);
}


$orders = [];
$sql = "SELECT o.*, u.username 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id";
        
if ($status_filter !== 'all') {
    $sql .= " WHERE o.status = ?";
    $sql .= " ORDER BY o.created_at DESC";
    $stmt_orders = $conn->prepare($sql);
    $stmt_orders->bind_param("s", $status_filter);
    $stmt_orders->execute();
    $result = $stmt_orders->get_result();
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    $stmt_orders->close();
} else {
    $sql .= " ORDER BY o.created_at DESC";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
}

$order_detail = null;
if (isset($_GET['view'])) {
    $order_id = intval($_GET['view']);
    $sql = "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $order_detail = $result->fetch_assoc();
        
        // Lấy chi tiết sản phẩm trong đơn hàng
        $order_items = [];
        $sql_items = "SELECT * FROM order_items WHERE order_id = ?";
        $stmt_items = $conn->prepare($sql_items);
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $result_items = $stmt_items->get_result();
        if ($result_items && $result_items->num_rows > 0) {
            while ($item = $result_items->fetch_assoc()) {
                $order_items[] = $item;
            }
        }
        $stmt_items->close();
    }
    $stmt->close();
}

closeDBConnection($conn);

$status_names = [
    'pending' => 'Chờ xử lý',
    'confirmed' => 'Đã xác nhận',
    'processing' => 'Đang xử lý',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy'
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Đơn hàng - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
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
                        <a href="dashboard.php" class="text-gray-700 hover:text-blue-600">Dashboard</a>
                        <a href="products.php" class="text-gray-700 hover:text-blue-600">Sản phẩm</a>
                        <a href="orders.php" class="text-blue-600 font-semibold">Đơn hàng</a>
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

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-bold text-gray-800">📦 Quản lý Đơn hàng & Doanh số</h1>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Thống kê doanh số -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-2xl p-6 shadow-lg">
                <p class="text-blue-200 text-sm mb-2">Tổng doanh số</p>
                <p class="text-3xl font-bold"><?= number_format($total_revenue) ?>đ</p>
            </div>
            <div class="bg-gradient-to-r from-green-500 to-green-600 text-white rounded-2xl p-6 shadow-lg">
                <p class="text-green-200 text-sm mb-2">Doanh số tháng này</p>
                <p class="text-3xl font-bold"><?= number_format($month_revenue) ?>đ</p>
            </div>
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-2xl p-6 shadow-lg">
                <p class="text-purple-200 text-sm mb-2">Tổng số đơn hàng</p>
                <p class="text-3xl font-bold"><?= count($orders) ?></p>
            </div>
        </div>

        <!-- Chi tiết đơn hàng (Modal) -->
        <?php if ($order_detail): ?>
            <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4" id="orderModal">
                <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-2xl font-bold text-gray-800">Chi tiết đơn hàng #<?= $order_detail['id'] ?></h2>
                            <a href="orders.php" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <h3 class="font-semibold text-gray-700 mb-2">Thông tin khách hàng</h3>
                                <p class="text-gray-600"><strong>Tên:</strong> <?= htmlspecialchars($order_detail['customer_name']) ?></p>
                                <p class="text-gray-600"><strong>Email:</strong> <?= htmlspecialchars($order_detail['customer_email']) ?></p>
                                <p class="text-gray-600"><strong>Điện thoại:</strong> <?= htmlspecialchars($order_detail['customer_phone']) ?></p>
                                <p class="text-gray-600"><strong>Địa chỉ:</strong> <?= htmlspecialchars($order_detail['customer_address']) ?></p>
                                <?php if ($order_detail['username']): ?>
                                    <p class="text-gray-600"><strong>Username:</strong> <?= htmlspecialchars($order_detail['username']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-700 mb-2">Thông tin đơn hàng</h3>
                                <p class="text-gray-600"><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($order_detail['created_at'])) ?></p>
                                <p class="text-gray-600"><strong>Trạng thái:</strong> 
                                    <span class="px-2 py-1 rounded-full text-xs <?php
                                        switch($order_detail['status']) {
                                            case 'completed': echo 'bg-green-100 text-green-800'; break;
                                            case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                            default: echo 'bg-blue-100 text-blue-800';
                                        }
                                    ?>">
                                        <?= $status_names[$order_detail['status']] ?>
                                    </span>
                                </p>
                                <p class="text-gray-600"><strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order_detail['payment_method'] ?? 'Chưa chọn') ?></p>
                            </div>
                        </div>

                        <div class="mb-6">
                            <h3 class="font-semibold text-gray-700 mb-4">Sản phẩm trong đơn hàng</h3>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left">Sản phẩm</th>
                                            <th class="px-4 py-2 text-left">Giá</th>
                                            <th class="px-4 py-2 text-left">Số lượng</th>
                                            <th class="px-4 py-2 text-left">Thành tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td class="px-4 py-2"><?= htmlspecialchars($item['product_name']) ?></td>
                                                <td class="px-4 py-2"><?= number_format($item['product_price']) ?>đ</td>
                                                <td class="px-4 py-2"><?= $item['quantity'] ?></td>
                                                <td class="px-4 py-2 font-semibold"><?= number_format($item['subtotal']) ?>đ</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="bg-gray-50">
                                        <tr>
                                            <td colspan="3" class="px-4 py-2 text-right font-semibold">Tạm tính:</td>
                                            <td class="px-4 py-2 font-semibold"><?= number_format($order_detail['total_amount']) ?>đ</td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="px-4 py-2 text-right">Phí vận chuyển:</td>
                                            <td class="px-4 py-2"><?= number_format($order_detail['shipping_fee']) ?>đ</td>
                                        </tr>
                                        <?php if ($order_detail['discount_amount'] > 0): ?>
                                            <tr>
                                                <td colspan="3" class="px-4 py-2 text-right text-green-600">Giảm giá:</td>
                                                <td class="px-4 py-2 text-green-600">-<?= number_format($order_detail['discount_amount']) ?>đ</td>
                                            </tr>
                                        <?php endif; ?>
                                        <tr class="border-t-2 border-gray-300">
                                            <td colspan="3" class="px-4 py-2 text-right font-bold text-lg">Tổng cộng:</td>
                                            <td class="px-4 py-2 font-bold text-lg text-blue-600"><?= number_format($order_detail['final_amount']) ?>đ</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <?php if ($order_detail['status'] === 'pending'): ?>
                                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                                    <p class="text-yellow-800 font-semibold mb-2">⚠️ Đơn hàng đang chờ xác nhận</p>
                                    <p class="text-sm text-yellow-700">Vui lòng xác nhận đơn hàng này để tiếp tục xử lý.</p>
                                </div>
                                <form method="POST" action="" class="flex items-center space-x-4">
                                    <input type="hidden" name="order_id" value="<?= $order_detail['id'] ?>">
                                    <input type="hidden" name="status" value="confirmed">
                                    <button type="submit" name="update_status" class="bg-green-600 text-white px-8 py-3 rounded-lg hover:bg-green-700 font-semibold flex items-center space-x-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        <span>Xác nhận đơn hàng</span>
                                    </button>
                                    <a href="orders.php" class="text-gray-600 hover:text-gray-800 px-4 py-2">Hủy</a>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" action="" class="flex items-center space-x-4">
                                <input type="hidden" name="order_id" value="<?= $order_detail['id'] ?>">
                                <label class="font-semibold text-gray-700">Cập nhật trạng thái:</label>
                                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <?php foreach ($status_names as $key => $name): ?>
                                        <option value="<?= $key ?>" <?= $order_detail['status'] === $key ? 'selected' : '' ?>>
                                            <?= $name ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                    Cập nhật
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Lọc đơn hàng -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
            <div class="flex items-center space-x-4">
                <span class="font-semibold text-gray-700">Lọc theo trạng thái:</span>
                <a href="?status=all" class="px-4 py-2 rounded-lg <?= $status_filter === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                    Tất cả
                </a>
                <?php foreach ($status_names as $key => $name): ?>
                    <a href="?status=<?= $key ?>" class="px-4 py-2 rounded-lg <?= $status_filter === $key ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                        <?= $name ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Danh sách đơn hàng -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Khách hàng</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tổng tiền</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Giảm giá</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thanh toán</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ngày đặt</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">Chưa có đơn hàng nào</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $order['id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <p class="font-semibold text-gray-900"><?= htmlspecialchars($order['customer_name']) ?></p>
                                        <p class="text-gray-500 text-xs"><?= htmlspecialchars($order['customer_email']) ?></p>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= number_format($order['total_amount']) ?>đ</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600">
                                        <?= $order['discount_amount'] > 0 ? '-' . number_format($order['discount_amount']) . 'đ' : '-' ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-blue-600"><?= number_format($order['final_amount']) ?>đ</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 py-1 rounded-full text-xs <?php
                                            switch($order['status']) {
                                                case 'completed': echo 'bg-green-100 text-green-800'; break;
                                                case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                                default: echo 'bg-blue-100 text-blue-800';
                                            }
                                        ?>">
                                            <?= $status_names[$order['status']] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center space-x-2">
                                            <a href="?view=<?= $order['id'] ?>" class="text-blue-600 hover:text-blue-800">Xem</a>
                                            <?php if ($order['status'] === 'pending'): ?>
                                                <form method="POST" action="" class="inline" onsubmit="return confirm('Bạn có chắc muốn xác nhận đơn hàng #<?= $order['id'] ?>?');">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" name="update_status" class="text-green-600 hover:text-green-800 font-semibold" title="Xác nhận đơn hàng">
                                                        ✓ Xác nhận
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

