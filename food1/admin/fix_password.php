<?php
/**
 * Script fix password admin tự động
 * Truy cập: http://localhost/fastfood_shop/admin_new/fix_password.php
 * Script này sẽ tự động fix password cho admin thành 'admin123'
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$fixed = false;
$error = null;

try {
    $db = getDB();
    
    // Hash password đúng cho 'admin123'
    $correct_hash = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Cập nhật password
    $stmt = $db->prepare("UPDATE users SET Password = ? WHERE Username = 'admin'");
    $stmt->execute([$correct_hash]);
    
    // Kiểm tra lại
    $stmt = $db->prepare("SELECT Username, Password FROM users WHERE Username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin && password_verify('admin123', $admin['Password'])) {
        $fixed = true;
    } else {
        $error = "Không thể fix password";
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
    <title>Fix Password Admin</title>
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
                <i class="fas fa-tools text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-gray-900">Fix Password Admin</h2>
        </div>
        
        <?php if ($fixed): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <h3 class="font-bold mb-2"><i class="fas fa-check-circle mr-2"></i> ✅ Đã fix password thành công!</h3>
                <p class="mb-3">Password cho tài khoản <strong>admin</strong> đã được reset thành <strong>admin123</strong></p>
                <div class="mt-4">
                    <a href="login.php" class="inline-block bg-green-500 text-white px-6 py-3 rounded-lg hover:bg-green-600 font-semibold">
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
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg mb-4">
                <p><i class="fas fa-info-circle mr-2"></i> Script này sẽ tự động fix password cho admin thành 'admin123'</p>
            </div>
            <div class="text-center">
                <p class="text-gray-600">Vui lòng refresh trang để chạy script</p>
            </div>
        <?php endif; ?>
        
        <div class="mt-6 p-4 bg-blue-50 rounded-lg">
            <h4 class="font-semibold mb-2">Thông tin tài khoản:</h4>
            <ul class="text-sm text-gray-700">
                <li><strong>Username:</strong> admin</li>
                <li><strong>Password:</strong> admin123</li>
                <li><strong>Role:</strong> Admin</li>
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

