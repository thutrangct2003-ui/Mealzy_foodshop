<?php
/**
 * Hệ thống tự động audit log
 * Tự động lưu tất cả các thay đổi dữ liệu trên website (web admin và web chính)
 */

require_once 'db.php';

/**
 * Ghi log vào bảng audit_log
 */
function logAudit($action, $table_name, $record_id, $data = [], $user_id = null, $description = '') {
    try {
        $db = getDB();
        
        // Lấy user_id từ session nếu không được truyền vào
        if ($user_id === null && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        }
        
        // Lấy username/email từ session
        $username = $_SESSION['username'] ?? $_SESSION['email'] ?? 'System';
        
        // Chuyển đổi data thành JSON
        $data_json = !empty($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;
        
        // Tạo mô tả tự động nếu không có
        if (empty($description)) {
            $action_names = [
                'create' => 'Tạo mới',
                'update' => 'Cập nhật',
                'delete' => 'Xóa',
                'register' => 'Đăng ký',
                'order' => 'Đặt hàng',
                'upload' => 'Tải lên'
            ];
            $description = ($action_names[$action] ?? ucfirst($action)) . ' ' . $table_name;
            if ($record_id) {
                $description .= ' (ID: ' . $record_id . ')';
            }
        }
        
        $stmt = $db->prepare("INSERT INTO audit_log (action, table_name, record_id, data, user_id, username, description, ip_address, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $action,
            $table_name,
            $record_id,
            $data_json,
            $user_id,
            $username,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
        
        return true;
    } catch (Exception $e) {
        // Không throw error để không làm gián đoạn quá trình chính
        error_log("Audit log error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log khi khách hàng đăng ký
 */
function logUserRegistration($user_id, $user_data) {
    return logAudit(
        'register',
        'users',
        $user_id,
        [
            'full_name' => $user_data['full_name'] ?? '',
            'email' => $user_data['email'] ?? '',
            'username' => $user_data['username'] ?? '',
            'phone' => $user_data['phone'] ?? ''
        ],
        $user_id,
        'Khách hàng mới đăng ký: ' . ($user_data['full_name'] ?? $user_data['email'] ?? '')
    );
}

/**
 * Log khi có đơn hàng mới
 */
function logOrder($order_id, $order_data) {
    return logAudit(
        'order',
        'orders',
        $order_id,
        [
            'order_code' => $order_data['order_code'] ?? '',
            'user_id' => $order_data['user_id'] ?? null,
            'total_amount' => $order_data['total_amount'] ?? 0,
            'payment_method' => $order_data['payment_method'] ?? '',
            'status' => $order_data['status'] ?? 'pending'
        ],
        $order_data['user_id'] ?? null,
        'Đơn hàng mới: ' . ($order_data['order_code'] ?? '') . ' - Tổng tiền: ' . number_format($order_data['total_amount'] ?? 0, 0, ',', '.') . ' đ'
    );
}

/**
 * Log khi sản phẩm được thêm/sửa/xóa
 */
function logProduct($action, $product_id, $old_data = null, $new_data = null) {
    $data = [];
    if ($old_data) {
        $data['old'] = $old_data;
    }
    if ($new_data) {
        $data['new'] = $new_data;
    }
    
    $description = '';
    if ($action === 'create') {
        $description = 'Thêm sản phẩm mới: ' . ($new_data['name'] ?? '');
    } elseif ($action === 'update') {
        $description = 'Cập nhật sản phẩm: ' . ($new_data['name'] ?? $old_data['name'] ?? '');
    } elseif ($action === 'delete') {
        $description = 'Xóa sản phẩm: ' . ($old_data['name'] ?? '');
    }
    
    return logAudit($action, 'products', $product_id, $data, null, $description);
}

/**
 * Log khi danh mục được thêm/sửa/xóa
 */
function logCategory($action, $category_id, $old_data = null, $new_data = null) {
    $data = [];
    if ($old_data) {
        $data['old'] = $old_data;
    }
    if ($new_data) {
        $data['new'] = $new_data;
    }
    
    $description = '';
    if ($action === 'create') {
        $description = 'Thêm danh mục mới: ' . ($new_data['name'] ?? '');
    } elseif ($action === 'update') {
        $description = 'Cập nhật danh mục: ' . ($new_data['name'] ?? $old_data['name'] ?? '');
    } elseif ($action === 'delete') {
        $description = 'Xóa danh mục: ' . ($old_data['name'] ?? '');
    }
    
    return logAudit($action, 'categories', $category_id, $old_data, null, $description);
}

/**
 * Log khi hình ảnh được thêm/sửa/xóa
 */
function logImage($action, $image_id, $image_data = null) {
    $description = '';
    if ($action === 'create') {
        $description = 'Thêm hình ảnh mới cho sản phẩm ID: ' . ($image_data['product_id'] ?? '');
    } elseif ($action === 'update') {
        $description = 'Cập nhật hình ảnh ID: ' . $image_id;
    } elseif ($action === 'delete') {
        $description = 'Xóa hình ảnh ID: ' . $image_id;
    }
    
    return logAudit($action, 'images', $image_id, $image_data, null, $description);
}


?>

