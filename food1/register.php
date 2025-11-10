<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';

$pageTitle = 'Đăng ký - Mealzy';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-md mx-auto bg-white rounded-lg shadow-md p-8">
        <h1 class="text-3xl font-bold text-center mb-8 text-[#FF9D00]">
            <i class="fas fa-user-plus mr-2"></i> Đăng ký
        </h1>
        
        <?php if (isset($register_error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($register_error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="register">
            
            <div class="mb-4">
                <label for="ho_ten" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-user mr-2"></i> Họ và tên
                </label>
                <input type="text" id="ho_ten" name="ho_ten" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                       placeholder="Nhập họ và tên">
            </div>
            
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-envelope mr-2"></i> Email
                </label>
                <input type="email" id="email" name="email" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                       placeholder="Nhập email">
            </div>
            
            <div class="mb-4">
                <label for="so_dien_thoai" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-phone mr-2"></i> Số điện thoại
                </label>
                <input type="tel" id="so_dien_thoai" name="so_dien_thoai" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                       placeholder="Nhập số điện thoại">
            </div>
            
            <div class="mb-4">
                <label for="mat_khau" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-lock mr-2"></i> Mật khẩu
                </label>
                <input type="password" id="mat_khau" name="mat_khau" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                       placeholder="Nhập mật khẩu">
            </div>
            
            <div class="mb-6">
                <label for="dia_chi" class="block text-gray-700 font-semibold mb-2">
                    <i class="fas fa-map-marker-alt mr-2"></i> Địa chỉ
                </label>
                <textarea id="dia_chi" name="dia_chi" required rows="3"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                       placeholder="Nhập địa chỉ"></textarea>
            </div>
            
            <button type="submit" class="w-full bg-[#FF9D00] text-white px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold mb-4">
                <i class="fas fa-user-plus mr-2"></i> Đăng ký
            </button>
        </form>
        
        <div class="text-center">
            <p class="text-gray-600">Đã có tài khoản? 
                <a href="login.php" class="text-[#FF9D00] hover:text-[#FF9D00] font-semibold">Đăng nhập ngay</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

