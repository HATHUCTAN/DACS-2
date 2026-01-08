<?php
require_once '../auth.php';
requireAdmin();

$message = '';
$message_type = '';
$uploaded_file = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $upload_dir = '../uploads/images/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file = $_FILES['image'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    if ($file_error !== UPLOAD_ERR_OK) {
        $message = 'Lỗi upload file!';
        $message_type = 'error';
    } else {

        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($file_tmp);
        
        if (!in_array($file_type, $allowed_types)) {
            $message = 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF, WEBP)!';
            $message_type = 'error';
        } elseif ($file_size > 5 * 1024 * 1024) { // 5MB
            $message = 'File quá lớn! Tối đa 5MB.';
            $message_type = 'error';
        } else {
            // Tạo tên file unique
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_file_name = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
            $target_path = $upload_dir . $new_file_name;
            
            // Upload file
            if (move_uploaded_file($file_tmp, $target_path)) {
                $uploaded_file = 'uploads/images/' . $new_file_name;
                $message = 'Upload ảnh thành công!';
                $message_type = 'success';
            } else {
                $message = 'Không thể upload file!';
                $message_type = 'error';
            }
        }
    }
}

if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $message_type === 'success',
        'message' => $message,
        'file' => $uploaded_file
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Ảnh - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-2xl shadow-lg p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">📤 Upload Ảnh Sản Phẩm</h1>
            
            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                    <?= htmlspecialchars($message) ?>
                    <?php if ($uploaded_file): ?>
                        <p class="mt-2">Đường dẫn: <code class="bg-gray-200 px-2 py-1 rounded"><?= htmlspecialchars($uploaded_file) ?></code></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Chọn ảnh để upload
                    </label>
                    <input 
                        type="file" 
                        name="image" 
                        accept="image/*" 
                        required
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                    >
                    <p class="mt-2 text-sm text-gray-500">Định dạng: JPG, PNG, GIF, WEBP | Tối đa: 5MB</p>
                </div>
                
                <div class="flex space-x-4">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 font-semibold">
                        Upload Ảnh
                    </button>
                    <a href="products.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                        Quay lại
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

