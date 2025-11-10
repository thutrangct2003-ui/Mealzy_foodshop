<?php
require_once 'config.php';
require_once 'functions.php';

$pageTitle = 'Lịch sử đơn hàng - Mealzy';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=orders.php');
    exit;
}

$db = getDB();
$isAdmin = isAdmin();

if ($isAdmin) {
    $stmt = $db->query("SELECT o.*, u.full_name, u.email, u.phone 
                       FROM orders o 
                       LEFT JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC");
} else {
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
}

$orders = $stmt->fetchAll();

// Xử lý cập nhật trạng thái đơn hàng (admin only)
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = $_POST['order_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    if (in_array($status, ['pending', 'processing', 'delivered', 'cancelled'])) {
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
        $_SESSION['success'] = 'Cập nhật trạng thái đơn hàng thành công';
        header('Location: orders.php');
        exit;
    }
}

// Lấy chi tiết đơn hàng
function getOrderDetails($order_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT oi.*, p.name, p.image 
                         FROM order_items oi 
                         LEFT JOIN products p ON oi.product_id = p.id 
                         WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">
        <i class="fas fa-receipt mr-2"></i> <?php echo $isAdmin ? 'Quản lý đơn hàng' : 'Lịch sử đơn hàng'; ?>
    </h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-lg shadow-md p-8 text-center">
            <i class="fas fa-receipt text-6xl text-gray-300 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-600 mb-4">Chưa có đơn hàng nào</h2>
            <a href="index.php" class="inline-block bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                <i class="fas fa-shopping-bag mr-2"></i> Bắt đầu mua sắm
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($orders as $order): ?>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4">
                        <div>
                            <h3 class="text-xl font-bold mb-2">
                                Đơn hàng #<?php echo $order['id']; ?>
                                <?php if (!empty($order['order_code'])): ?>
                                    <span class="text-sm font-normal text-gray-500">(<?php echo htmlspecialchars($order['order_code']); ?>)</span>
                                <?php endif; ?>
                            </h3>
                            <p class="text-gray-600 text-sm">
                                <i class="fas fa-calendar mr-2"></i>
                                <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                            </p>
                            <?php if ($isAdmin): ?>
                                <p class="text-gray-600 text-sm mt-1">
                                    <i class="fas fa-user mr-2"></i>
                                    <?php echo htmlspecialchars($order['full_name'] ?? 'Guest'); ?> 
                                    (<?php echo htmlspecialchars($order['email'] ?? ''); ?>)
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <?php
                            $statusClass = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'processing' => 'bg-blue-100 text-blue-800',
                                'delivered' => 'bg-green-100 text-green-800',
                                'cancelled' => 'bg-red-100 text-red-800'
                            ];
                            $statusText = [
                                'pending' => 'Chờ xử lý',
                                'processing' => 'Đang xử lý',
                                'delivered' => 'Đã giao',
                                'cancelled' => 'Đã hủy'
                            ];
                            ?>
                            <span class="inline-block px-4 py-2 rounded-full font-semibold <?php echo $statusClass[$order['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                <?php echo $statusText[$order['status']] ?? $order['status']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-gray-600 mb-2">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <strong>Địa chỉ giao hàng:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?>
                        </p>
                        <?php if (!empty($order['payment_method'])): ?>
                        <?php
                        $paymentMethods = [
                            'COD' => 'Trả trực tiếp khi nhận hàng',
                            'BankTransfer' => 'Chuyển khoản ngân hàng',
                            'Momo' => 'Ví MoMo',
                            'VNPay' => 'VNPay'
                        ];
                        $paymentText = $paymentMethods[$order['payment_method']] ?? $order['payment_method'];
                        ?>
                        <p class="text-gray-600 mb-2">
                            <i class="fas fa-credit-card mr-2"></i>
                            <strong>Phương thức thanh toán:</strong> <?php echo htmlspecialchars($paymentText); ?>
                        </p>
                        <?php endif; ?>
                        <p class="text-xl font-bold text-[#FF9D00]">
                            Tổng tiền: <?php echo formatPrice($order['total_amount']); ?>
                        </p>
                    </div>
                    
                    <?php if ($isAdmin): ?>
                        <form method="POST" action="" class="mb-4">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <div class="flex items-center gap-2">
                                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                                    <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                                    <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                </select>
                                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">
                                    <i class="fas fa-save mr-2"></i> Cập nhật
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                    
                    <div class="border-t border-gray-200 pt-4">
                        <h4 class="font-semibold mb-3">Chi tiết đơn hàng:</h4>
                        <div class="space-y-2">
                            <?php 
                            $details = getOrderDetails($order['id']);
                            foreach ($details as $detail): 
                            ?>
                                <div class="flex items-center justify-between bg-gray-50 p-3 rounded">
                                    <div class="flex items-center gap-3">
                                        <?php if ($detail['image']): ?>
                                            <img src="<?php echo htmlspecialchars($detail['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($detail['name'] ?? 'Sản phẩm đã xóa'); ?>"
                                                 class="w-12 h-12 object-cover rounded">
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-semibold"><?php echo htmlspecialchars($detail['name'] ?? 'Sản phẩm đã xóa'); ?></p>
                                            <p class="text-sm text-gray-600">Số lượng: <?php echo $detail['quantity']; ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold"><?php echo formatPrice($detail['price']); ?></p>
                                        <p class="text-sm text-gray-600">Tổng: <?php echo formatPrice($detail['price'] * $detail['quantity']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
