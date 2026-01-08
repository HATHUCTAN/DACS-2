<?php
session_start();

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Kiểm tra có product_id không
if (isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Thêm hoặc tăng số lượng sản phẩm trong giỏ
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    
    // Lưu thông báo thành công
    $_SESSION['message'] = 'Đã thêm sản phẩm vào giỏ hàng!';
}

// Chuyển hướng về trang trước đó
if (isset($_POST['category_id'])) {
    header('Location: category.php?id=' . $_POST['category_id']);
} else {
    header('Location: index.php');
}
exit;
?>