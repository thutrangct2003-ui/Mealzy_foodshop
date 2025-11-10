<?php
// Cấu hình database
define('DB_HOST', 'localhost');
define('DB_NAME', 'fastfood_db');  // Database chung cho admin và website
define('DB_USER', 'root');
define('DB_PASS', '');

// Cấu hình đường dẫn
define('BASE_URL', 'http://localhost/fastfood_shop');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Cấu hình phân quyền
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'customer');

// Khởi động session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Hàm helper
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit;
    }
}

function formatPrice($price) {
    return number_format($price, 0, ',', '.') . ' đ';
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}
?>

