<?php
require_once '../auth.php';
requireAdmin();

$message = '';
$message_type = '';


if (isset($_GET['delete'])) {
    $file_name = basename($_GET['delete']);
    $file_path = '../uploads/images/' . $file_name;
    
    if (file_exists($file_path) && unlink($file_path)) {
        $message = 'Đã xóa ảnh thành công!';
        $message_type = 'success';
    } else {
        $message = 'Không thể xóa ảnh!';
        $message_type = 'error';
    }
}


$images = [];
$upload_dir = '../uploads/images/';

if (file_exists($upload_dir)) {
    $files = scandir($upload_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && is_file($upload_dir . $file)) {
            $file_path = $upload_dir . $file;
            $file_info = [
                'name' => $file,
                'path' => 'uploads/images/' . $file,
                'url' => '../uploads/images/' . $file,
                'size' => filesize($file_path),
                'modified' => filemtime($file_path)
            ];
            $images[] = $file_info;
        }
    }
    
 
    usort($images, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Ảnh - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .image-item:hover {
            transform: scale(1.05);
        }
        .image-item {
            transition: all 0.3s ease;
        }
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
                        <a href="dashboard.php" class="text-gray-700 hover:text-blue-600">Dashboard</a>
                        <a href="products.php" class="text-gray-700 hover:text-blue-600">Sản phẩm</a>
                        <a href="images.php" class="text-blue-600 font-semibold">Quản lý Ảnh</a>
                    </nav>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="products.php" class="text-gray-700 hover:text-blue-600">Quay lại</a>
                    <a href="../logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">Đăng xuất</a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-bold text-gray-800">🖼️ Quản lý Ảnh Sản Phẩm</h1>
            <a href="upload_image.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-semibold">
                + Upload Ảnh Mới
            </a>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($images)): ?>
            <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                <div class="text-6xl mb-4">📁</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Chưa có ảnh nào</h3>
                <p class="text-gray-600 mb-6">Hãy upload ảnh đầu tiên của bạn</p>
                <a href="upload_image.php" class="inline-block bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-semibold">
                    Upload Ảnh Ngay
                </a>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                <p class="text-gray-600">Tổng số: <strong><?= count($images) ?></strong> ảnh</p>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <?php foreach ($images as $img): ?>
                    <div class="image-item bg-white rounded-lg shadow-md overflow-hidden group relative">
                        <div class="aspect-square relative">
                            <img 
                                src="<?= htmlspecialchars($img['url']) ?>" 
                                alt="<?= htmlspecialchars($img['name']) ?>" 
                                class="w-full h-full object-cover"
                                onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'14\' dy=\'10.5\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3ELỗi%3C/text%3E%3C/svg%3E'"
                            >
                            <!-- Overlay khi hover -->
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-all duration-300 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                <div class="flex space-x-2">
                                    <button 
                                        onclick="selectImage('<?= htmlspecialchars($img['path']) ?>')" 
                                        class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm font-semibold"
                                    >
                                        Chọn
                                    </button>
                                    <a 
                                        href="?delete=<?= urlencode($img['name']) ?>" 
                                        onclick="return confirm('Bạn có chắc muốn xóa ảnh này?')"
                                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm font-semibold"
                                    >
                                        Xóa
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="p-2">
                            <p class="text-xs text-gray-600 truncate" title="<?= htmlspecialchars($img['name']) ?>">
                                <?= htmlspecialchars($img['name']) ?>
                            </p>
                            <p class="text-xs text-gray-500">
                                <?= number_format($img['size'] / 1024, 2) ?> KB
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function selectImage(imagePath) {
            // Gửi đường dẫn ảnh về trang products.php
            if (window.opener) {
                // Nếu mở từ popup - gửi message
                window.opener.postMessage({
                    type: 'imageSelected',
                    path: imagePath
                }, '*');
                window.close();
            } else {
                // Nếu mở trực tiếp, copy đường dẫn vào clipboard
                const fullPath = window.location.origin + '/Badminton-Store/' + imagePath;
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(fullPath).then(() => {
                        alert('✅ Đã copy đường dẫn ảnh vào clipboard!\n\n' + fullPath + '\n\nBạn có thể paste vào ô hình ảnh.');
                    }).catch(() => {
                        // Fallback: hiển thị đường dẫn
                        const copied = prompt('Copy đường dẫn này:', fullPath);
                        if (copied) {
                            alert('Đã copy! Dán vào ô hình ảnh trong form sản phẩm.');
                        }
                    });
                } else {
                    // Fallback cho trình duyệt cũ
                    const input = document.createElement('input');
                    input.value = fullPath;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    document.body.removeChild(input);
                    alert('✅ Đã copy đường dẫn ảnh!\n\n' + fullPath);
                }
            }
        }
        
        // Hiển thị thông báo khi chọn ảnh
        document.addEventListener('click', function(e) {
            if (e.target.textContent === 'Chọn') {
                const button = e.target;
                button.textContent = 'Đã chọn!';
                button.classList.add('bg-green-600');
                setTimeout(() => {
                    button.textContent = 'Chọn';
                    button.classList.remove('bg-green-600');
                }, 1000);
            }
        });
    </script>
</body>
</html>

