<?php
require_once 'auth.php';


if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$token_valid = false;
$user_info = null;


if (!empty($token)) {
    $token_validation = validatePasswordResetToken($token);
    if ($token_validation['success']) {
        $token_valid = true;
        $user_info = $token_validation;
    } else {
        $error = $token_validation['message'];
    }
} else {
    $error = 'Token không hợp lệ hoặc không được cung cấp.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự!';
    } else {
        $result = resetPassword($token, $new_password);
        
        if ($result['success']) {
            $success = $result['message'];
            $token_valid = false; // Ẩn form sau khi reset thành công
            header("refresh:3;url=login.php");
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu - Electronics Store</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .gradient-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-green-50 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Logo/Header -->
            <div class="text-center">
                <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-green-600 bg-clip-text text-transparent mb-2">
                    ⚡ ELECTRONICS STORE
                </h1>
                <h2 class="text-2xl font-semibold text-gray-800">Đặt lại mật khẩu</h2>
                <?php if ($token_valid && $user_info): ?>
                    <p class="mt-2 text-sm text-gray-600">
                        Đặt lại mật khẩu cho: <strong><?= htmlspecialchars($user_info['email']) ?></strong>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Form -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <?php if ($error): ?>
                    <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= htmlspecialchars($error) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-4 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= htmlspecialchars($success) ?></p>
                                <p class="text-xs mt-1">Đang chuyển đến trang đăng nhập...</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($token_valid && !$success): ?>
                    <form method="POST" action="" class="space-y-6">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">
                                Mật khẩu mới
                            </label>
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                required
                                minlength="6"
                                class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                                placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)"
                            >
                        </div>

                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                Xác nhận mật khẩu mới
                            </label>
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                required
                                minlength="6"
                                class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                                placeholder="Nhập lại mật khẩu mới"
                            >
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <p class="text-xs text-blue-800">
                                <strong>Lưu ý:</strong> Mật khẩu phải có ít nhất 6 ký tự. 
                                Sau khi đặt lại, bạn có thể sử dụng mật khẩu mới để đăng nhập.
                            </p>
                        </div>

                        <div>
                            <button 
                                type="submit" 
                                class="w-full gradient-blue text-white py-3 px-4 rounded-lg font-semibold hover:shadow-lg hover:scale-105 transition transform focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Đặt lại mật khẩu
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <div class="mt-6">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white text-gray-500">Hoặc</span>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3">
                        <a 
                            href="login.php" 
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-blue-600 bg-blue-50 hover:bg-blue-100 transition"
                        >
                            Quay lại đăng nhập
                        </a>
                        <?php if (!$token_valid): ?>
                            <a 
                                href="forgot_password.php" 
                                class="w-full flex justify-center py-3 px-4 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition"
                            >
                                Yêu cầu link reset mới
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Back to home -->
            <div class="text-center">
                <a href="index.php" class="text-sm text-gray-600 hover:text-blue-600 transition">
                    ← Về trang chủ
                </a>
            </div>
        </div>
    </div>
</body>
</html>

