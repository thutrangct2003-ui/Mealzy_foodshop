<?php
require_once 'config_new.php';

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            // Hiển thị lỗi chi tiết hơn
            $error_msg = "Kết nối database thất bại: " . $e->getMessage() . "\n";
            $error_msg .= "Thông tin kết nối:\n";
            $error_msg .= "- Host: " . DB_HOST . "\n";
            $error_msg .= "- Database: " . DB_NAME . "\n";
            $error_msg .= "- User: " . DB_USER . "\n";
            $error_msg .= "\nHãy kiểm tra:\n";
            $error_msg .= "1. MySQL đã được khởi động chưa?\n";
            $error_msg .= "2. Database '" . DB_NAME . "' đã được tạo chưa? (Chạy file database_new.sql)\n";
            $error_msg .= "3. Username và Password trong config_new.php có đúng không?\n";
            die($error_msg);
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

function getDB() {
    return Database::getInstance()->getConnection();
}

// Helper function để lấy user hiện tại
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
?>

