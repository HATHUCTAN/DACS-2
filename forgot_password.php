<?php
require_once 'auth.php';
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$show_token = false;
$reset_token = '';
$reset_link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Vui lòng nhập email của bạn!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ!';
    } else {
        $result = createPasswordResetToken($email);
        
        if ($result['success']) {
            if (isset($result['token'])) {
                $show_token = true;
                $reset_token = $result['token'];
                $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                              "://" . $_SERVER['HTTP_HOST'] . 
                              dirname($_SERVER['PHP_SELF']) . 
                              "/reset_password.php?token=" . $result['token'];
                $success = 'Token reset mật khẩu đã được tạo thành công!';
            } else {
                $success = $result['message'];
            }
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
    <title>Quên mật khẩu - Electronics Store</title>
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
                <h2 class="text-2xl font-semibold text-gray-800">Quên mật khẩu</h2>
                <p class="mt-2 text-sm text-gray-600">Nhập email để nhận link đặt lại mật khẩu</p>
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

                <?php if ($success && !$show_token): ?>
                    <div class="mb-4 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium"><?= htmlspecialchars($success) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($show_token): ?>
                    <div class="mb-4 bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded">
                        <div class="mb-3">
                            <p class="text-sm font-medium mb-2">✅ Token reset mật khẩu đã được tạo!</p>
                            <p class="text-xs text-blue-600 mb-3">Vui lòng sử dụng link bên dưới để đặt lại mật khẩu (link có hiệu lực trong 1 giờ):</p>
                        </div>
                        <div class="bg-white p-3 rounded border border-blue-200 mb-3">
                            <p class="text-xs text-gray-600 mb-1">Link reset mật khẩu:</p>
                            <a href="<?= htmlspecialchars($reset_link) ?>" class="text-xs text-blue-600 break-all hover:underline">
                                <?= htmlspecialchars($reset_link) ?>
                            </a>
                        </div>
                        <div class="bg-yellow-50 border border-yellow-200 rounded p-2">
                            <p class="text-xs text-yellow-800">
                                <strong>Lưu ý:</strong> Trong môi trường production, link này sẽ được gửi qua email. 
                                Hiện tại đang hiển thị để test.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$show_token): ?>
                    <form method="POST" action="" class="space-y-6">
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email đăng ký
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                required
                                class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                                placeholder="Nhập email của bạn"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            >
                            <p class="mt-2 text-xs text-gray-500">
                                Nhập email bạn đã sử dụng khi đăng ký tài khoản
                            </p>
                        </div>

                        <div>
                            <button 
                                type="submit" 
                                class="w-full gradient-blue text-white py-3 px-4 rounded-lg font-semibold hover:shadow-lg hover:scale-105 transition transform focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                Gửi link reset mật khẩu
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
                        <a 
                            href="register.php" 
                            class="w-full flex justify-center py-3 px-4 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition"
                        >
                            Đăng ký tài khoản mới
                        </a>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <a href="index.php" class="text-sm text-gray-600 hover:text-blue-600 transition">
                    ← Về trang chủ
                </a>
            </div>
        </div>
    </div>
</body>
</html>

