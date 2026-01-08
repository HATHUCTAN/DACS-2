<?php

require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Tạo bảng Users - Electronics Store</title>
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
        <h1>⚡ Tạo bảng Users - Electronics Store</h1>";

try {
    $conn = getDBConnection();
    
    $check_table = $conn->query("SHOW TABLES LIKE 'users'");
    
    if ($check_table && $check_table->num_rows > 0) {
        echo "<div class='info'>ℹ Bảng users đã tồn tại</div>";
    } else {
        $sql_create_table = "CREATE TABLE IF NOT EXISTS users (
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
        
        if ($conn->query($sql_create_table)) {
            echo "<div class='success'>✓ Đã tạo bảng users thành công!</div>";
        } else {
            echo "<div class='error'>✗ Lỗi tạo bảng users: " . $conn->error . "</div>";
            closeDBConnection($conn);
            exit;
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
            echo "<div class='error'>✗ Không thể tạo tài khoản admin: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        echo "<div class='info'>ℹ Tài khoản admin đã tồn tại</div>";
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $count = $result ? $result->fetch_assoc()['count'] : 0;
    
    echo "<div class='success'><h2>✓ Hoàn thành!</h2></div>";
    echo "<div class='info'><strong>Thống kê:</strong></div>";
    echo "<div class='info'>• Tổng số người dùng: " . $count . "</div>";
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    echo "<div class='error'>✗ Lỗi: " . $e->getMessage() . "</div>";
}

echo "<br><a href='index.php'><button>Về trang chủ</button></a>";
echo "<a href='login.php'><button>Đăng nhập</button></a>";
echo "    </div>
</body>
</html>";
?>

