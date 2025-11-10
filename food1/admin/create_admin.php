<?php
/**
 * Script tạo/cập nhật tài khoản admin
 * Truy cập: http://localhost/fastfood_shop/admin_new/create_admin.php
 * 
 * Tài khoản:
 * Username: admin
 * Password: admin123@
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$created = false;
$error = null;
$username = 'admin';
$password = 'admin123@';

// Tự động chạy khi truy cập
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Script sẽ tự động chạy
}

try {
    $db = getDB();
    
    // Tạo hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Kiểm tra xem admin đã tồn tại chưa
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Cập nhật password cho admin đã tồn tại
        $stmt = $db->prepare("UPDATE users SET password = ?, role = 'admin', email = COALESCE(email, 'admin@mealzy.com'), full_name = COALESCE(full_name, 'Administrator') WHERE username = ?");
        $stmt->execute([$hashed_password, $username]);
        $action = "Cập nhật";
    } else {
        // Tạo admin mới
        $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hashed_password, 'admin@mealzy.com', 'Administrator', '0123456789', 'Admin Address', 'admin']);
        $action = "Tạo mới";
    }
    
    // Kiểm tra lại
    $stmt = $db->prepare("SELECT username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $created = true;
        $action_text = $action;
    } else {
        $error = "Không thể xác minh password sau khi tạo";
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo/Cập nhật Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-6">
            <div class="mx-auto h-16 w-16 bg-gradient-to-r from-[#FF9D00] to-red-500 rounded-full flex items-center justify-center mb-4">
                <i class="fas fa-user-shield text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-gray-900">Tạo/Cập nhật Admin</h2>
        </div>
        
        <?php if ($created): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <h3 class="font-bold mb-2">
                    <i class="fas fa-check-circle mr-2"></i> ✅ <?php echo $action_text; ?> tài khoản admin thành công!
                </h3>
                <div class="bg-white p-4 rounded-lg mt-3">
                    <p class="mb-2"><strong>Thông tin đăng nhập:</strong></p>
                    <table class="w-full text-left">
                        <tr>
                            <td class="py-1 font-semibold">Username:</td>
                            <td class="py-1"><code class="bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($username); ?></code></td>
                        </tr>
                        <tr>
                            <td class="py-1 font-semibold">Password:</td>
                            <td class="py-1"><code class="bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($password); ?></code></td>
                        </tr>
                        <tr>
                            <td class="py-1 font-semibold">Role:</td>
                            <td class="py-1"><span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold"><?php echo htmlspecialchars($admin['role']); ?></span></td>
                        </tr>
                    </table>
                </div>
                <div class="mt-4">
                    <a href="login.php" class="inline-block bg-green-500 text-white px-6 py-3 rounded-lg hover:bg-green-600 font-semibold shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập ngay
                    </a>
                </div>
            </div>
        <?php elseif ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                <h3 class="font-bold"><i class="fas fa-exclamation-circle mr-2"></i> ❌ Lỗi</h3>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php else: ?>
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded-lg mb-4">
                <p><i class="fas fa-info-circle mr-2"></i> Đang tạo/cập nhật tài khoản admin...</p>
                <p class="mt-2 text-sm">Vui lòng refresh trang để chạy script</p>
            </div>
        <?php endif; ?>
        
        <div class="mt-6 p-4 bg-gray-50 rounded-lg">
            <h4 class="font-semibold mb-2">Thông tin tài khoản sẽ được tạo:</h4>
            <ul class="text-sm text-gray-700 space-y-1">
                <li><i class="fas fa-user mr-2 text-gray-400"></i> <strong>Username:</strong> <?php echo htmlspecialchars($username); ?></li>
                <li><i class="fas fa-lock mr-2 text-gray-400"></i> <strong>Password:</strong> <?php echo htmlspecialchars($password); ?></li>
                <li><i class="fas fa-shield-alt mr-2 text-gray-400"></i> <strong>Role:</strong> Admin</li>
            </ul>
        </div>
        
        <div class="mt-6 text-center">
            <a href="login.php" class="text-gray-600 hover:text-gray-800">
                <i class="fas fa-arrow-left mr-2"></i> Quay lại đăng nhập
            </a>
        </div>
    </div>
</body>
</html>

