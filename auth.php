<?php

require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function login($username, $password, $login_as_admin = false) {
    $conn = getDBConnection();
    
    // Lấy thông tin user
    $sql = "SELECT id, username, email, password, full_name, role, status FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Kiểm tra nếu chọn đăng nhập admin nhưng tài khoản không phải admin
        if ($login_as_admin && $user['role'] !== 'admin') {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Tài khoản này không có quyền Admin!'];
        }
        
        // Kiểm tra trạng thái tài khoản
        if ($user['status'] == 0) {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Tài khoản của bạn đã bị khóa!'];
        }
        
        // Kiểm tra mật khẩu
        if (password_verify($password, $user['password'])) {
            // Lưu thông tin user vào session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            $message = 'Đăng nhập thành công!';
            if ($user['role'] === 'admin') {
                $message = 'Đăng nhập Admin thành công! Đang chuyển đến trang quản trị...';
            }
            
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => true, 'message' => $message, 'role' => $user['role']];
        } else {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Mật khẩu không đúng!'];
        }
    } else {
        $stmt->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Tên đăng nhập hoặc email không tồn tại!'];
    }
}

// Hàm đăng ký
function register($username, $email, $password, $full_name = '', $phone = '') {
    $conn = getDBConnection();
    
    // Kiểm tra username đã tồn tại chưa
    $sql_check = "SELECT id FROM users WHERE username = ? OR email = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check && $result_check->num_rows > 0) {
        $stmt_check->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Tên đăng nhập hoặc email đã tồn tại!'];
    }
    $stmt_check->close();
    
    // Validate password
    if (strlen($password) < 6) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự!'];
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Thêm user mới
    $sql = "INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, 'user')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $phone);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        $stmt->close();
        closeDBConnection($conn);
        
        // Tự động đăng nhập sau khi đăng ký
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['full_name'] = $full_name;
        $_SESSION['role'] = 'user';
        $_SESSION['logged_in'] = true;
        
        return ['success' => true, 'message' => 'Đăng ký thành công!'];
    } else {
        $error = $stmt->error;
        $stmt->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Đăng ký thất bại! ' . $error];
    }
}

// Hàm đăng xuất
function logout() {
    session_unset();
    session_destroy();
    return ['success' => true, 'message' => 'Đăng xuất thành công!'];
}

// Hàm kiểm tra đã đăng nhập chưa
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Hàm kiểm tra có phải admin không
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Hàm lấy thông tin user hiện tại
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? 'user'
    ];
}

// Hàm yêu cầu đăng nhập
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

// Hàm yêu cầu quyền admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php?error=access_denied');
        exit;
    }
}

// Hàm tạo token reset mật khẩu
function createPasswordResetToken($email) {
    $conn = getDBConnection();
    
    // Kiểm tra email có tồn tại không
    $sql = "SELECT id, email, username FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Tạo token ngẫu nhiên
        $token = bin2hex(random_bytes(32));
        
        // Token hết hạn sau 1 giờ
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Xóa các token cũ của user này
        $sql_delete = "DELETE FROM password_reset_tokens WHERE user_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $user['id']);
        $stmt_delete->execute();
        $stmt_delete->close();
        
        // Lưu token mới
        $sql_insert = "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iss", $user['id'], $token, $expires_at);
        
        if ($stmt_insert->execute()) {
            $stmt->close();
            $stmt_insert->close();
            closeDBConnection($conn);
            return [
                'success' => true, 
                'token' => $token,
                'email' => $user['email'],
                'username' => $user['username']
            ];
        } else {
            $error = $stmt_insert->error;
            $stmt->close();
            $stmt_insert->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Không thể tạo token: ' . $error];
        }
    } else {
        $stmt->close();
        closeDBConnection($conn);
        // Không tiết lộ email có tồn tại hay không (bảo mật)
        return ['success' => true, 'message' => 'Nếu email tồn tại, bạn sẽ nhận được link reset mật khẩu.'];
    }
}

// Hàm xác thực token reset mật khẩu
function validatePasswordResetToken($token) {
    $conn = getDBConnection();
    
    $sql = "SELECT prt.id, prt.user_id, prt.expires_at, prt.used, u.email, u.username 
            FROM password_reset_tokens prt 
            INNER JOIN users u ON prt.user_id = u.id 
            WHERE prt.token = ? AND prt.used = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $token_data = $result->fetch_assoc();
        
        // Kiểm tra token đã hết hạn chưa
        if (strtotime($token_data['expires_at']) < time()) {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Token đã hết hạn. Vui lòng yêu cầu reset mật khẩu lại.'];
        }
        
        $stmt->close();
        closeDBConnection($conn);
        return [
            'success' => true,
            'user_id' => $token_data['user_id'],
            'email' => $token_data['email'],
            'username' => $token_data['username']
        ];
    } else {
        $stmt->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Token không hợp lệ hoặc đã được sử dụng.'];
    }
}

// Hàm đặt lại mật khẩu mới
function resetPassword($token, $new_password) {
    $conn = getDBConnection();
    
    // Validate token
    $token_validation = validatePasswordResetToken($token);
    
    if (!$token_validation['success']) {
        closeDBConnection($conn);
        return $token_validation;
    }
    
    // Validate password
    if (strlen($new_password) < 6) {
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự!'];
    }
    
    // Hash password mới
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Cập nhật mật khẩu
    $sql_update = "UPDATE users SET password = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("si", $hashed_password, $token_validation['user_id']);
    
    if ($stmt_update->execute()) {
        // Đánh dấu token đã sử dụng
        $sql_mark_used = "UPDATE password_reset_tokens SET used = 1 WHERE token = ?";
        $stmt_mark = $conn->prepare($sql_mark_used);
        $stmt_mark->bind_param("s", $token);
        $stmt_mark->execute();
        $stmt_mark->close();
        
        $stmt_update->close();
        closeDBConnection($conn);
        return ['success' => true, 'message' => 'Đặt lại mật khẩu thành công!'];
    } else {
        $error = $stmt_update->error;
        $stmt_update->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Không thể đặt lại mật khẩu: ' . $error];
    }
}
?>

