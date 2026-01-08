<?php
require_once '../auth.php';
requireAdmin();

require_once '../config.php';

$conn = getDBConnection();
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $min_order_amount = floatval($_POST['min_order_amount']);
    $max_discount_amount = !empty($_POST['max_discount_amount']) ? floatval($_POST['max_discount_amount']) : null;
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = isset($_POST['status']) ? 1 : 0;
    
    $sql = "INSERT INTO promotions (code, name, description, discount_type, discount_value, min_order_amount, max_discount_amount, usage_limit, start_date, end_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssdddissii", $code, $name, $description, $discount_type, $discount_value, $min_order_amount, $max_discount_amount, $usage_limit, $start_date, $end_date, $status);
    
    if ($stmt->execute()) {
        $message = 'Đã thêm chương trình giảm giá thành công!';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id']);
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $discount_type = $_POST['discount_type'];
    $discount_value = floatval($_POST['discount_value']);
    $min_order_amount = floatval($_POST['min_order_amount']);
    $max_discount_amount = !empty($_POST['max_discount_amount']) ? floatval($_POST['max_discount_amount']) : null;
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = isset($_POST['status']) ? 1 : 0;
    
    $sql = "UPDATE promotions SET code=?, name=?, description=?, discount_type=?, discount_value=?, min_order_amount=?, max_discount_amount=?, usage_limit=?, start_date=?, end_date=?, status=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssdddissii", $code, $name, $description, $discount_type, $discount_value, $min_order_amount, $max_discount_amount, $usage_limit, $start_date, $end_date, $status, $id);
    
    if ($stmt->execute()) {
        $message = 'Đã cập nhật chương trình giảm giá thành công!';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $sql = "DELETE FROM promotions WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Đã xóa chương trình giảm giá thành công!';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $sql = "UPDATE promotions SET status = NOT status WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: promotions.php');
    exit;
}

$promotions = [];
$sql = "SELECT * FROM promotions ORDER BY created_at DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $promotions[] = $row;
    }
}

$edit_promotion = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $sql = "SELECT * FROM promotions WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $edit_promotion = $result->fetch_assoc();
    }
    $stmt->close();
}

closeDBConnection($conn);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Giảm giá - Admin</title>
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
                        <a href="orders.php" class="text-gray-700 hover:text-blue-600">Đơn hàng</a>
                        <a href="promotions.php" class="text-blue-600 font-semibold">Giảm giá</a>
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
            <h1 class="text-3xl font-bold text-gray-800">🎁 Quản lý Chương trình Giảm giá</h1>
            <button onclick="document.getElementById('addForm').classList.toggle('hidden')" 
                    class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-semibold">
                + Thêm chương trình mới
            </button>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Form thêm/sửa giảm giá -->
        <div id="addForm" class="bg-white rounded-2xl shadow-lg p-6 mb-8 <?= $edit_promotion ? '' : 'hidden' ?>">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <?= $edit_promotion ? 'Sửa chương trình giảm giá' : 'Thêm chương trình giảm giá mới' ?>
            </h2>
            <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="action" value="<?= $edit_promotion ? 'edit' : 'add' ?>">
                <?php if ($edit_promotion): ?>
                    <input type="hidden" name="id" value="<?= $edit_promotion['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mã giảm giá *</label>
                    <input type="text" name="code" required value="<?= $edit_promotion ? htmlspecialchars($edit_promotion['code']) : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 uppercase"
                           placeholder="VD: SALE50">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên chương trình *</label>
                    <input type="text" name="name" required value="<?= $edit_promotion ? htmlspecialchars($edit_promotion['name']) : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                    <textarea name="description" rows="2" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"><?= $edit_promotion ? htmlspecialchars($edit_promotion['description']) : '' ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Loại giảm giá *</label>
                    <select name="discount_type" required id="discount_type" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                        <option value="percentage" <?= $edit_promotion && $edit_promotion['discount_type'] === 'percentage' ? 'selected' : '' ?>>Phần trăm (%)</option>
                        <option value="fixed" <?= $edit_promotion && $edit_promotion['discount_type'] === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (VNĐ)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giá trị giảm giá *</label>
                    <input type="number" name="discount_value" step="0.01" required value="<?= $edit_promotion ? $edit_promotion['discount_value'] : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>

                <div id="max_discount_div" style="display: <?= $edit_promotion && $edit_promotion['discount_type'] === 'percentage' ? 'block' : 'none' ?>">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giảm tối đa (VNĐ)</label>
                    <input type="number" name="max_discount_amount" step="0.01" value="<?= $edit_promotion ? $edit_promotion['max_discount_amount'] : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Chỉ áp dụng cho giảm %">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Đơn hàng tối thiểu (VNĐ)</label>
                    <input type="number" name="min_order_amount" step="0.01" value="<?= $edit_promotion ? $edit_promotion['min_order_amount'] : '0' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giới hạn sử dụng</label>
                    <input type="number" name="usage_limit" value="<?= $edit_promotion ? $edit_promotion['usage_limit'] : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Để trống = không giới hạn">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ngày bắt đầu *</label>
                    <input type="datetime-local" name="start_date" required value="<?= $edit_promotion ? date('Y-m-d\TH:i', strtotime($edit_promotion['start_date'])) : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ngày kết thúc *</label>
                    <input type="datetime-local" name="end_date" required value="<?= $edit_promotion ? date('Y-m-d\TH:i', strtotime($edit_promotion['end_date'])) : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                </div>

                <div class="md:col-span-2">
                    <label class="flex items-center space-x-2">
                        <input type="checkbox" name="status" value="1" <?= $edit_promotion && $edit_promotion['status'] ? 'checked' : 'checked' ?> 
                               class="w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
                        <span class="text-sm font-medium text-gray-700">Kích hoạt chương trình</span>
                    </label>
                </div>

                <div class="md:col-span-2 flex space-x-4">
                    <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 font-semibold">
                        <?= $edit_promotion ? 'Cập nhật' : 'Thêm mới' ?>
                    </button>
                    <?php if ($edit_promotion): ?>
                        <a href="promotions.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                            Hủy
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Danh sách chương trình giảm giá -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mã</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tên chương trình</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Loại</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Giá trị</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thời gian</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sử dụng</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Trạng thái</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($promotions)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">Chưa có chương trình giảm giá nào</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($promotions as $promo): ?>
                                <?php
                                    $now = new DateTime();
                                    $start = new DateTime($promo['start_date']);
                                    $end = new DateTime($promo['end_date']);
                                    $is_active = $promo['status'] && $now >= $start && $now <= $end;
                                    $is_expired = $now > $end;
                                ?>
                                <tr class="hover:bg-gray-50 <?= $is_expired ? 'bg-gray-50' : '' ?>">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-green-600"><?= htmlspecialchars($promo['code']) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($promo['name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="px-2 py-1 rounded-full text-xs <?= $promo['discount_type'] === 'percentage' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' ?>">
                                            <?= $promo['discount_type'] === 'percentage' ? '%' : 'VNĐ' ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                        <?php if ($promo['discount_type'] === 'percentage'): ?>
                                            <?= $promo['discount_value'] ?>%
                                            <?php if ($promo['max_discount_amount']): ?>
                                                <br><span class="text-xs text-gray-500">Tối đa: <?= number_format($promo['max_discount_amount']) ?>đ</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?= number_format($promo['discount_value']) ?>đ
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="text-xs">
                                            <p><strong>Bắt đầu:</strong> <?= date('d/m/Y H:i', strtotime($promo['start_date'])) ?></p>
                                            <p><strong>Kết thúc:</strong> <?= date('d/m/Y H:i', strtotime($promo['end_date'])) ?></p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <?= $promo['used_count'] ?> / <?= $promo['usage_limit'] ? $promo['usage_limit'] : '∞' ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <?php if ($is_expired): ?>
                                            <span class="px-2 py-1 rounded-full text-xs bg-gray-100 text-gray-800">Hết hạn</span>
                                        <?php elseif ($is_active): ?>
                                            <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-800">Đang hoạt động</span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">Chưa bắt đầu</span>
                                        <?php endif; ?>
                                        <?php if (!$promo['status']): ?>
                                            <span class="px-2 py-1 rounded-full text-xs bg-red-100 text-red-800 ml-1">Tắt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <a href="?edit=<?= $promo['id'] ?>" class="text-blue-600 hover:text-blue-800">Sửa</a>
                                        <a href="?toggle=<?= $promo['id'] ?>" class="text-yellow-600 hover:text-yellow-800">
                                            <?= $promo['status'] ? 'Tắt' : 'Bật' ?>
                                        </a>
                                        <a href="?delete=<?= $promo['id'] ?>" 
                                           onclick="return confirm('Bạn có chắc muốn xóa chương trình này?')" 
                                           class="text-red-600 hover:text-red-800">Xóa</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('discount_type').addEventListener('change', function() {
            const maxDiscountDiv = document.getElementById('max_discount_div');
            if (this.value === 'percentage') {
                maxDiscountDiv.style.display = 'block';
            } else {
                maxDiscountDiv.style.display = 'none';
            }
        });
    </script>
</body>
</html>

