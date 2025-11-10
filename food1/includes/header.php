<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    // Xóa tất cả biến session
    $_SESSION = array();
    
    // Xóa cookie session nếu có
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Hủy session
    session_destroy();
    
    // Chuyển hướng về trang chủ
    header('Location: index.php');
    exit;
}

$cartCount = getCartCount();
$categories = getCategories();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Mealzy - Đồ Ăn Nhanh'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Smooth scroll */
        html {
            scroll-behavior: smooth;
        }
        /* Custom animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-gray-50">
    <nav class="bg-white/95 backdrop-blur-md shadow-lg sticky top-0 z-50 border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="index.php" class="flex items-center space-x-2 text-2xl font-bold bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent hover:from-[#FF9D00] hover:to-red-600 transition-all">
                        <i class="fas fa-hamburger text-[#FF9D00]"></i>
                        <span>Mealzy</span>
                    </a>
                    <div class="hidden md:flex space-x-4">
                        <a href="index.php" class="px-3 py-2 rounded hover:bg-[#FFF5E6] text-gray-700 hover:text-[#FF9D00]">Trang chủ</a>
                        <div class="relative group">
                            <a href="#" class="px-3 py-2 rounded hover:bg-[#FFF5E6] text-gray-700 hover:text-[#FF9D00]">
                                Danh mục <i class="fas fa-chevron-down text-xs"></i>
                            </a>
                            <div class="absolute left-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <?php foreach ($categories as $cat): ?>
                                    <a href="index.php?category_id=<?php echo $cat['id']; ?>" 
                                       class="block px-4 py-2 text-sm text-gray-700 hover:bg-[#FFF5E6] hover:text-[#FF9D00]">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <a href="admin/index.php" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">
                                <i class="fas fa-cog"></i> Quản trị
                            </a>
                        <?php endif; ?>
                        <a href="cart.php" class="relative px-4 py-2 text-gray-700 hover:text-[#FF9D00]">
                            <i class="fas fa-shopping-cart text-xl"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="absolute -top-1 -right-1 bg-[#FF9D00] text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                    <?php echo $cartCount; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="orders.php" class="px-4 py-2 text-gray-700 hover:text-[#FF9D00]">
                            <i class="fas fa-receipt"></i> Đơn hàng
                        </a>
                        <div class="relative group">
                            <button class="flex items-center space-x-2 px-4 py-2 text-gray-700 hover:text-[#FF9D00]">
                                <i class="fas fa-user-circle text-xl"></i>
                                <span><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                                <i class="fas fa-chevron-down text-xs"></i>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-[#FFF5E6]">
                                    <i class="fas fa-user mr-2"></i> Thông tin cá nhân
                                </a>
                                <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?logout=1'; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-[#FFF5E6]">
                                    <i class="fas fa-sign-out-alt mr-2"></i> Đăng xuất
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="px-4 py-2 text-gray-700 hover:text-[#FF9D00]">
                            <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập
                        </a>
                        <a href="register.php" class="px-4 py-2 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                            Đăng ký
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

