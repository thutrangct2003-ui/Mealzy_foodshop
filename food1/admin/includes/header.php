<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../db.php';

// Xử lý logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

requireAdmin(); // Yêu cầu đăng nhập và là Admin

$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Admin Panel - Mealzy'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-item:hover {
            background: linear-gradient(to right, #f97316, #ef4444);
            color: white;
        }
        .sidebar-item.active {
            background: linear-gradient(to right, #f97316, #ef4444);
            color: white;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <div class="fixed inset-y-0 left-0 w-64 bg-gray-900 text-white transform transition-transform duration-300 ease-in-out z-50">
        <div class="flex flex-col h-full">
            <!-- Logo -->
            <div class="flex items-center justify-center h-16 bg-gradient-to-r from-[#FF9D00] to-red-500">
                <i class="fas fa-hamburger text-2xl mr-2"></i>
                <span class="text-xl font-bold">Admin Panel</span>
            </div>
            
            <!-- Navigation -->
            <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                <a href="index.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-dashboard w-5 mr-3"></i>
                    <span>Dashboard</span>
                </a>
                
                <a href="products.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'products.php' ? 'active' : ''; ?>">
                    <i class="fas fa-box w-5 mr-3"></i>
                    <span>Sản phẩm</span>
                </a>
                
                <a href="categories.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : ''; ?>">
                    <i class="fas fa-folder w-5 mr-3"></i>
                    <span>Danh mục</span>
                </a>
                
                <a href="orders.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart w-5 mr-3"></i>
                    <span>Đơn hàng</span>
                </a>
                
                <a href="vouchers.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'vouchers.php' ? 'active' : ''; ?>">
                    <i class="fas fa-ticket-alt w-5 mr-3"></i>
                    <span>Voucher</span>
                </a>
                
                <a href="statistics.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'statistics.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar w-5 mr-3"></i>
                    <span>Thống kê</span>
                </a>
                
                <a href="users.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users w-5 mr-3"></i>
                    <span>Người dùng</span>
                </a>
                
                <a href="images.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'images.php' ? 'active' : ''; ?>">
                    <i class="fas fa-images w-5 mr-3"></i>
                    <span>Hình ảnh</span>
                </a>
                
                <a href="backup.php" 
                   class="sidebar-item flex items-center px-4 py-3 rounded-lg transition-colors <?php echo basename($_SERVER['PHP_SELF']) === 'backup.php' ? 'active' : ''; ?>">
                    <i class="fas fa-database w-5 mr-3"></i>
                    <span>Backup Database</span>
                </a>
            </nav>
            
            <!-- User Info -->
            <div class="p-4 border-t border-gray-700">
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-[#FF9D00] to-red-500 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-user text-white"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold"><?php echo htmlspecialchars($current_user['username'] ?? $_SESSION['username'] ?? 'Admin'); ?></p>
                        <p class="text-xs text-gray-400"><?php echo htmlspecialchars($current_user['email'] ?? $_SESSION['email'] ?? ''); ?></p>
                    </div>
                </div>
                <a href="../index.php" class="block text-center text-sm text-gray-400 hover:text-white mb-2">
                    <i class="fas fa-home mr-2"></i> Về trang chủ
                </a>
                <a href="?logout=1" class="block text-center text-sm text-red-400 hover:text-red-300">
                    <i class="fas fa-sign-out-alt mr-2"></i> Đăng xuất
                </a>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="ml-64">
        <!-- Top Bar -->
        <header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-40">
            <div class="flex items-center justify-between px-6 py-4">
                <h1 class="text-2xl font-bold text-gray-800">
                    <?php echo $pageTitle ?? 'Dashboard'; ?>
                </h1>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600">
                        <i class="far fa-clock mr-2"></i>
                        <?php echo date('d/m/Y H:i'); ?>
                    </span>
                </div>
            </div>
        </header>
        
        <!-- Content Area -->
        <main class="p-6">

