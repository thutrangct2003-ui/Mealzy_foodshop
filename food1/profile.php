<?php
require_once 'config.php';
require_once 'functions.php';

$pageTitle = 'Thông tin cá nhân - Mealzy';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=profile.php');
    exit;
}

$db = getDB();
$user = getCurrentUser();

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = $_POST['full_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    // Cập nhật mật khẩu nếu có
    $password = $_POST['password'] ?? '';
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, password = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $hashedPassword, $_SESSION['user_id']]);
    } else {
        $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $_SESSION['user_id']]);
    }
    
    $_SESSION['success'] = 'Cập nhật thông tin thành công';
    header('Location: profile.php');
    exit;
}

// Lấy số đơn hàng của user
$stmt = $db->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$order_count = $stmt->fetch()['total'];

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">
        <i class="fas fa-user-circle mr-2"></i> Thông tin cá nhân
    </h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Form cập nhật -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-bold mb-6">
                    <i class="fas fa-edit mr-2"></i> Cập nhật thông tin
                </h2>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="mb-4">
                        <label for="full_name" class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-user mr-2"></i> Họ và tên *
                        </label>
                        <input type="text" id="full_name" name="full_name" required
                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
                    </div>
                    
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-envelope mr-2"></i> Email
                        </label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                               disabled
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100">
                        <p class="text-sm text-gray-500 mt-1">Email không thể thay đổi</p>
                    </div>
                    
                    <div class="mb-4">
                        <label for="phone" class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-phone mr-2"></i> Số điện thoại
                        </label>
                        <input type="tel" id="phone" name="phone"
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
                    </div>
                    
                    <div class="mb-4">
                        <label for="address" class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-map-marker-alt mr-2"></i> Địa chỉ
                        </label>
                        <textarea id="address" name="address" rows="3"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-6">
                        <label for="password" class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-lock mr-2"></i> Mật khẩu mới (để trống nếu không muốn đổi)
                        </label>
                        <input type="password" id="password" name="password"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                               placeholder="Nhập mật khẩu mới">
                    </div>
                    
                    <button type="submit" class="w-full bg-[#FF9D00] text-white px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                        <i class="fas fa-save mr-2"></i> Cập nhật thông tin
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Thông tin tóm tắt -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-20">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-info-circle mr-2"></i> Thông tin tài khoản
                </h2>
                
                <div class="space-y-4">
                    <div>
                        <p class="text-gray-600 text-sm">Username</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($user['username'] ?? ''); ?></p>
                    </div>
                    
                    <div>
                        <p class="text-gray-600 text-sm">Vai trò</p>
                        <p class="font-semibold">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                                    <i class="fas fa-crown mr-2"></i> Admin
                                </span>
                            <?php else: ?>
                                <span class="bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm">
                                    <i class="fas fa-user mr-2"></i> Khách hàng
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <div>
                        <p class="text-gray-600 text-sm">Tổng đơn hàng</p>
                        <p class="text-2xl font-bold text-[#FF9D00]">
                            <a href="orders.php" class="hover:underline"><?php echo $order_count; ?></a>
                        </p>
                    </div>
                    
                    <div class="border-t border-gray-200 pt-4">
                        <a href="orders.php" class="block w-full bg-[#FF9D00] text-white text-center px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold mb-2">
                            <i class="fas fa-receipt mr-2"></i> Xem đơn hàng
                        </a>
                        <a href="index.php" class="block w-full bg-gray-500 text-white text-center px-4 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                            <i class="fas fa-arrow-left mr-2"></i> Về trang chủ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
