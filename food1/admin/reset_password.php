<?php
/**
 * Script reset password admin
 * Truy cập: http://localhost/fastfood_shop/admin_new/reset_password.php
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Reset password cho admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    try {
        $db = getDB();
        $new_password = $_POST['password'] ?? 'admin123';
        
        // Tạo hash mới cho password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Cập nhật password cho admin
        $stmt = $db->prepare("UPDATE users SET Password = ? WHERE Username = 'admin'");
        $stmt->execute([$hashed_password]);
        
        $success = "✅ Đã reset password thành công!";
        $success .= "<br>Username: <strong>admin</strong>";
        $success .= "<br>Password mới: <strong>$new_password</strong>";
    } catch (Exception $e) {
        $error = "❌ Lỗi: " . $e->getMessage();
    }
}

// Kiểm tra password hiện tại
$db = getDB();
$stmt = $db->prepare("SELECT Username, Password, Role FROM users WHERE Username = 'admin'");
$stmt->execute();
$admin = $stmt->fetch();

// Test password
$test_password = 'admin123';
$password_match = false;
if ($admin) {
    $password_match = password_verify($test_password, $admin['Password']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Admin</title>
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
                <i class="fas fa-key text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-gray-900">Reset Password Admin</h2>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <?php echo $success; ?>
                <div class="mt-4">
                    <a href="login.php" class="inline-block bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600">
                        <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập ngay
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="mb-6">
            <h3 class="font-semibold mb-3">Trạng thái hiện tại:</h3>
            <?php if ($admin): ?>
                <div class="bg-gray-50 p-4 rounded-lg mb-4">
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($admin['Username']); ?></p>
                    <p><strong>Role:</strong> <?php echo htmlspecialchars($admin['Role']); ?></p>
                    <p class="mt-2">
                        <?php if ($password_match): ?>
                            <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i> Password 'admin123' KHỚP ✅</span>
                        <?php else: ?>
                            <span class="text-red-600"><i class="fas fa-times-circle mr-1"></i> Password 'admin123' KHÔNG KHỚP ❌</span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <p class="text-red-600">❌ Không tìm thấy tài khoản admin!</p>
            <?php endif; ?>
        </div>
        
        <form method="POST" action="">
            <div class="mb-4">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-lock mr-2 text-gray-400"></i> Password mới
                </label>
                <input id="password" name="password" type="text" 
                       value="admin123"
                       class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
                <p class="text-xs text-gray-500 mt-1">Mặc định: admin123</p>
            </div>
            
            <button type="submit" name="reset" value="1"
                    class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-[#FF9D00] to-red-500 hover:from-[#FF9D00] hover:to-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF9D00] transform hover:scale-105 transition-all duration-200 shadow-lg">
                <i class="fas fa-sync-alt mr-2"></i> Reset Password
            </button>
        </form>
        
        <div class="mt-6 text-center">
            <a href="login.php" class="text-gray-600 hover:text-gray-800">
                <i class="fas fa-arrow-left mr-2"></i> Quay lại đăng nhập
            </a>
        </div>
        
        <div class="mt-6 p-4 bg-blue-50 rounded-lg">
            <p class="text-sm text-gray-700">
                <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                <strong>Lưu ý:</strong> Sau khi reset, bạn có thể đăng nhập với username và password mới.
            </p>
        </div>
    </div>
</body>
</html>

