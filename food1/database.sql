-- Xóa database cũ nếu tồn tại (sẽ xóa hết mọi thứ)
DROP DATABASE IF EXISTS fastfood_db;

-- Tạo database mới
CREATE DATABASE fastfood_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fastfood_db;

-- Tắt foreign key checks để xóa bảng dễ dàng
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

-- Xóa tất cả bảng (bảng con trước)
DROP TABLE IF EXISTS
    audit_log,
    order_items,
    cart,
    images,
    orders,
    products,
    vouchers,
    categories,
    users;

-- Bật lại foreign key checks
SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    address TEXT NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (full_name, email, username, password, phone, address, role) VALUES 
('Admin Mealzy', 'admin@mealzy.com', 'admin', 'admin123123', '0123456789', '123 Admin Street', 'admin')
ON DUPLICATE KEY UPDATE password = VALUES(password);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    image VARCHAR(255)
);

-- Thêm danh mục mẫu để phân loại sản phẩm
INSERT INTO categories (name) VALUES
('Đồ uống'),
('Cơm'),
('Trái cây'),
('Ăn vặt'),
('Bún, Mì, Phở'),
('Trà Sữa'),
('Combo'),
('Gà rán, Pizza');

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) NOT NULL,
    description TEXT,
    in_stock TINYINT(1) DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    image_url VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    discount_type ENUM('percent', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    expiry_date DATE,
    description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    total_amount DECIMAL(10,2) NOT NULL,
    voucher_id INT NULL,
    payment_method ENUM('COD', 'BankTransfer', 'Momo', 'VNPay') NOT NULL DEFAULT 'COD',
    status ENUM('pending', 'processing', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE SET NULL
);

CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Bảng audit_log để lưu tất cả các thay đổi dữ liệu
-- Tự động ghi log khi có thay đổi trên web admin và web chính
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(50) NOT NULL COMMENT 'Hành động: create, update, delete, register, order',
    table_name VARCHAR(50) NOT NULL COMMENT 'Tên bảng được thay đổi: users, products, categories, orders, images',
    record_id INT COMMENT 'ID của bản ghi bị thay đổi',
    data TEXT COMMENT 'Dữ liệu chi tiết dạng JSON (old/new data)',
    user_id INT COMMENT 'ID người dùng thực hiện (liên kết với bảng users)',
    username VARCHAR(100) COMMENT 'Tên đăng nhập/email của người dùng',
    description TEXT COMMENT 'Mô tả chi tiết hành động',
    ip_address VARCHAR(45) COMMENT 'Địa chỉ IP của người dùng',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời gian thực hiện',
    INDEX idx_table_record (table_name, record_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    INDEX idx_user_id (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) COMMENT='Bảng lưu lịch sử thay đổi dữ liệu tự động';

-- Thêm sản phẩm mẫu để minh họa phân loại theo danh mục
-- Ví dụ: Trà sữa trân châu thuộc danh mục "Đồ uống" (category_id = 1)
INSERT INTO products (name, category_id, price, image, description, in_stock) VALUES
('Trà sữa trân châu', 1, 35000, 'https://via.placeholder.com/300x300?text=Tra+sua', 'Trà sữa thơm ngon với trân châu đen giòn dai', 1),
('Coca Cola', 1, 20000, 'https://via.placeholder.com/300x300?text=Coca', 'Nước ngọt có gas Coca Cola', 1),
('Burger bò phô mai', 2, 65000, 'https://via.placeholder.com/300x300?text=Burger', 'Burger bò thịt tươi với phô mai', 1),
('Pizza hải sản', 2, 120000, 'https://via.placeholder.com/300x300?text=Pizza', 'Pizza hải sản đầy đủ topping', 1),
('Khoai tây chiên', 3, 25000, 'https://via.placeholder.com/300x300?text=Khoai+tay', 'Khoai tây chiên giòn rụm', 1),
('Nem nướng', 3, 40000, 'https://via.placeholder.com/300x300?text=Nem', 'Nem nướng thơm lừng', 1),
('Kem ốc quế', 4, 30000, 'https://via.placeholder.com/300x300?text=Kem', 'Kem ốc quế vị vani', 1),
('Bánh flan', 4, 25000, 'https://via.placeholder.com/300x300?text=Flan', 'Bánh flan mềm mịn', 1),
('Combo 1 người', 5, 85000, 'https://via.placeholder.com/300x300?text=Combo', 'Combo gồm burger + khoai tây + nước', 1),
('Bánh mì kẹp', 6, 30000, 'https://via.placeholder.com/300x300?text=Banh+mi', 'Bánh mì kẹp thịt nướng', 1);

-- Đồng bộ hình ảnh từ bảng products sang bảng images
-- Tự động thêm hình ảnh từ products.image vào bảng images cho tất cả sản phẩm
INSERT INTO images (product_id, image_url, alt_text, sort_order, created_at)
SELECT 
    p.id as product_id,
    p.image as image_url,
    CONCAT('Hình ảnh của ', p.name) as alt_text,
    0 as sort_order,
    NOW() as created_at
FROM products p
WHERE p.image IS NOT NULL 
  AND p.image != ''
ORDER BY p.id;
