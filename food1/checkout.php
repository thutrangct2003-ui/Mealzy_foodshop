<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'backup_functions.php';

$pageTitle = 'Thanh toán - Mealzy';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$cart = getCart();
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$user = getCurrentUser();
$total = 0;
foreach ($cart as $item) {
    $total += $item['total_price'];
}

// Xử lý voucher
$voucher = null;
$voucher_id = null;
$discount_amount = 0;
$final_total = $total;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_voucher'])) {
    $voucher_code = strtoupper(trim($_POST['voucher_code'] ?? ''));
    if (!empty($voucher_code)) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM vouchers WHERE code = ? AND is_active = 1");
        $stmt->execute([$voucher_code]);
        $voucher = $stmt->fetch();
        
        if ($voucher) {
            // Kiểm tra hạn sử dụng
            if ($voucher['expiry_date'] && strtotime($voucher['expiry_date']) < time()) {
                $_SESSION['voucher_error'] = 'Voucher đã hết hạn';
                $voucher = null;
            } elseif ($total < $voucher['min_order']) {
                $_SESSION['voucher_error'] = 'Đơn hàng tối thiểu ' . formatPrice($voucher['min_order']) . ' để áp dụng voucher này';
                $voucher = null;
            } else {
                // Tính toán giảm giá
                if ($voucher['discount_type'] === 'percent') {
                    $discount_amount = $total * ($voucher['discount_value'] / 100);
                } else {
                    $discount_amount = min($voucher['discount_value'], $total);
                }
                $final_total = max(0, $total - $discount_amount);
                $voucher_id = $voucher['id'];
                $_SESSION['voucher_success'] = 'Áp dụng voucher thành công!';
            }
        } else {
            $_SESSION['voucher_error'] = 'Mã voucher không hợp lệ hoặc đã bị vô hiệu hóa';
        }
    }
} elseif (isset($_SESSION['applied_voucher'])) {
    // Giữ voucher đã áp dụng
    $voucher_id = $_SESSION['applied_voucher'];
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM vouchers WHERE id = ? AND is_active = 1");
    $stmt->execute([$voucher_id]);
    $voucher = $stmt->fetch();
    if ($voucher && (!$voucher['expiry_date'] || strtotime($voucher['expiry_date']) >= time()) && $total >= $voucher['min_order']) {
        if ($voucher['discount_type'] === 'percent') {
            $discount_amount = $total * ($voucher['discount_value'] / 100);
        } else {
            $discount_amount = min($voucher['discount_value'], $total);
        }
        $final_total = max(0, $total - $discount_amount);
    } else {
        unset($_SESSION['applied_voucher']);
        $voucher = null;
        $voucher_id = null;
    }
}

// Xử lý đặt hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    
    if (empty($delivery_address)) {
        $_SESSION['error'] = 'Vui lòng nhập địa chỉ giao hàng';
    } else {
        $db = getDB();
        
        try {
            $db->beginTransaction();
            
            // Kiểm tra lại sản phẩm còn hàng trước khi đặt hàng
            foreach ($cart as $item) {
                $stmt = $db->prepare("SELECT in_stock FROM products WHERE id = ?");
                $stmt->execute([$item['product_id']]);
                $product = $stmt->fetch();
                
                if (!$product || $product['in_stock'] != 1) {
                    throw new Exception("Sản phẩm " . htmlspecialchars($item['name']) . " không còn hàng");
                }
            }
            
            // Tạo mã đơn hàng
            $order_code = 'ORD' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Xử lý voucher nếu có
            $voucher_id = null;
            if (!empty($_POST['voucher_code'])) {
                $voucher_code = strtoupper(trim($_POST['voucher_code']));
                $stmt = $db->prepare("SELECT * FROM vouchers WHERE code = ? AND is_active = 1");
                $stmt->execute([$voucher_code]);
                $voucher = $stmt->fetch();
                
                if ($voucher && (!$voucher['expiry_date'] || strtotime($voucher['expiry_date']) >= time()) && $total >= $voucher['min_order']) {
                    $voucher_id = $voucher['id'];
                }
            }
            
            // Tính lại total với voucher
            $final_total = $total;
            if ($voucher_id) {
                $stmt = $db->prepare("SELECT * FROM vouchers WHERE id = ?");
                $stmt->execute([$voucher_id]);
                $voucher = $stmt->fetch();
                if ($voucher) {
                    if ($voucher['discount_type'] === 'percent') {
                        $discount_amount = $total * ($voucher['discount_value'] / 100);
                    } else {
                        $discount_amount = min($voucher['discount_value'], $total);
                    }
                    $final_total = max(0, $total - $discount_amount);
                }
            }
            
            // Tạo đơn hàng
            $stmt = $db->prepare("INSERT INTO orders (order_code, user_id, total_amount, voucher_id, payment_method, shipping_address, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $payment_method = $_POST['payment_method'] ?? 'COD';
            $stmt->execute([$order_code, $_SESSION['user_id'], $final_total, $voucher_id, $payment_method, $delivery_address]);
            $order_id = $db->lastInsertId();
            
            // Thêm chi tiết đơn hàng
            $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            
            foreach ($cart as $item) {
                // Thêm chi tiết đơn hàng
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            }
            
            // Xóa giỏ hàng
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Xóa voucher session
            unset($_SESSION['applied_voucher']);
            
            $db->commit();
            
            // Log đơn hàng mới
            logOrder($order_id, [
                'order_code' => $order_code,
                'user_id' => $_SESSION['user_id'],
                'total_amount' => $final_total,
                'payment_method' => $payment_method,
                'status' => 'pending'
            ]);
            
            // Redirect đến trang thành công với order_id
            header('Location: order-success.php?id=' . $order_id);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error'] = 'Có lỗi xảy ra khi đặt hàng: ' . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">
        <i class="fas fa-credit-card mr-2"></i> Thanh toán
    </h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-map-marker-alt mr-2"></i> Địa chỉ giao hàng
                </h2>
                <!-- Áp dụng voucher - Form riêng -->
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-3">
                        <i class="fas fa-ticket-alt mr-2"></i> Mã giảm giá / Voucher
                    </label>
                    <form method="POST" action="" class="flex gap-2 mb-2">
                        <input type="text" name="voucher_code" 
                               value="<?php echo htmlspecialchars($voucher['code'] ?? ''); ?>"
                               placeholder="Nhập mã voucher" 
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                               style="text-transform: uppercase;">
                        <button type="submit" name="apply_voucher" 
                                class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 font-semibold">
                            <i class="fas fa-check mr-2"></i> Áp dụng
                        </button>
                        <?php if ($voucher): ?>
                            <a href="checkout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 font-semibold">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                        <?php if (isset($_SESSION['voucher_success'])): ?>
                            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded text-sm">
                                <i class="fas fa-check-circle mr-2"></i> 
                                <?php echo htmlspecialchars($_SESSION['voucher_success']); 
                                unset($_SESSION['voucher_success']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['voucher_error'])): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded text-sm">
                                <i class="fas fa-exclamation-circle mr-2"></i> 
                                <?php echo htmlspecialchars($_SESSION['voucher_error']); 
                                unset($_SESSION['voucher_error']); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($voucher): ?>
                            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded text-sm mt-2">
                                <div class="flex items-start">
                                    <i class="fas fa-info-circle mr-2 mt-0.5"></i>
                                    <div class="flex-1">
                                        <p class="font-semibold">
                                            <strong>Voucher:</strong> <?php echo htmlspecialchars($voucher['code']); ?> - 
                                            Giảm <?php echo $voucher['discount_type'] === 'percent' ? $voucher['discount_value'] . '%' : formatPrice($voucher['discount_value']); ?>
                                        </p>
                                        <?php if (!empty($voucher['description'])): ?>
                                            <p class="text-xs mt-1 italic">
                                                <?php echo htmlspecialchars($voucher['description']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                </div>
                
                <!-- Form đặt hàng chính -->
                <form method="POST" action="" id="checkoutForm">
                    <input type="hidden" name="action" value="checkout">
                    <?php if ($voucher): ?>
                        <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($voucher['code']); ?>">
                    <?php endif; ?>
                    <div class="mb-4">
                        <label for="delivery_address" class="block text-gray-700 font-semibold mb-2">Địa chỉ giao hàng *</label>
                        <textarea id="delivery_address" name="delivery_address" required rows="3"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]"
                               placeholder="Nhập địa chỉ giao hàng"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 font-semibold mb-2">Thông tin người nhận</label>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p><strong>Tên đăng nhập:</strong> <?php echo htmlspecialchars($user['username'] ?? ''); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email'] ?? 'Chưa cập nhật'); ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-gray-700 font-semibold mb-3">
                            <i class="fas fa-money-bill-wave mr-2"></i> Hình thức thanh toán
                        </label>
                        <div class="bg-[#FFF5E6] border-2 border-[#FF9D00] rounded-lg p-4">
                            <div class="flex items-center">
                                <i class="fas fa-hand-holding-usd text-[#FF9D00] text-2xl mr-3"></i>
                                <div class="flex-1">
                                    <p class="font-semibold text-gray-800 text-lg">Trả trực tiếp khi nhận hàng (COD)</p>
                                    <p class="text-sm text-gray-600 mt-1">Thanh toán bằng tiền mặt khi nhận hàng</p>
                                </div>
                            </div>
                            <input type="hidden" name="payment_method" value="COD">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-[#FF9D00] text-white px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                        <i class="fas fa-check mr-2"></i> Xác nhận đặt hàng
                    </button>
                </form>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-shopping-cart mr-2"></i> Đơn hàng của bạn
                </h2>
                <div class="space-y-4">
                    <?php foreach ($cart as $item): ?>
                        <div class="flex items-center gap-4 pb-4 border-b border-gray-200">
                            <?php if ($item['image']): ?>
                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     class="w-20 h-20 object-cover rounded">
                            <?php else: ?>
                                <div class="w-20 h-20 bg-gray-200 rounded flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1">
                                <h3 class="font-semibold"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="text-gray-600 text-sm">Số lượng: <?php echo $item['quantity']; ?></p>
                                <p class="text-gray-600 text-sm">Giá: <?php echo formatPrice($item['price']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-[#FF9D00]"><?php echo formatPrice($item['total_price']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-20">
                <h2 class="text-xl font-bold mb-4">Tóm tắt đơn hàng</h2>
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tạm tính:</span>
                        <span><?php echo formatPrice($total); ?></span>
                    </div>
                    <?php if ($voucher && $discount_amount > 0): ?>
                        <div class="flex justify-between text-green-600">
                            <span>Giảm giá (<?php echo htmlspecialchars($voucher['code']); ?>):</span>
                            <span>-<?php echo formatPrice($discount_amount); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Phí vận chuyển:</span>
                        <span class="text-green-600">Miễn phí</span>
                    </div>
                    <div class="border-t border-gray-200 pt-2 mt-2">
                        <div class="flex justify-between">
                            <span class="font-semibold">Tổng cộng:</span>
                            <span class="text-2xl font-bold text-[#FF9D00]"><?php echo formatPrice($final_total); ?></span>
                        </div>
                    </div>
                </div>
                <a href="cart.php" class="block w-full bg-gray-500 text-white text-center px-4 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-arrow-left mr-2"></i> Quay lại giỏ hàng
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

