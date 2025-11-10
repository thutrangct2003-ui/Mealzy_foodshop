<?php
/**
 * API endpoint để tự động lưu trữ dữ liệu
 * Hỗ trợ auto-save khi cập nhật sản phẩm trong admin panel
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../functions.php';
require_once __DIR__ . '/../../backup_functions.php';

header('Content-Type: application/json');

// Kiểm tra đăng nhập và quyền admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Chỉ xử lý POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$db = getDB();
$action = $input['action'];
$response = ['success' => false, 'message' => ''];

try {
    switch ($action) {
        case 'save_product':
            // Auto-save sản phẩm
            $product_id = $input['id'] ?? null;
            $name = $input['name'] ?? '';
            $description = $input['description'] ?? '';
            $price = $input['price'] ?? 0;
            $image_url = $input['image_url'] ?? '';
            $category = $input['category'] ?? '';
            $in_stock = isset($input['in_stock']) && $input['in_stock'] ? 1 : 0;
            
            // Validate
            if (empty($name) || $price <= 0) {
                throw new Exception('Tên sản phẩm và giá là bắt buộc');
            }
            
            // Lấy category_id
            $category_id = null;
            if (!empty($category)) {
                if (is_numeric($category)) {
                    $category_id = intval($category);
                } else {
                    $catStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
                    $catStmt->execute([$category]);
                    $cat = $catStmt->fetch();
                    if ($cat) {
                        $category_id = $cat['id'];
                    } else {
                        $catStmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
                        $catStmt->execute([$category]);
                        $category_id = $db->lastInsertId();
                    }
                }
            }
            
            if ($product_id) {
                // Update existing product
                $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $old_product = $stmt->fetch();
                
                if (!$old_product) {
                    throw new Exception('Không tìm thấy sản phẩm');
                }
                
                $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, 
                                      category_id = ?, in_stock = ? WHERE id = ?");
                $stmt->execute([$name, $description, $price, $image_url, $category_id, $in_stock, $product_id]);
                
                // Log cập nhật
                logProduct('update', $product_id, $old_product, [
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'image' => $image_url,
                    'category_id' => $category_id,
                    'in_stock' => $in_stock
                ]);
                
                // Đồng bộ hình ảnh
                if (!empty($image_url)) {
                    syncProductImageToImages($product_id, $image_url, $name);
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Đã tự động lưu sản phẩm',
                    'product_id' => $product_id,
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            } else {
                // Create new product
                $stmt = $db->prepare("INSERT INTO products (name, description, price, image, category_id, in_stock) 
                                      VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $price, $image_url, $category_id, $in_stock]);
                $product_id = $db->lastInsertId();
                
                // Log tạo mới
                logProduct('create', $product_id, null, [
                    'name' => $name,
                    'price' => $price,
                    'category_id' => $category_id,
                    'image' => $image_url
                ]);
                
                // Đồng bộ hình ảnh
                if (!empty($image_url)) {
                    syncProductImageToImages($product_id, $image_url, $name);
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Đã tự động tạo sản phẩm mới',
                    'product_id' => $product_id,
                    'timestamp' => date('Y-m-d H:i:s')
                ];
            }
            break;
            
        case 'check_sync':
            // Kiểm tra có thay đổi nào mới không
            $last_check = $input['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
            
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM audit_log 
                                  WHERE table_name = 'products' 
                                  AND created_at > ?");
            $stmt->execute([$last_check]);
            $result = $stmt->fetch();
            
            $response = [
                'success' => true,
                'has_changes' => $result['count'] > 0,
                'change_count' => $result['count'],
                'last_check' => date('Y-m-d H:i:s')
            ];
            break;
            
        case 'get_latest_changes':
            // Lấy các thay đổi mới nhất
            $limit = $input['limit'] ?? 10;
            $stmt = $db->prepare("SELECT * FROM audit_log 
                                  WHERE table_name = 'products' 
                                  ORDER BY created_at DESC 
                                  LIMIT ?");
            $stmt->execute([$limit]);
            $changes = $stmt->fetchAll();
            
            $response = [
                'success' => true,
                'changes' => $changes,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(500);
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
