<?php
require_once 'config.php';
require_once 'functions.php';

$pageTitle = 'Đặt hàng thành công - Mealzy';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['id'] ?? 0;

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

$db = getDB();

// Lấy thông tin đơn hàng
$stmt = $db->prepare("SELECT o.*, u.username, u.email, u.phone, u.full_name, 
                     v.code as voucher_code, v.discount_type, v.discount_value
                     FROM orders o 
                     LEFT JOIN users u ON o.user_id = u.id 
                     LEFT JOIN vouchers v ON o.voucher_id = v.id
                     WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Lấy chi tiết đơn hàng
$stmt = $db->prepare("SELECT oi.*, p.name, p.image 
                     FROM order_items oi 
                     LEFT JOIN products p ON oi.product_id = p.id 
                     WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Tính tổng tiền trước giảm giá (nếu có voucher)
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$discount_amount = 0;
if ($order['voucher_code']) {
    if ($order['discount_type'] === 'percent') {
        $discount_amount = $subtotal * ($order['discount_value'] / 100);
    } else {
        $discount_amount = min($order['discount_value'], $subtotal);
    }
}

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Success Header -->
    <div class="text-center mb-8">
        <div class="inline-block bg-green-100 rounded-full p-4 mb-4">
            <i class="fas fa-check-circle text-6xl text-green-500"></i>
        </div>
        <h1 class="text-4xl font-bold text-gray-800 mb-2">Đặt hàng thành công!</h1>
        <p class="text-gray-600 text-lg">Cảm ơn bạn đã đặt hàng tại Mealzy</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Thông tin đơn hàng -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Thông tin đơn hàng chính -->
            <div class="bg-white rounded-xl shadow-lg p-6 border-2 border-green-500">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <i class="fas fa-receipt mr-2 text-[#FF9D00]"></i> Thông tin đơn hàng
                    </h2>
                    <div class="text-right">
                        <p class="text-sm text-gray-600">Mã đơn hàng</p>
                        <p class="text-xl font-bold text-[#FF9D00]">#<?php echo $order['id']; ?></p>
                        <?php if (!empty($order['order_code'])): ?>
                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($order['order_code']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-start">
                        <i class="fas fa-calendar-alt text-[#FF9D00] mr-3 mt-1"></i>
                        <div>
                            <p class="text-sm text-gray-600">Ngày đặt hàng</p>
                            <p class="font-semibold"><?php echo formatDate($order['created_at']); ?></p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <i class="fas fa-map-marker-alt text-[#FF9D00] mr-3 mt-1"></i>
                        <div class="flex-1">
                            <p class="text-sm text-gray-600">Địa chỉ giao hàng</p>
                            <p class="font-semibold"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <i class="fas fa-money-bill-wave text-[#FF9D00] mr-3 mt-1"></i>
                        <div>
                            <p class="text-sm text-gray-600">Phương thức thanh toán</p>
                            <p class="font-semibold">
                                <?php 
                                $payment_methods = [
                                    'COD' => 'Thanh toán khi nhận hàng (COD)',
                                    'BankTransfer' => 'Chuyển khoản ngân hàng',
                                    'Momo' => 'Ví Momo',
                                    'VNPay' => 'VNPay'
                                ];
                                echo $payment_methods[$order['payment_method']] ?? $order['payment_method'];
                                ?>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-[#FF9D00] mr-3 mt-1"></i>
                        <div>
                            <p class="text-sm text-gray-600">Trạng thái đơn hàng</p>
                            <?php
                            $status_class = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'processing' => 'bg-blue-100 text-blue-800',
                                'delivered' => 'bg-green-100 text-green-800',
                                'cancelled' => 'bg-red-100 text-red-800'
                            ];
                            $status_text = [
                                'pending' => 'Chờ xử lý',
                                'processing' => 'Đang xử lý',
                                'delivered' => 'Đã giao',
                                'cancelled' => 'Đã hủy'
                            ];
                            ?>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?php echo $status_class[$order['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                <?php echo $status_text[$order['status']] ?? $order['status']; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chi tiết sản phẩm -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-xl font-bold mb-4 text-gray-800">
                    <i class="fas fa-shopping-bag mr-2 text-[#FF9D00]"></i> Chi tiết đơn hàng
                </h3>
                <div class="space-y-4">
                    <?php foreach ($order_items as $item): ?>
                        <div class="flex items-center gap-4 p-4 bg-gray-50 rounded-lg">
                            <?php if ($item['image']): ?>
                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name'] ?? 'Sản phẩm đã xóa'); ?>"
                                     class="w-20 h-20 object-cover rounded-lg">
                            <?php else: ?>
                                <div class="w-20 h-20 bg-gray-200 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400 text-2xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['name'] ?? 'Sản phẩm đã xóa'); ?></h4>
                                <p class="text-sm text-gray-600">Số lượng: <?php echo $item['quantity']; ?></p>
                                <p class="text-sm text-gray-600">Đơn giá: <?php echo formatPrice($item['price']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-[#FF9D00] text-lg">
                                    <?php echo formatPrice($item['price'] * $item['quantity']); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Tóm tắt đơn hàng -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-lg p-6 sticky top-20">
                <h3 class="text-xl font-bold mb-4 text-gray-800">Tóm tắt đơn hàng</h3>
                <div class="space-y-3 mb-4">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tạm tính:</span>
                        <span class="font-semibold"><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    <?php if ($order['voucher_code'] && $discount_amount > 0): ?>
                        <div class="flex justify-between text-green-600">
                            <span>Giảm giá (<?php echo htmlspecialchars($order['voucher_code']); ?>):</span>
                            <span class="font-semibold">-<?php echo formatPrice($discount_amount); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Phí vận chuyển:</span>
                        <span class="text-green-600 font-semibold">Miễn phí</span>
                    </div>
                    <div class="border-t border-gray-200 pt-3 mt-3">
                        <div class="flex justify-between">
                            <span class="font-bold text-lg">Tổng cộng:</span>
                            <span class="text-2xl font-bold text-[#FF9D00]"><?php echo formatPrice($order['total_amount']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 mt-6">
                    <a href="orders.php" class="block w-full bg-[#FF9D00] text-white text-center px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                        <i class="fas fa-receipt mr-2"></i> Xem tất cả đơn hàng
                    </a>
                    <a href="index.php" class="block w-full bg-gray-500 text-white text-center px-4 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                        <i class="fas fa-home mr-2"></i> Tiếp tục mua sắm
                    </a>
                </div>

                <!-- Thông tin hỗ trợ -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <h4 class="font-semibold text-blue-800 mb-2">
                        <i class="fas fa-headset mr-2"></i> Cần hỗ trợ?
                    </h4>
                    <p class="text-sm text-blue-700 mb-2">
                        Nếu có thắc mắc về đơn hàng, vui lòng liên hệ:
                    </p>
                    <p class="text-sm text-blue-600">
                        <i class="fas fa-phone mr-2"></i> 0123 456 789
                    </p>
                    <p class="text-sm text-blue-600">
                        <i class="fas fa-envelope mr-2"></i> support@mealzy.com
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

