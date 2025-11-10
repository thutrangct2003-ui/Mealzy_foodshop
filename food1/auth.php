<?php
require_once 'db.php';
require_once 'backup_functions.php';

// Đăng nhập (dùng username hoặc email)
function login($usernameOrEmail, $password) {
    $db = getDB();
    // Cho phép đăng nhập với role 'customer' hoặc 'admin'
    $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND (role = 'customer' OR role = 'admin')");
    $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    
    return false;
}

// Đăng ký
function register($data) {
    $db = getDB();
    
    // Tạo username từ email nếu không có username
    $username = $data['username'] ?? '';
    if (empty($username)) {
        $email_parts = explode('@', $data['email']);
        $username = $email_parts[0] . '_' . time();
    }
    
    // Kiểm tra username đã tồn tại
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $username = $username . '_' . rand(1000, 9999); // Thêm số ngẫu nhiên nếu trùng
    }
    
    // Kiểm tra email đã tồn tại
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email đã tồn tại'];
    }
    
    // Insert với đầy đủ thông tin từ form - role = 'customer'
    $hashedPassword = password_hash($data['password'] ?? $data['mat_khau'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, phone, address, role) 
                          VALUES (?, ?, ?, ?, ?, ?, 'customer')");
    
    if ($stmt->execute([
        $username,
        $data['email'],
        $hashedPassword,
        $data['full_name'] ?? $data['ho_ten'] ?? '',
        $data['phone'] ?? $data['so_dien_thoai'] ?? '',
        $data['address'] ?? $data['dia_chi'] ?? ''
    ])) {
        $userId = $db->lastInsertId();
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $data['email'];
        $_SESSION['role'] = 'customer';
        
        // Log đăng ký khách hàng
        logUserRegistration($userId, [
            'full_name' => $data['full_name'] ?? $data['ho_ten'] ?? '',
            'email' => $data['email'],
            'username' => $username,
            'phone' => $data['phone'] ?? $data['so_dien_thoai'] ?? ''
        ]);
        
        return ['success' => true, 'message' => 'Đăng ký thành công'];
    }
    
    return ['success' => false, 'message' => 'Đăng ký thất bại'];
}

// Đăng xuất
function logout() {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $usernameOrEmail = $_POST['username'] ?? $_POST['email'] ?? '';
    $password = $_POST['password'] ?? $_POST['mat_khau'] ?? '';
    
    if (login($usernameOrEmail, $password)) {
        // Redirect về trang index (cả admin và customer)
        header('Location: ' . ($_POST['redirect'] ?? 'index.php'));
        exit;
    } else {
        $login_error = 'Tên đăng nhập/Email hoặc mật khẩu không đúng';
    }
}

// Xử lý đăng ký
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $result = register([
        'username' => $_POST['username'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? $_POST['mat_khau'] ?? '',
        'full_name' => $_POST['full_name'] ?? $_POST['ho_ten'] ?? '',
        'phone' => $_POST['phone'] ?? $_POST['so_dien_thoai'] ?? '',
        'address' => $_POST['address'] ?? $_POST['dia_chi'] ?? ''
    ]);
    
    if ($result['success']) {
        header('Location: index.php');
        exit;
    } else {
        $register_error = $result['message'];
    }
}

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    logout();
}
?>
