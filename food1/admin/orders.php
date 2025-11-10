<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$pageTitle = 'Quản lý Đơn hàng - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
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

// Lấy danh sách đơn hàng
$orders = [];
$filter_status = $_GET['status'] ?? '';

if ($action === 'list' || $action === 'view') {
    $sql = "SELECT o.*, u.username, u.email 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE 1=1";
    $params = [];
    
    if ($filter_status && in_array($filter_status, ['pending', 'processing', 'delivered', 'cancelled'])) {
        $sql .= " AND o.status = ?";
        $params[] = $filter_status;
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
}

// Lấy chi tiết đơn hàng
$order = null;
$order_details = [];
if ($action === 'view' && $id) {
    $stmt = $db->prepare("SELECT o.*, u.username, u.email, u.phone 
                         FROM orders o 
                         LEFT JOIN users u ON o.user_id = u.id 
                         WHERE o.id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    
    if ($order) {
        $stmt = $db->prepare("SELECT oi.*, p.name, p.image 
                               FROM order_items oi 
                               LEFT JOIN products p ON oi.product_id = p.id 
                               WHERE oi.order_id = ?");
        $stmt->execute([$id]);
        $order_details = $stmt->fetchAll();
    }
}

include 'includes/header.php';
?>

<?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
        <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if ($action === 'view' && $order): ?>
    <!-- Chi tiết đơn hàng -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Chi tiết Đơn hàng #<?php echo $order['id']; ?></h2>
            <a href="orders.php" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-2"></i> Quay lại
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-2">Thông tin khách hàng</h3>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($order['username'] ?? 'Guest'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email'] ?? 'Chưa cập nhật'); ?></p>
                    <?php if (!empty($order['phone'])): ?>
                    <p><strong>Điện thoại:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['shipping_address'])): ?>
                    <p class="mt-2"><strong>Địa chỉ giao hàng:</strong></p>
                    <p class="text-gray-600 whitespace-pre-wrap"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <h3 class="font-semibold text-gray-700 mb-2">Thông tin đơn hàng</h3>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p><strong>Tổng tiền:</strong> <span class="text-2xl font-bold text-[#FF9D00]"><?php echo formatPrice($order['total_amount']); ?></span></p>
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
                    <p><strong>Phương thức thanh toán:</strong> <?php echo htmlspecialchars($paymentText); ?></p>
                    <?php endif; ?>
                    <p><strong>Ngày đặt:</strong> <?php echo formatDate($order['created_at']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Form cập nhật trạng thái -->
        <form method="POST" action="" class="mb-6">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
            <div class="flex items-center gap-4">
                <label class="font-semibold text-gray-700">Trạng thái:</label>
                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                    <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                    <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                </select>
                <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold">
                    <i class="fas fa-save mr-2"></i> Cập nhật
                </button>
            </div>
        </form>
        
        <!-- Chi tiết sản phẩm -->
        <h3 class="font-semibold text-gray-700 mb-4">Sản phẩm trong đơn hàng</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Hình ảnh</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tên sản phẩm</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Số lượng</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Giá</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($order_details as $detail): ?>
                        <tr>
                            <td class="px-4 py-3">
                                <?php if ($detail['image']): ?>
                                    <img src="<?php echo htmlspecialchars($detail['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($detail['name']); ?>"
                                         class="w-16 h-16 object-cover rounded-lg">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-semibold"><?php echo htmlspecialchars($detail['name']); ?></td>
                            <td class="px-4 py-3"><?php echo $detail['quantity']; ?></td>
                            <td class="px-4 py-3"><?php echo formatPrice($detail['price']); ?></td>
                            <td class="px-4 py-3 font-bold text-[#FF9D00]"><?php echo formatPrice($detail['quantity'] * $detail['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <!-- Danh sách đơn hàng -->
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Danh sách Đơn hàng</h2>
        
        <!-- Bộ lọc -->
        <div class="flex gap-2 mb-4">
            <a href="orders.php" class="px-4 py-2 rounded-lg <?php echo !$filter_status ? 'bg-[#FF9D00] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Tất cả
            </a>
            <a href="orders.php?status=pending" class="px-4 py-2 rounded-lg <?php echo $filter_status === 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Chờ xử lý
            </a>
            <a href="orders.php?status=processing" class="px-4 py-2 rounded-lg <?php echo $filter_status === 'processing' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Đang xử lý
            </a>
            <a href="orders.php?status=delivered" class="px-4 py-2 rounded-lg <?php echo $filter_status === 'delivered' ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Đã giao
            </a>
            <a href="orders.php?status=cancelled" class="px-4 py-2 rounded-lg <?php echo $filter_status === 'cancelled' ? 'bg-red-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Đã hủy
            </a>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Mã đơn</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Khách hàng</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tổng tiền</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Trạng thái</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Ngày đặt</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($orders as $o): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold">#<?php echo $o['id']; ?></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold"><?php echo htmlspecialchars($o['username'] ?? 'Guest'); ?></p>
                                <?php if (!empty($o['email'])): ?>
                                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($o['email']); ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-bold text-[#FF9D00]"><?php echo formatPrice($o['total_amount']); ?></td>
                            <td class="px-4 py-3">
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
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $status_class[$o['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $status_text[$o['status']] ?? $o['status']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($o['created_at']); ?></td>
                            <td class="px-4 py-3">
                                <a href="orders.php?action=view&id=<?php echo $o['id']; ?>" 
                                   class="text-blue-500 hover:text-blue-700" title="Xem chi tiết">
                                    <i class="fas fa-eye mr-2"></i> Xem
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

