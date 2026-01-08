<?php

require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Tạo bảng Admin - Electronics Store</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2563eb; border-bottom: 3px solid #2563eb; padding-bottom: 10px; }
        .success { color: #10b981; padding: 10px; background: #d1fae5; border-left: 4px solid #10b981; margin: 10px 0; }
        .error { color: #ef4444; padding: 10px; background: #fee2e2; border-left: 4px solid #ef4444; margin: 10px 0; }
        .info { color: #3b82f6; padding: 10px; background: #dbeafe; border-left: 4px solid #3b82f6; margin: 10px 0; }
        button { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin: 5px; }
        button:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>⚡ Tạo bảng Admin - Electronics Store</h1>";

try {
    $conn = getDBConnection();
    
    // Tạo bảng orders
    $sql_orders = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT COMMENT 'ID người dùng (NULL nếu là khách vãng lai)',
        customer_name VARCHAR(255) NOT NULL COMMENT 'Tên khách hàng',
        customer_email VARCHAR(100) NOT NULL COMMENT 'Email khách hàng',
        customer_phone VARCHAR(20) NOT NULL COMMENT 'Số điện thoại',
        customer_address TEXT NOT NULL COMMENT 'Địa chỉ giao hàng',
        total_amount DECIMAL(10, 2) NOT NULL COMMENT 'Tổng tiền',
        shipping_fee DECIMAL(10, 2) DEFAULT 30000 COMMENT 'Phí vận chuyển',
        discount_amount DECIMAL(10, 2) DEFAULT 0 COMMENT 'Số tiền giảm giá',
        final_amount DECIMAL(10, 2) NOT NULL COMMENT 'Tổng cần thanh toán',
        status ENUM('pending', 'confirmed', 'processing', 'shipping', 'completed', 'cancelled') DEFAULT 'pending' COMMENT 'Trạng thái đơn hàng',
        payment_method VARCHAR(50) COMMENT 'Phương thức thanh toán',
        notes TEXT COMMENT 'Ghi chú',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_status (status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql_orders)) {
        echo "<div class='success'>✓ Đã tạo bảng orders thành công!</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng orders: " . $conn->error . "</div>";
    }
    
    // Tạo bảng order_items
    $sql_order_items = "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL COMMENT 'Tên sản phẩm tại thời điểm mua',
        product_price DECIMAL(10, 2) NOT NULL COMMENT 'Giá sản phẩm tại thời điểm mua',
        quantity INT NOT NULL COMMENT 'Số lượng',
        subtotal DECIMAL(10, 2) NOT NULL COMMENT 'Thành tiền',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_order (order_id),
        INDEX idx_product (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql_order_items)) {
        echo "<div class='success'>✓ Đã tạo bảng order_items thành công!</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng order_items: " . $conn->error . "</div>";
    }
    
    // Thêm foreign keys cho order_items
    $check_fk = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                               WHERE TABLE_SCHEMA = DATABASE() 
                               AND TABLE_NAME = 'order_items' 
                               AND CONSTRAINT_NAME = 'order_items_ibfk_1'");
    
    if (!$check_fk || $check_fk->num_rows == 0) {
        $sql_fk1 = "ALTER TABLE order_items ADD CONSTRAINT order_items_ibfk_1 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE";
        if ($conn->query($sql_fk1)) {
            echo "<div class='info'>✓ Đã thêm foreign key cho order_id</div>";
        }
    }
    
    $check_fk2 = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                                WHERE TABLE_SCHEMA = DATABASE() 
                                AND TABLE_NAME = 'order_items' 
                                AND CONSTRAINT_NAME = 'order_items_ibfk_2'");
    
    if (!$check_fk2 || $check_fk2->num_rows == 0) {
        $sql_fk2 = "ALTER TABLE order_items ADD CONSTRAINT order_items_ibfk_2 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT";
        if ($conn->query($sql_fk2)) {
            echo "<div class='info'>✓ Đã thêm foreign key cho product_id</div>";
        }
    }
    
    // Thêm foreign key cho orders nếu chưa có
    $check_fk3 = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                                WHERE TABLE_SCHEMA = DATABASE() 
                                AND TABLE_NAME = 'orders' 
                                AND CONSTRAINT_NAME LIKE '%user_id%'");
    
    if (!$check_fk3 || $check_fk3->num_rows == 0) {
        $sql_fk3 = "ALTER TABLE orders ADD CONSTRAINT orders_ibfk_1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL";
        if ($conn->query($sql_fk3)) {
            echo "<div class='info'>✓ Đã thêm foreign key cho user_id trong orders</div>";
        }
    }
    
    // Tạo bảng promotions
    $sql_promotions = "CREATE TABLE IF NOT EXISTS promotions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) UNIQUE NOT NULL COMMENT 'Mã giảm giá',
        name VARCHAR(255) NOT NULL COMMENT 'Tên chương trình',
        description TEXT COMMENT 'Mô tả',
        discount_type ENUM('percentage', 'fixed') NOT NULL COMMENT 'Loại giảm giá: phần trăm hoặc số tiền cố định',
        discount_value DECIMAL(10, 2) NOT NULL COMMENT 'Giá trị giảm giá',
        min_order_amount DECIMAL(10, 2) DEFAULT 0 COMMENT 'Đơn hàng tối thiểu',
        max_discount_amount DECIMAL(10, 2) COMMENT 'Giảm giá tối đa (cho phần trăm)',
        usage_limit INT COMMENT 'Giới hạn số lần sử dụng',
        used_count INT DEFAULT 0 COMMENT 'Số lần đã sử dụng',
        start_date DATETIME NOT NULL COMMENT 'Ngày bắt đầu',
        end_date DATETIME NOT NULL COMMENT 'Ngày kết thúc',
        status TINYINT(1) DEFAULT 1 COMMENT 'Trạng thái: 1=hoạt động, 0=tắt',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_code (code),
        INDEX idx_status (status),
        INDEX idx_dates (start_date, end_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql_promotions)) {
        echo "<div class='success'>✓ Đã tạo bảng promotions thành công!</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng promotions: " . $conn->error . "</div>";
    }
    
    // Kiểm tra kết quả
    $tables = ['orders', 'order_items', 'promotions'];
    $all_created = true;
    
    echo "<div class='info'><strong>Kiểm tra bảng:</strong></div>";
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "<div class='success'>✓ Bảng $table đã tồn tại</div>";
        } else {
            echo "<div class='error'>✗ Bảng $table chưa tồn tại</div>";
            $all_created = false;
        }
    }
    
    if ($all_created) {
        echo "<div class='success'><h2>✓ Hoàn thành!</h2></div>";
        echo "<div class='info'>Tất cả các bảng cần thiết cho chức năng Admin đã được tạo thành công.</div>";
        echo "<div class='info'>Bây giờ bạn có thể <a href='admin/dashboard.php'>truy cập trang Admin</a>.</div>";
    }
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    echo "<div class='error'>✗ Lỗi: " . $e->getMessage() . "</div>";
}

echo "<br><a href='index.php'><button>Về trang chủ</button></a>";
echo "<a href='admin/dashboard.php'><button>Vào trang Admin</button></a>";
echo "    </div>
</body>
</html>";
?>

