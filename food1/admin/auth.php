<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Đăng nhập - Liên kết với database food_admin
function login($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    
    return false;
}

// Đăng xuất
function logout() {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (login($username, $password)) {
        if (isAdmin()) {
            header('Location: index.php');
        } else {
            header('Location: ../index.php');
        }
        exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không đúng';
    }
}

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    logout();
}
?>

