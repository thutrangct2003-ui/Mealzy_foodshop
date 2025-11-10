<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$pageTitle = 'Dashboard - Admin Panel';

// Kiểm tra đăng nhập và quyền admin - nếu chưa login thì redirect về login
// Nếu đã login nhưng không phải admin thì về trang chủ
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();

// Thống kê tổng quan
$stats = [];

// Tổng số sản phẩm
$stmt = $db->query("SELECT COUNT(*) as total FROM products");
$stats['products'] = $stmt->fetch()['total'];

// Tổng số đơn hàng
$stmt = $db->query("SELECT COUNT(*) as total FROM orders");
$stats['orders'] = $stmt->fetch()['total'];

// Tổng số người dùng
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$stats['users'] = $stmt->fetch()['total'];

// Tổng doanh thu (đơn hàng đã giao)
$stmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'delivered'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

// Đơn hàng theo trạng thái
$stmt = $db->query("SELECT 
                    status, 
                    COUNT(*) as count 
                    FROM orders 
                    GROUP BY status");
$order_stats = $stmt->fetchAll();

// Đơn hàng gần đây
$stmt = $db->query("SELECT o.*, u.username, u.email 
                   FROM orders o 
                   LEFT JOIN users u ON o.user_id = u.id 
                   ORDER BY o.created_at DESC 
                   LIMIT 5");
$recent_orders = $stmt->fetchAll();

// Sản phẩm bán chạy
$stmt = $db->query("SELECT 
                    p.id, p.name, p.price,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.quantity * oi.price) as revenue
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.id
                    JOIN orders o ON oi.order_id = o.id
                    WHERE o.status = 'delivered'
                    GROUP BY p.id
                    ORDER BY total_sold DESC
                    LIMIT 5");
$top_products = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Thống kê tổng quan -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-blue-100 text-sm mb-1">Tổng sản phẩm</p>
                <p class="text-4xl font-bold"><?php echo $stats['products']; ?></p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-box text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-green-100 text-sm mb-1">Tổng đơn hàng</p>
                <p class="text-4xl font-bold"><?php echo $stats['orders']; ?></p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-shopping-cart text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-purple-100 text-sm mb-1">Tổng người dùng</p>
                <p class="text-4xl font-bold"><?php echo $stats['users']; ?></p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-users text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-[#FF9D00] to-red-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[#FFEACC] text-sm mb-1">Tổng doanh thu</p>
                <p class="text-3xl font-bold"><?php echo formatPrice($stats['revenue']); ?></p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-dollar-sign text-3xl"></i>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Đơn hàng theo trạng thái -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-pie mr-2 text-[#FF9D00]"></i> Đơn hàng theo trạng thái
        </h2>
        <div class="space-y-3">
            <?php 
            $status_labels = [
                'pending' => ['Chờ xử lý', 'bg-yellow-100 text-yellow-800'],
                'processing' => ['Đang xử lý', 'bg-blue-100 text-blue-800'],
                'delivered' => ['Đã giao', 'bg-green-100 text-green-800'],
                'cancelled' => ['Đã hủy', 'bg-red-100 text-red-800']
            ];
            foreach ($order_stats as $stat): 
            ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="font-semibold"><?php echo $status_labels[$stat['status']][0] ?? $stat['status']; ?></span>
                    <span class="px-3 py-1 rounded-full text-sm font-bold <?php echo $status_labels[$stat['status']][1] ?? 'bg-gray-100 text-gray-800'; ?>">
                        <?php echo $stat['count']; ?> đơn
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Sản phẩm bán chạy -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-star mr-2 text-[#FF9D00]"></i> Top 5 sản phẩm bán chạy
        </h2>
        <?php if (empty($top_products)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($top_products as $index => $product): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-full flex items-center justify-center font-bold mr-3">
                                <?php echo $index + 1; ?>
                            </span>
                            <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></span>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600"><?php echo $product['total_sold']; ?> sản phẩm</p>
                            <p class="text-sm font-bold text-[#FF9D00]"><?php echo formatPrice($product['revenue']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Đơn hàng gần đây -->
<div class="bg-white rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold text-gray-800">
            <i class="fas fa-receipt mr-2 text-[#FF9D00]"></i> Đơn hàng gần đây
        </h2>
        <a href="orders.php" class="text-[#FF9D00] hover:text-[#FF9D00] font-semibold">
            Xem tất cả <i class="fas fa-arrow-right ml-1"></i>
        </a>
    </div>
    
    <?php if (empty($recent_orders)): ?>
        <p class="text-gray-500 text-center py-8">Chưa có đơn hàng nào</p>
    <?php else: ?>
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
                    <?php foreach ($recent_orders as $order): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold">#<?php echo $order['id']; ?></td>
                            <td class="px-4 py-3">
                                <p class="font-semibold"><?php echo htmlspecialchars($order['username'] ?? 'Guest'); ?></p>
                                <?php if (!empty($order['email'])): ?>
                                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($order['email']); ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-bold text-[#FF9D00]"><?php echo formatPrice($order['total_amount']); ?></td>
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
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $status_class[$order['status']] ?? 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $status_text[$order['status']] ?? $order['status']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($order['created_at']); ?></td>
                            <td class="px-4 py-3">
                                <a href="orders.php?action=view&id=<?php echo $order['id']; ?>" 
                                   class="text-blue-500 hover:text-blue-700">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

