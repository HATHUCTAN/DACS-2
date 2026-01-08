<?php
require_once 'config.php';

function getCategories() {
    $conn = getDBConnection();
    $categories = [];
    
    $sql = "SELECT id, slug, name, icon, color FROM categories ORDER BY id";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $categories[$row['slug']] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'icon' => $row['icon'],
                'color' => $row['color']
            ];
        }
    }
    
    closeDBConnection($conn);
    return $categories;
}

function getAllProducts() {
    $conn = getDBConnection();
    $all_products = [];
    
    $sql_cat = "SELECT id, slug FROM categories ORDER BY id";
    $result_cat = $conn->query($sql_cat);
    
    $categories_map = [];
    if ($result_cat && $result_cat->num_rows > 0) {
        while ($row = $result_cat->fetch_assoc()) {
            $categories_map[$row['slug']] = $row['id'];
        }
    }
 
    foreach ($categories_map as $slug => $category_id) {
        $sql = "SELECT id, name, price, image, rating, description, stock 
                FROM products 
                WHERE category_id = ? 
                ORDER BY rating DESC, id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $all_products[$slug] = [];
        while ($row = $result->fetch_assoc()) {
            $all_products[$slug][] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'image' => $row['image'],
                'rating' => floatval($row['rating']),
                'desc' => $row['description'],
                'stock' => intval($row['stock'])
            ];
        }
        
        $stmt->close();
    }
    
    closeDBConnection($conn);
    return $all_products;
}


function getProductsByCategory($category_slug) {
    $conn = getDBConnection();
    $products = [];
    
    // Lấy category id từ slug
    $sql_cat = "SELECT id FROM categories WHERE slug = ?";
    $stmt_cat = $conn->prepare($sql_cat);
    $stmt_cat->bind_param("s", $category_slug);
    $stmt_cat->execute();
    $result_cat = $stmt_cat->get_result();
    
    if ($result_cat && $result_cat->num_rows > 0) {
        $category = $result_cat->fetch_assoc();
        $category_id = $category['id'];
        
        $sql = "SELECT id, name, price, image, rating, description, stock 
                FROM products 
                WHERE category_id = ? 
                ORDER BY rating DESC, id";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'image' => $row['image'],
                'rating' => floatval($row['rating']),
                'desc' => $row['description'],
                'stock' => intval($row['stock'])
            ];
        }
        
        $stmt->close();
    }
    
    $stmt_cat->close();
    closeDBConnection($conn);
    return $products;
}


try {
    $categories = getCategories();
    $all_products = getAllProducts();
} catch (Exception $e) {
    $categories = [];
    $all_products = [];
}

function getProductById($product_id) {
    $conn = getDBConnection();
    $product = null;
    
    $sql = "SELECT p.id, p.name, p.price, p.image, p.rating, p.description, p.stock, c.slug as category_slug, c.name as category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $product = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => floatval($row['price']),
            'image' => $row['image'],
            'rating' => floatval($row['rating']),
            'desc' => $row['description'],
            'stock' => intval($row['stock']),
            'category_slug' => $row['category_slug'],
            'category_name' => $row['category_name']
        ];
    }
    
    $stmt->close();
    closeDBConnection($conn);
    return $product;
}

function getCartTotal() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    
    $total = 0;
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = getProductById($product_id);
        if ($product) {
            $total += $product['price'] * $quantity;
        }
    }
    return $total;
}

function searchProducts($keyword) {
    $conn = getDBConnection();
    $products = [];
    
    if (empty(trim($keyword))) {
        closeDBConnection($conn);
        return $products;
    }
    
    $search_term = '%' . $conn->real_escape_string($keyword) . '%';
    
    $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug, c.icon as category_icon
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.name LIKE ? 
               OR p.description LIKE ?
            ORDER BY 
                CASE 
                    WHEN p.name LIKE ? THEN 1
                    WHEN p.description LIKE ? THEN 2
                    ELSE 3
                END,
                p.rating DESC,
                p.id DESC";
    
    $stmt = $conn->prepare($sql);
    $search_term_exact = '%' . $conn->real_escape_string($keyword) . '%';
    $stmt->bind_param("ssss", $search_term, $search_term, $search_term_exact, $search_term_exact);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'price' => floatval($row['price']),
                'image' => $row['image'],
                'rating' => floatval($row['rating']),
                'desc' => $row['description'],
                'stock' => intval($row['stock']),
                'category_name' => $row['category_name'],
                'category_slug' => $row['category_slug'],
                'category_icon' => $row['category_icon']
            ];
        }
    }
    
    $stmt->close();
    closeDBConnection($conn);
    return $products;
}
?>
