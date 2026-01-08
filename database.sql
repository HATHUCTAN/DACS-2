-- =========================================
-- DATABASE: electronics_store
-- =========================================

USE electronics_store;

SET FOREIGN_KEY_CHECKS = 0;

-- =========================================
-- USERS
-- =========================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100),
    password VARCHAR(255),
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, password, role) VALUES
('Admin', 'admin@electronics.vn', '123456', 'admin'),
('Nguyễn Văn A', 'user1@gmail.com', '123456', 'user'),
('Trần Thị B', 'user2@gmail.com', '123456', 'user');

-- =========================================
-- CATEGORIES
-- =========================================
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(100),
    icon VARCHAR(50),
    color VARCHAR(50),
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (slug, name, icon, color, image) VALUES
('resistors', 'Điện trở (Resistor)', '🔌', 'blue', 'resistor.jpg'),
('capacitors', 'Tụ điện (Capacitor)', '⚡', 'green', 'capacitor.jpg'),
('ics', 'IC & Vi mạch', '💻', 'purple', 'ic.jpg'),
('transistors', 'Transistor & Diode', '🔋', 'orange', 'transistor.jpg');

-- =========================================
-- PRODUCTS
-- =========================================
DROP TABLE IF EXISTS products;
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(150),
    price DECIMAL(10,2),
    image VARCHAR(255),
    rating DECIMAL(3,2) DEFAULT 5.0,
    description TEXT,
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (category_id, name, price, image, rating, description, stock) VALUES
(1, 'Điện trở 1KΩ 1/4W', 500, 'resistor_1k.jpg', 4.8, 'Điện trở carbon 1KΩ công suất 1/4W, độ chính xác 5%', 500),
(1, 'Điện trở 10KΩ 1/4W', 500, 'resistor_10k.jpg', 4.7, 'Điện trở carbon 10KΩ công suất 1/4W, độ chính xác 5%', 500),
(2, 'Tụ điện 100µF 25V', 2000, 'capacitor_100uf.jpg', 4.9, 'Tụ điện hóa học 100µF 25V, chính hãng', 200),
(2, 'Tụ điện 10µF 50V', 1500, 'capacitor_10uf.jpg', 4.6, 'Tụ điện hóa học 10µF 50V, chất lượng cao', 300),
(3, 'Arduino Uno R3', 150000, 'arduino_uno.jpg', 5.0, 'Board Arduino Uno R3 chính hãng, đầy đủ phụ kiện', 50),
(3, 'Raspberry Pi 4 Model B 4GB', 1200000, 'raspberry_pi4.jpg', 4.9, 'Raspberry Pi 4 Model B RAM 4GB, hàng chính hãng', 20),
(4, 'Transistor 2N2222 NPN', 3000, 'transistor_2n2222.jpg', 4.8, 'Transistor NPN công suất nhỏ, phổ biến', 400),
(4, 'Diode 1N4007', 1000, 'diode_1n4007.jpg', 4.7, 'Diode chỉnh lưu 1A 1000V, chất lượng tốt', 600);

-- =========================================
-- ORDERS
-- =========================================
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total DECIMAL(12,2),
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO orders (user_id, total, status) VALUES
(2, 4550000, 'completed'),
(3, 1800000, 'pending');

-- =========================================
-- ORDER ITEMS
-- =========================================
DROP TABLE IF EXISTS order_items;
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT,
    price DECIMAL(10,2)
);

INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(1, 1, 1, 4200000),
(1, 5, 1, 50000),
(2, 3, 1, 1800000);

-- =========================================
-- PROMOTIONS
-- =========================================
DROP TABLE IF EXISTS promotions;
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50),
    discount INT,
    start_date DATE,
    end_date DATE
);

INSERT INTO promotions (code, discount, start_date, end_date) VALUES
('SALE10', 10, '2025-01-01', '2025-12-31'),
('TET20', 20, '2025-02-01', '2025-02-15');

-- =========================================
-- PASSWORD RESET TOKENS
-- =========================================
DROP TABLE IF EXISTS password_reset_tokens;
CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100),
    token VARCHAR(255),
    expires_at DATETIME
);

SET FOREIGN_KEY_CHECKS = 1;
