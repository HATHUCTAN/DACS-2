<?php
require_once '../auth.php';
requireAdmin();

require_once '../config.php';

$conn = getDBConnection();
$message = '';
$message_type = '';


if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $message = 'Đã thêm sản phẩm thành công!';
        $message_type = 'success';
    } elseif ($_GET['success'] === 'updated') {
        $message = 'Đã cập nhật sản phẩm thành công!';
        $message_type = 'success';
    }
}

$uploaded_image = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/images/';
    
   
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file = $_FILES['image_file'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    
    // Kiểm tra định dạng và kích thước
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = mime_content_type($file_tmp);
    
    if (!in_array($file_type, $allowed_types)) {
        $message = 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF, WEBP)!';
        $message_type = 'error';
    } elseif ($file_size > 5 * 1024 * 1024) {
        $message = 'File quá lớn! Tối đa 5MB.';
        $message_type = 'error';
    } else {
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
        $target_path = $upload_dir . $new_file_name;
        
        if (move_uploaded_file($file_tmp, $target_path)) {
            $uploaded_image = 'uploads/images/' . $new_file_name;
        } else {
            $message = 'Không thể upload file!';
            $message_type = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    
    // Ưu tiên lấy từ upload file, nếu không có thì lấy từ input URL
    if (!empty($uploaded_image)) {
        $image = $uploaded_image;
    } elseif (!empty($_POST['image'])) {
        $image = trim($_POST['image']);
    } else {
        $image = '';
    }
    
    if (empty($image)) {
        $message = 'Vui lòng chọn hoặc upload ảnh sản phẩm!';
        $message_type = 'error';
    } else {
        $rating = floatval($_POST['rating']);
        $description = trim($_POST['description']);
        $stock = intval($_POST['stock']);
    
        $sql = "INSERT INTO products (category_id, name, price, image, rating, description, stock) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdsdsi", $category_id, $name, $price, $image, $rating, $description, $stock);
        
        if ($stmt->execute()) {
            $message = 'Đã thêm sản phẩm thành công!';
            $message_type = 'success';
            // Reset form
            header('Location: products.php?success=added');
            exit;
        } else {
            $message = 'Lỗi: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id']);
    $category_id = intval($_POST['category_id']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    
    // Ưu tiên lấy từ upload file, nếu không có thì lấy từ input URL
    if (!empty($uploaded_image)) {
        $image = $uploaded_image;
    } elseif (!empty($_POST['image'])) {
        $image = trim($_POST['image']);
    } else {
        // Nếu không có ảnh mới, giữ nguyên ảnh cũ
        $sql_old = "SELECT image FROM products WHERE id = ?";
        $stmt_old = $conn->prepare($sql_old);
        $stmt_old->bind_param("i", $id);
        $stmt_old->execute();
        $result_old = $stmt_old->get_result();
        if ($result_old && $result_old->num_rows > 0) {
            $old_product = $result_old->fetch_assoc();
            $image = $old_product['image'];
        } else {
            $image = '';
        }
        $stmt_old->close();
    }
    
    if (empty($image)) {
        $message = 'Vui lòng chọn hoặc upload ảnh sản phẩm!';
        $message_type = 'error';
    } else {
        $rating = floatval($_POST['rating']);
        $description = trim($_POST['description']);
        $stock = intval($_POST['stock']);
    
        $sql = "UPDATE products SET category_id=?, name=?, price=?, image=?, rating=?, description=?, stock=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdsdsii", $category_id, $name, $price, $image, $rating, $description, $stock, $id);
        
        if ($stmt->execute()) {
            $message = 'Đã cập nhật sản phẩm thành công!';
            $message_type = 'success';
            // Reset form
            header('Location: products.php?success=updated');
            exit;
        } else {
            $message = 'Lỗi: ' . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $sql = "DELETE FROM products WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Đã xóa sản phẩm thành công!';
        $message_type = 'success';
    } else {
        $message = 'Lỗi: ' . $stmt->error;
        $message_type = 'error';
    }
    $stmt->close();
}

$categories = [];
$result = $conn->query("SELECT id, slug, name FROM categories ORDER BY id");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[$row['id']] = $row;
    }
}

$products = [];
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY p.id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

$edit_product = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $sql = "SELECT * FROM products WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $edit_product = $result->fetch_assoc();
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
    <title>Quản lý Sản phẩm - Admin</title>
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
                        <a href="products.php" class="text-blue-600 font-semibold">Sản phẩm</a>
                        <a href="orders.php" class="text-gray-700 hover:text-blue-600">Đơn hàng</a>
                        <a href="promotions.php" class="text-gray-700 hover:text-blue-600">Giảm giá</a>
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
            <h1 class="text-3xl font-bold text-gray-800">🏸 Quản lý Sản phẩm</h1>
            <button onclick="document.getElementById('addForm').classList.toggle('hidden')" 
                    class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-semibold">
                + Thêm sản phẩm mới
            </button>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Form thêm/sửa sản phẩm -->
        <div id="addForm" class="bg-white rounded-2xl shadow-lg p-6 mb-8 <?= $edit_product ? '' : 'hidden' ?>">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <?= $edit_product ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?>
            </h2>
            <form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="action" value="<?= $edit_product ? 'edit' : 'add' ?>">
                <?php if ($edit_product): ?>
                    <input type="hidden" name="id" value="<?= $edit_product['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Danh mục *</label>
                    <select name="category_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">Chọn danh mục</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $edit_product && $edit_product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên sản phẩm *</label>
                    <input type="text" name="name" required value="<?= $edit_product ? htmlspecialchars($edit_product['name']) : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giá (VNĐ) *</label>
                    <input type="number" name="price" step="0.01" required value="<?= $edit_product ? $edit_product['price'] : '' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Đánh giá (0-5) *</label>
                    <input type="number" name="rating" step="0.1" min="0" max="5" required value="<?= $edit_product ? $edit_product['rating'] : '0' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Số lượng tồn kho *</label>
                    <input type="number" name="stock" required value="<?= $edit_product ? $edit_product['stock'] : '0' ?>" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Hình ảnh sản phẩm *</label>
                    <div class="space-y-3">
                        <!-- Tabs: Upload hoặc URL -->
                        <div class="flex border-b border-gray-200 mb-4">
                            <button 
                                type="button" 
                                onclick="showUploadTab()"
                                id="uploadTabBtn"
                                class="px-4 py-2 font-medium text-sm border-b-2 border-blue-600 text-blue-600"
                            >
                                📤 Upload ảnh
                            </button>
                            <button 
                                type="button" 
                                onclick="showUrlTab()"
                                id="urlTabBtn"
                                class="px-4 py-2 font-medium text-sm text-gray-500 hover:text-gray-700"
                            >
                                🔗 Nhập URL
                            </button>
                        </div>
                        
                        <!-- Tab Upload -->
                        <div id="uploadTab" class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Chọn ảnh từ máy tính</label>
                                <input 
                                    type="file" 
                                    id="image_file" 
                                    name="image_file" 
                                    accept="image/*"
                                    onchange="handleFileSelect(this)"
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                >
                                <p class="mt-1 text-xs text-gray-500">Định dạng: JPG, PNG, GIF, WEBP | Tối đa: 5MB</p>
                            </div>
                            <div class="flex space-x-3">
                                <button 
                                    type="button" 
                                    onclick="openImageLibrary()"
                                    class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 font-semibold text-sm flex items-center"
                                >
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    Chọn từ thư viện
                                </button>
                            </div>
                        </div>
                        
                        <!-- Tab URL -->
                        <div id="urlTab" class="hidden space-y-3">
                            <input 
                                type="text" 
                                id="image" 
                                name="image" 
                                value="<?= $edit_product ? htmlspecialchars($edit_product['image']) : '' ?>" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                placeholder="Nhập URL hình ảnh (ví dụ: https://example.com/image.jpg)"
                            >
                            <p class="text-xs text-gray-500">
                                💡 Nhập URL đầy đủ của hình ảnh từ internet
                            </p>
                        </div>
                        
                        <!-- Preview ảnh -->
                        <div id="imagePreviewContainer" class="<?= $edit_product && $edit_product['image'] ? '' : 'hidden' ?>">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Xem trước:</label>
                            <img 
                                id="imagePreview" 
                                src="<?= $edit_product ? htmlspecialchars($edit_product['image']) : '' ?>" 
                                alt="Preview" 
                                class="w-40 h-40 object-cover rounded-lg border-2 border-gray-300 shadow-md"
                                onerror="this.parentElement.classList.add('hidden')"
                            >
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?= $edit_product ? htmlspecialchars($edit_product['description']) : '' ?></textarea>
                </div>

                <div class="md:col-span-2 flex space-x-4">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 font-semibold">
                        <?= $edit_product ? 'Cập nhật' : 'Thêm mới' ?>
                    </button>
                    <?php if ($edit_product): ?>
                        <a href="products.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                            Hủy
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Danh sách sản phẩm -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hình ảnh</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tên sản phẩm</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Danh mục</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Giá</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Đánh giá</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tồn kho</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">Chưa có sản phẩm nào</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $product['id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" 
                                             class="w-16 h-16 object-cover rounded-lg">
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($product['name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($product['category_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-blue-600"><?= number_format($product['price']) ?>đ</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <span class="text-yellow-500">★</span> <?= $product['rating'] ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm <?= $product['stock'] < 10 ? 'text-red-600 font-semibold' : 'text-gray-600' ?>">
                                        <?= $product['stock'] ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <a href="?edit=<?= $product['id'] ?>" class="text-blue-600 hover:text-blue-800">Sửa</a>
                                        <a href="?delete=<?= $product['id'] ?>" 
                                           onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này?')" 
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
        // Hiển thị tab upload
        function showUploadTab() {
            document.getElementById('uploadTab').classList.remove('hidden');
            document.getElementById('urlTab').classList.add('hidden');
            document.getElementById('uploadTabBtn').classList.add('border-blue-600', 'text-blue-600');
            document.getElementById('uploadTabBtn').classList.remove('text-gray-500');
            document.getElementById('urlTabBtn').classList.remove('border-blue-600', 'text-blue-600');
            document.getElementById('urlTabBtn').classList.add('text-gray-500');
            document.getElementById('image').removeAttribute('required');
        }
        
        // Hiển thị tab URL
        function showUrlTab() {
            document.getElementById('urlTab').classList.remove('hidden');
            document.getElementById('uploadTab').classList.add('hidden');
            document.getElementById('urlTabBtn').classList.add('border-blue-600', 'text-blue-600');
            document.getElementById('urlTabBtn').classList.remove('text-gray-500');
            document.getElementById('uploadTabBtn').classList.remove('border-blue-600', 'text-blue-600');
            document.getElementById('uploadTabBtn').classList.add('text-gray-500');
            document.getElementById('image').setAttribute('required', 'required');
        }
        
        // Xử lý khi chọn file
        function handleFileSelect(input) {
            const file = input.files[0];
            if (file) {
                // Kiểm tra kích thước
                if (file.size > 5 * 1024 * 1024) {
                    alert('File quá lớn! Tối đa 5MB.');
                    input.value = '';
                    return;
                }
                
                // Hiển thị preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    const container = document.getElementById('imagePreviewContainer');
                    preview.src = e.target.result;
                    container.classList.remove('hidden');
                    
                    // Tự động chuyển sang tab URL và điền tên file
                    showUrlTab();
                    document.getElementById('image').value = 'uploads/images/' + file.name;
                };
                reader.readAsDataURL(file);
            }
        }
        
        // Mở cửa sổ chọn ảnh
        function openImageLibrary() {
            const width = 1200;
            const height = 800;
            const left = (screen.width - width) / 2;
            const top = (screen.height - height) / 2;
            
            const popup = window.open(
                'images.php',
                'imageLibrary',
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
            );
            
            // Kiểm tra popup đã đóng chưa
            const checkClosed = setInterval(() => {
                if (popup.closed) {
                    clearInterval(checkClosed);
                }
            }, 500);
        }
        
        // Cập nhật preview khi thay đổi URL
        const imageInput = document.getElementById('image');
        if (imageInput) {
            imageInput.addEventListener('input', function() {
                const preview = document.getElementById('imagePreview');
                const container = document.getElementById('imagePreviewContainer');
                const value = this.value.trim();
                
                if (value) {
                    // Nếu là đường dẫn local, thêm ../
                    if (value.startsWith('uploads/')) {
                        preview.src = '../' + value;
                    } else {
                        preview.src = value;
                    }
                    container.classList.remove('hidden');
                } else {
                    container.classList.add('hidden');
                }
            });
        }
        
        // Lắng nghe message từ cửa sổ chọn ảnh
        window.addEventListener('message', function(event) {
            if (event.data && event.data.type === 'imageSelected') {
                const imagePath = event.data.path;
                document.getElementById('image').value = imagePath;
                document.getElementById('imagePreview').src = '../' + imagePath;
                document.getElementById('imagePreviewContainer').classList.remove('hidden');
                showUrlTab(); // Chuyển sang tab URL để hiển thị đường dẫn
            }
        });
        
        // Khởi tạo: hiển thị tab phù hợp
        <?php if ($edit_product && $edit_product['image']): ?>
            showUrlTab();
        <?php else: ?>
            showUploadTab();
        <?php endif; ?>
    </script>
</body>
</html>

