<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once 'auth.php';

$pageTitle = 'Đăng nhập Admin';

// Nếu đã đăng nhập, chuyển hướng
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: index.php');
    } else {
        header('Location: ../index.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Mealzy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center">
            <div class="mx-auto h-16 w-16 bg-gradient-to-r from-[#FF9D00] to-red-500 rounded-full flex items-center justify-center mb-4">
                <i class="fas fa-lock text-white text-2xl"></i>
            </div>
            <h2 class="text-3xl font-extrabold text-gray-900">
                Đăng nhập Admin
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                Hệ thống quản trị Mealzy
            </p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form class="mt-8 space-y-6" method="POST" action="">
            <input type="hidden" name="action" value="login">
            
            <div class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-gray-400"></i> Tên đăng nhập hoặc Email
                    </label>
                    <input id="username" name="username" type="text" required 
                           class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="Nhập tên đăng nhập hoặc email">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-gray-400"></i> Mật khẩu
                    </label>
                    <input id="password" name="password" type="password" required 
                           class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="Nhập mật khẩu">
                </div>
            </div>
            
            <div>
                <button type="submit" 
                        class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-[#FF9D00] to-red-500 hover:from-[#FF9D00] hover:to-red-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#FF9D00] transform hover:scale-105 transition-all duration-200 shadow-lg">
                    <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                        <i class="fas fa-sign-in-alt text-white"></i>
                    </span>
                    Đăng nhập
                </button>
            </div>
            
            <div class="text-center space-y-2">
                <p class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-1"></i>
                    Tài khoản mẫu: <strong>admin</strong> / <strong>admin123@</strong>
                </p>
                <p class="text-xs text-blue-600">
                    <a href="create_admin.php" class="hover:underline">
                        <i class="fas fa-tools mr-1"></i> Chưa có tài khoản? Tạo admin ngay
                    </a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>

