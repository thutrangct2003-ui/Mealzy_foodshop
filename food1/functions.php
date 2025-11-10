<?php
require_once 'config.php';
require_once 'db.php';

// Lưu ý: isLoggedIn(), isAdmin(), formatPrice() đã được định nghĩa trong config.php
// Lưu ý: getCurrentUser() đã được định nghĩa trong db.php

// Lấy danh mục
function getCategories() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM categories ORDER BY name");
    return $stmt->fetchAll();
}

// Lấy sản phẩm
function getProducts($category_id = null, $search = null, $limit = null) {
    $db = getDB();
    $sql = "SELECT p.*, c.name as category_name,
                   COALESCE(i.image_url, p.image) as image,
                   i.image_url as primary_image
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN (
                SELECT i1.product_id, i1.image_url
                FROM images i1
                INNER JOIN (
                    SELECT product_id, MIN(sort_order) as min_sort, MAX(created_at) as max_date
                    FROM images
                    GROUP BY product_id
                ) i2 ON i1.product_id = i2.product_id 
                    AND i1.sort_order = i2.min_sort
                LEFT JOIN images i3 ON i1.product_id = i3.product_id 
                    AND i1.sort_order = i3.sort_order 
                    AND i3.created_at > i1.created_at
                WHERE i3.id IS NULL
            ) i ON p.id = i.product_id
            WHERE p.in_stock = 1";  // Chỉ hiển thị sản phẩm còn hàng
    $params = [];
    
    if ($category_id) {
        $sql .= " AND p.category_id = ?";
        $params[] = $category_id;
    }
    
    if ($search) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $sql .= " ORDER BY p.id DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Lấy một sản phẩm
function getProduct($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT p.*, c.name as category_name,
                                 COALESCE(i.image_url, p.image) as image,
                                 i.image_url as primary_image
                         FROM products p 
                         LEFT JOIN categories c ON p.category_id = c.id 
                         LEFT JOIN (
                             SELECT i1.product_id, i1.image_url
                             FROM images i1
                             INNER JOIN (
                                 SELECT product_id, MIN(sort_order) as min_sort
                                 FROM images
                                 GROUP BY product_id
                             ) i2 ON i1.product_id = i2.product_id 
                                 AND i1.sort_order = i2.min_sort
                             LEFT JOIN images i3 ON i1.product_id = i3.product_id 
                                 AND i1.sort_order = i3.sort_order 
                                 AND i3.created_at > i1.created_at
                             WHERE i3.id IS NULL
                             LIMIT 1
                         ) i ON p.id = i.product_id
                         WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Lấy hình ảnh sản phẩm
function getProductImages($product_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM images WHERE product_id = ? ORDER BY sort_order ASC, created_at DESC");
    $stmt->execute([$product_id]);
    return $stmt->fetchAll();
}

// Lấy số lượng giỏ hàng
function getCartCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// Lấy giỏ hàng
function getCart() {
    if (!isLoggedIn()) {
        return [];
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT c.*, p.name, p.price, p.image, p.in_stock 
                         FROM cart c 
                         JOIN products p ON c.product_id = p.id 
                         WHERE c.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart = $stmt->fetchAll();
    
    // Tính tổng tiền cho mỗi item
    foreach ($cart as &$item) {
        $item['total_price'] = $item['quantity'] * $item['price'];
    }
    
    return $cart;
}

// Xử lý upload ảnh
function uploadImage($file, $prefix = 'product') {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) {
        return null;
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
    $target = UPLOAD_DIR . 'products/' . $filename;
    
    // Tạo thư mục nếu chưa có
    $uploadDir = dirname($target);
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $target)) {
        return 'uploads/products/' . $filename;
    }
    
    return null;
}

// Tự động đồng bộ hình ảnh từ products.image sang bảng images (2 chiều)
function syncProductImageToImages($product_id, $image_url, $product_name = null) {
    if (empty($image_url)) {
        return false;
    }
    
    $db = getDB();
    
    // Lấy tên sản phẩm nếu chưa có
    if (empty($product_name)) {
        $stmt = $db->prepare("SELECT name FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        if (!$product) {
            return false;
        }
        $product_name = $product['name'];
    }
    
    // Kiểm tra xem hình ảnh đã tồn tại trong bảng images chưa (cùng URL)
    $stmt = $db->prepare("SELECT id FROM images WHERE product_id = ? AND image_url = ?");
    $stmt->execute([$product_id, $image_url]);
    $existing_same_url = $stmt->fetch();
    
    // Kiểm tra xem sản phẩm có hình ảnh chính nào trong bảng images chưa (sort_order = 0)
    $stmt = $db->prepare("SELECT id, image_url FROM images WHERE product_id = ? AND sort_order = 0 LIMIT 1");
    $stmt->execute([$product_id]);
    $main_image = $stmt->fetch();
    
    if ($main_image) {
        // Đã có hình ảnh chính (sort_order = 0)
        if ($main_image['image_url'] === $image_url) {
            // URL giống nhau, không cần làm gì
            return true;
        } else {
            // URL khác nhau, cập nhật hình ảnh chính
            $stmt = $db->prepare("UPDATE images SET image_url = ?, alt_text = ? WHERE id = ?");
            $stmt->execute([
                $image_url,
                'Hình ảnh của ' . $product_name,
                $main_image['id']
            ]);
            return true;
        }
    } else {
        // Chưa có hình ảnh chính (sort_order = 0)
        // Kiểm tra xem có hình ảnh nào khác với URL này không
        if ($existing_same_url) {
            // Hình ảnh với URL này đã tồn tại nhưng không phải là hình ảnh chính
            // Cập nhật sort_order thành 0 để làm hình ảnh chính
            $stmt = $db->prepare("UPDATE images SET sort_order = 0, alt_text = ? WHERE id = ?");
            $stmt->execute([
                'Hình ảnh của ' . $product_name,
                $existing_same_url['id']
            ]);
        } else {
            // Chưa có hình ảnh nào với URL này, thêm mới làm hình ảnh chính
            $stmt = $db->prepare("INSERT INTO images (product_id, image_url, alt_text, sort_order, created_at) 
                                  VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([
                $product_id,
                $image_url,
                'Hình ảnh của ' . $product_name
            ]);
        }
        return true;
    }
}
?>
