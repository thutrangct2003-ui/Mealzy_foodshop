<?php
/**
 * API endpoint để kiểm tra trạng thái đồng bộ hóa
 * Sử dụng để đồng bộ hóa real-time giữa các trang
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Xử lý preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Cho phép cả admin và user thông thường truy cập (để đồng bộ từ trang chủ)
// Không cần kiểm tra đăng nhập vì đây là API công khai để đồng bộ dữ liệu

$db = getDB();

// Lấy thời điểm kiểm tra cuối cùng từ request
$last_check = $_GET['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
$table_name = $_GET['table'] ?? 'products';

try {
    // Kiểm tra có thay đổi nào mới không
    $stmt = $db->prepare("SELECT COUNT(*) as count, MAX(created_at) as last_change 
                          FROM audit_log 
                          WHERE table_name = ? 
                          AND created_at > ?");
    $stmt->execute([$table_name, $last_check]);
    $result = $stmt->fetch();
    
    $has_changes = $result['count'] > 0;
    
    // Nếu có thay đổi, lấy chi tiết
    $changes = [];
    if ($has_changes) {
        $stmt = $db->prepare("SELECT id, action, table_name, record_id, description, created_at, username 
                              FROM audit_log 
                              WHERE table_name = ? 
                              AND created_at > ? 
                              ORDER BY created_at DESC 
                              LIMIT 20");
        $stmt->execute([$table_name, $last_check]);
        $changes = $stmt->fetchAll();
    }
    
    // Lấy thống kê tổng quan
    $stmt = $db->query("SELECT COUNT(*) as total_products FROM products");
    $stats = $stmt->fetch();
    
    $response = [
        'success' => true,
        'has_changes' => $has_changes,
        'change_count' => $result['count'],
        'last_change' => $result['last_change'],
        'changes' => $changes,
        'stats' => [
            'total_products' => $stats['total_products']
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
