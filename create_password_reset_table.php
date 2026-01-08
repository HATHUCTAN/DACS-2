<?php

require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Tạo bảng Password Reset - Electronics Store</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2563eb; border-bottom: 3px solid #2563eb; padding-bottom: 10px; }
        .success { color: #10b981; padding: 10px; background: #d1fae5; border-left: 4px solid #10b981; margin: 10px 0; }
        .error { color: #ef4444; padding: 10px; background: #fee2e2; border-left: 4px solid #ef4444; margin: 10px 0; }
        .info { color: #3b82f6; padding: 10px; background: #dbeafe; border-left: 4px solid #3b82f6; margin: 10px 0; }
        button { background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔐 Tạo bảng Password Reset Tokens</h1>";

try {
    $conn = getDBConnection();

    $check_table = $conn->query("SHOW TABLES LIKE 'password_reset_tokens'");
    
    if ($check_table && $check_table->num_rows > 0) {
        echo "<div class='info'>ℹ Bảng password_reset_tokens đã tồn tại</div>";
    } else {

        $sql_create_table = "CREATE TABLE IF NOT EXISTS password_reset_tokens (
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
        
        if ($conn->query($sql_create_table)) {
            echo "<div class='success'>✓ Đã tạo bảng password_reset_tokens thành công!</div>";
        } else {
            echo "<div class='error'>✗ Lỗi tạo bảng password_reset_tokens: " . $conn->error . "</div>";
            closeDBConnection($conn);
            exit;
        }
    }
    
    closeDBConnection($conn);
    
    echo "<div class='success'><strong>✓ Hoàn thành!</strong></div>";
    echo "<div class='info'>Bảng password_reset_tokens đã sẵn sàng sử dụng.</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>✗ Lỗi: " . $e->getMessage() . "</div>";
}

echo "<br><a href='index.php'><button>Về trang chủ</button></a>";
echo "    </div>
</body>
</html>";
?>

