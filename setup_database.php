<?php


if (!file_exists('config.php')) {
    die('File config.php không tồn tại. Vui lòng tạo file config.php trước.');
}

require_once 'config.php';

if (!file_exists('database.sql')) {
    die('File database.sql không tồn tại.');
}

$sql_file = file_get_contents('database.sql');


$sql_statements = explode(';', $sql_file);


$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);


if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

echo "<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Cài đặt Database - Electronics Store</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2563eb; border-bottom: 3px solid #2563eb; padding-bottom: 10px; }
        .success { color: #10b981; padding: 10px; background: #d1fae5; border-left: 4px solid #10b981; margin: 10px 0; }
        .error { color: #ef4444; padding: 10px; background: #fee2e2; border-left: 4px solid #ef4444; margin: 10px 0; }
        .info { color: #3b82f6; padding: 10px; background: #dbeafe; border-left: 4px solid #3b82f6; margin: 10px 0; }
        .warning { color: #f59e0b; padding: 10px; background: #fef3c7; border-left: 4px solid #f59e0b; margin: 10px 0; }
        button { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>⚡ Cài đặt Database - Electronics Store</h1>";

$errors = [];
$success_count = 0;


foreach ($sql_statements as $statement) {
    $statement = trim($statement);
    
    
    if (empty($statement) || 
        strpos($statement, '--') === 0 || 
        strpos($statement, '/*') === 0 ||
        strpos($statement, 'CREATE DATABASE') !== false) {
        
    
        if (strpos($statement, 'CREATE DATABASE') !== false) {
            if ($conn->query($statement)) {
                echo "<div class='success'>✓ Đã tạo database: " . DB_NAME . "</div>";
                $success_count++;
            } else {
                $error_msg = $conn->error;
                // Nếu database đã tồn tại, không coi là lỗi
                if (strpos($error_msg, 'already exists') !== false) {
                    echo "<div class='warning'>⚠ Database đã tồn tại: " . DB_NAME . "</div>";
                } else {
                    echo "<div class='error'>✗ Lỗi tạo database: " . $error_msg . "</div>";
                    $errors[] = $error_msg;
                }
            }
        }
        continue;
    }
    

    if (!empty($statement)) {
        if ($conn->query($statement)) {
            $success_count++;
        } else {
            $error_msg = $conn->error;
            // Bỏ qua một số lỗi không quan trọng
            if (strpos($error_msg, 'already exists') === false && 
                strpos($error_msg, 'Duplicate entry') === false) {
                echo "<div class='error'>✗ Lỗi SQL: " . htmlspecialchars($error_msg) . "</div>";
                echo "<div class='info'>Câu lệnh: " . htmlspecialchars(substr($statement, 0, 100)) . "...</div>";
                $errors[] = $error_msg;
            }
        }
    }
}


$conn->select_db(DB_NAME);


$check_table = $conn->query("SHOW TABLES LIKE 'users'");
if (!$check_table || $check_table->num_rows == 0) {
    // Tạo bảng users nếu chưa có
    $sql_create_users = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL COMMENT 'Tên đăng nhập',
        email VARCHAR(100) UNIQUE NOT NULL COMMENT 'Email',
        password VARCHAR(255) NOT NULL COMMENT 'Mật khẩu đã mã hóa',
        full_name VARCHAR(255) COMMENT 'Họ tên đầy đủ',
        phone VARCHAR(20) COMMENT 'Số điện thoại',
        role ENUM('user', 'admin') DEFAULT 'user' COMMENT 'Vai trò: user hoặc admin',
        status TINYINT(1) DEFAULT 1 COMMENT 'Trạng thái: 1=hoạt động, 0=khóa',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_email (email),
        INDEX idx_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql_create_users)) {
        echo "<div class='success'>✓ Đã tạo bảng users</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng users: " . $conn->error . "</div>";
        $errors[] = $conn->error;
    }
}


$check_orders = $conn->query("SHOW TABLES LIKE 'orders'");
if (!$check_orders || $check_orders->num_rows == 0) {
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
        echo "<div class='success'>✓ Đã tạo bảng orders</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng orders: " . $conn->error . "</div>";
        $errors[] = $conn->error;
    }
}


$check_order_items = $conn->query("SHOW TABLES LIKE 'order_items'");
if (!$check_order_items || $check_order_items->num_rows == 0) {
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
        echo "<div class='success'>✓ Đã tạo bảng order_items</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng order_items: " . $conn->error . "</div>";
        $errors[] = $conn->error;
    }
}


$check_promotions = $conn->query("SHOW TABLES LIKE 'promotions'");
if (!$check_promotions || $check_promotions->num_rows == 0) {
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
        echo "<div class='success'>✓ Đã tạo bảng promotions</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng promotions: " . $conn->error . "</div>";
        $errors[] = $conn->error;
    }
}


$check_reset_tokens = $conn->query("SHOW TABLES LIKE 'password_reset_tokens'");
if (!$check_reset_tokens || $check_reset_tokens->num_rows == 0) {
    $sql_reset_tokens = "CREATE TABLE IF NOT EXISTS password_reset_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) UNIQUE NOT NULL COMMENT 'Token để reset mật khẩu',
        expires_at DATETIME NOT NULL COMMENT 'Thời gian hết hạn token',
        used TINYINT(1) DEFAULT 0 COMMENT 'Đã sử dụng: 0=chưa, 1=đã dùng',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_token (token),
        INDEX idx_user (user_id),
        INDEX idx_expires (expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql_reset_tokens)) {
        echo "<div class='success'>✓ Đã tạo bảng password_reset_tokens</div>";
    } else {
        echo "<div class='error'>✗ Lỗi tạo bảng password_reset_tokens: " . $conn->error . "</div>";
        $errors[] = $conn->error;
    }
}


$check_admin = $conn->query("SELECT id FROM users WHERE username = 'buileminhhuy'");
if (!$check_admin || $check_admin->num_rows == 0) {
    $admin_password = password_hash('123456789*', PASSWORD_DEFAULT);
    $admin_username = 'buileminhhuy';
    $admin_email = 'admin@electronics.vn';
    $admin_name = 'Bùi Lê Minh Huy';
    
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'admin')");
    $stmt->bind_param("ssss", $admin_username, $admin_email, $admin_password, $admin_name);
    
    if ($stmt->execute()) {
        echo "<div class='success'>✓ Đã tạo tài khoản admin mặc định</div>";
        echo "<div class='info'>Username: <strong>buileminhhuy</strong></div>";
        echo "<div class='info'>Password: <strong>123456789*</strong></div>";
    } else {
        echo "<div class='warning'>⚠ Không thể tạo tài khoản admin: " . $stmt->error . "</div>";
    }
    $stmt->close();
} else {
    echo "<div class='info'>ℹ Tài khoản admin đã tồn tại</div>";
}


$result_categories = $conn->query("SELECT COUNT(*) as count FROM categories");
$result_products = $conn->query("SELECT COUNT(*) as count FROM products");
$result_users = $conn->query("SELECT COUNT(*) as count FROM users");

$cat_count = $result_categories ? $result_categories->fetch_assoc()['count'] : 0;
$prod_count = $result_products ? $result_products->fetch_assoc()['count'] : 0;
$user_count = $result_users ? $result_users->fetch_assoc()['count'] : 0;

echo "<div class='success'><h2>✓ Hoàn thành cài đặt!</h2></div>";
echo "<div class='info'><strong>Thống kê:</strong></div>";
echo "<div class='info'>• Danh mục (Categories): " . $cat_count . " bản ghi</div>";
echo "<div class='info'>• Sản phẩm (Products): " . $prod_count . " bản ghi</div>";
echo "<div class='info'>• Người dùng (Users): " . $user_count . " bản ghi</div>";

if (empty($errors)) {
    echo "<div class='success'><strong>✓ Database đã được cài đặt thành công!</strong></div>";
    echo "<div class='info'>Bây giờ bạn có thể <a href='index.php'>truy cập trang chủ</a> để xem kết quả.</div>";
} else {
    echo "<div class='warning'><strong>⚠ Có một số lỗi xảy ra, nhưng database vẫn có thể hoạt động.</strong></div>";
}

$conn->close();

echo "<br><a href='index.php'><button>Về trang chủ</button></a>";
echo "    </div>
</body>
</html>";
?>

