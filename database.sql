-- ============================================================
-- Sajilo Bazar - MySQL Database Schema
-- Run this in phpMyAdmin or MySQL CLI before starting the app
-- ============================================================

CREATE DATABASE IF NOT EXISTS sajilo_bazar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sajilo_bazar;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('customer','admin') DEFAULT 'customer',
    otp_code VARCHAR(10) DEFAULT NULL,
    otp_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    icon VARCHAR(100),
    image VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    rating DECIMAL(2,1) DEFAULT 0,
    reviews_count INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_new TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Cart table
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id VARCHAR(100),
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address TEXT,
    notes TEXT DEFAULT NULL,
    status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'cod',
    payment_status ENUM('unpaid','paid','failed') DEFAULT 'unpaid',
    transaction_uuid VARCHAR(100) DEFAULT NULL,
    esewa_ref_id VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Wishlist table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Product Reviews table
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(200) DEFAULT NULL,
    review TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY one_review_per_user_product (user_id, product_id)
);

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Categories — explicit IDs so products always reference the right category
INSERT INTO categories (id, name, slug, icon, image) VALUES
(1, 'Electronics',     'electronics',     'fa-laptop',        'assets/images/cat-electronics.jpg'),
(2, 'Fashion',         'fashion',         'fa-tshirt',        'assets/images/cat-fashion.jpg'),
(3, 'Shoes',           'shoes',           'fa-shoe-prints',   'assets/images/cat-shoes.jpg'),
(4, 'Mobile Phones',   'mobile-phones',   'fa-mobile-alt',    'assets/images/cat-mobile.jpg'),
(5, 'Home Appliances', 'home-appliances', 'fa-blender',       'assets/images/cat-home.jpg'),
(6, 'Sports',          'sports',          'fa-football-ball', 'assets/images/cat-sports.jpg')
ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), icon=VALUES(icon);

-- Reset auto_increment so new categories added via admin start from 7
ALTER TABLE categories AUTO_INCREMENT = 7;

-- Sample Products — category_id now matches explicit IDs above:
--   1 = Electronics, 2 = Fashion, 3 = Shoes, 4 = Mobile Phones, 5 = Home Appliances, 6 = Sports
INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, rating, reviews_count, is_featured, is_new) VALUES
(4, 'Samsung Galaxy S24 Ultra 5G',  'samsung-galaxy-s24-ultra', 'Flagship phone with 200MP camera and S-Pen',              185000.00, 170000.00,  50, 'assets/images/prod-s24.jpg',      4.8, 1240, 1, 1),
(1, 'Apple MacBook Air M3 13"',     'macbook-air-m3',           '8GB RAM, 256GB SSD, Stunning Retina Display',             235000.00,       NULL,  20, 'assets/images/prod-macbook.jpg',  4.9,  876, 1, 1),
(1, 'Sony WH-1000XM5 Headphones',   'sony-wh1000xm5',           'Industry-leading Noise Cancellation Wireless Headphones',  45000.00,  38000.00,  80, 'assets/images/prod-sony.jpg',     4.7,  654, 1, 0),
(4, 'iPhone 15 Pro Max 256GB',      'iphone-15-pro-max',        'Titanium design, A17 Pro chip, 48MP camera system',       220000.00,       NULL,  30, 'assets/images/prod-iphone.jpg',   4.9, 2100, 1, 0),
(2, 'Men''s Premium Polo Shirt',    'mens-polo-shirt',          '100% Cotton breathable polo for everyday wear',             1800.00,   1200.00, 200, 'assets/images/prod-polo.jpg',     4.2,  320, 1, 1),
(3, 'Nike Air Max 270 Running Shoes','nike-air-max-270',         'Max cushioning for all-day comfort',                      12500.00,   9800.00,  60, 'assets/images/prod-nike.jpg',     4.6,  890, 1, 0),
(5, 'Haier 1.5 Ton Inverter AC',    'haier-ac-1-5-ton',         'Energy saving 5 star inverter split AC',                  85000.00,  79000.00,  15, 'assets/images/prod-ac.jpg',       4.3,  445, 1, 1),
(1, 'Dell 27" 4K IPS Monitor',      'dell-27-4k-monitor',       'Ultra-sharp 4K display for professionals',                55000.00,       NULL,  25, 'assets/images/prod-monitor.jpg',  4.5,  210, 0, 1),
(6, 'Yonex Badminton Racket',       'yonex-badminton-racket',   'Professional grade carbon frame racket',                   4500.00,   3800.00, 100, 'assets/images/prod-racket.jpg',   4.4,  178, 0, 1),
(2, 'Women''s Casual Kurti Set',    'womens-kurti-set',         'Elegant floral printed kurti with palazzo',                2200.00,   1600.00, 150, 'assets/images/prod-kurti.jpg',    4.1,  520, 0, 1),
(4, 'Realme C55 6GB/128GB',         'realme-c55',               'MiniCapsule notification, 64MP AI camera',                18000.00,  16500.00,  75, 'assets/images/prod-realme.jpg',   4.0,  340, 0, 1),
(1, 'Logitech MX Master 3S Mouse',  'logitech-mx-master',       'Advanced wireless mouse for power users',                 14000.00,  12000.00,  40, 'assets/images/prod-mouse.jpg',    4.8,  780, 0, 1),
(6, 'Cosco Football Size 5',        'cosco-football-size5',     'Official match ball, durable PU material',                 3800.00,   3200.00,  80, 'assets/images/prod-football.jpg', 4.3,  95,  1, 1),
(6, 'Nivia Cricket Kit Junior',     'nivia-cricket-kit-junior', 'Complete junior cricket set — bat, pads, gloves, helmet',  8500.00,   7000.00,  40, 'assets/images/prod-cricket.jpg',  4.2,  62,  0, 1),
(3, 'Adidas Ultraboost 22',         'adidas-ultraboost-22',     'Premium running shoes with BOOST midsole cushioning',     15500.00,  13000.00,  45, 'assets/images/prod-adidas.jpg',   4.7,  430, 1, 1),
(5, 'Philips Air Fryer HD9200',     'philips-air-fryer',        '4.1L capacity, Rapid Air technology, 90% less fat',       18500.00,  15000.00,  30, 'assets/images/prod-airfryer.jpg', 4.5,  280, 0, 1)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Default admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('Admin', 'admin@sajilobazar.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE role='admin';

-- ============================================================
-- PATCH: Safe to run on existing installs (IF NOT EXISTS)
-- ============================================================
ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL AFTER shipping_address;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS transaction_uuid VARCHAR(100) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS esewa_ref_id VARCHAR(100) DEFAULT NULL;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) DEFAULT NULL;
ALTER TABLE users  ADD COLUMN IF NOT EXISTS otp_expiry DATETIME DEFAULT NULL;
