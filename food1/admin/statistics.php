<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$pageTitle = 'Thống kê - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();

// Lấy tham số filter
$filter = $_GET['filter'] ?? 'month'; // today, week, month, year, custom
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Tính toán phạm vi thời gian
switch ($filter) {
    case 'today':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'week':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
        break;
    case 'month':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
        break;
    case 'year':
        $start_date = date('Y-m-d', strtotime('-365 days'));
        $end_date = date('Y-m-d');
        break;
}

// ========== THỐNG KÊ KHÁCH HÀNG ==========
// Tổng số khách hàng
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$total_customers = $stmt->fetch()['total'] ?? 0;

// Khách hàng mới trong kỳ
$stmt = $db->prepare("SELECT COUNT(*) as total FROM users 
                      WHERE role = 'customer' 
                      AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$new_customers = $stmt->fetch()['total'] ?? 0;

// Khách hàng đăng ký theo ngày (cho biểu đồ)
$stmt = $db->prepare("SELECT DATE(created_at) as date, COUNT(*) as count 
                      FROM users 
                      WHERE role = 'customer' 
                      AND DATE(created_at) BETWEEN ? AND ?
                      GROUP BY DATE(created_at)
                      ORDER BY date ASC");
$stmt->execute([$start_date, $end_date]);
$customer_registrations = $stmt->fetchAll() ?: [];

// Top khách hàng mua nhiều nhất
$stmt = $db->prepare("SELECT u.id, u.username, u.email, 
                      COUNT(o.id) as total_orders,
                      COALESCE(SUM(o.total_amount), 0) as total_spent
                      FROM users u
                      LEFT JOIN orders o ON u.id = o.user_id
                      WHERE u.role = 'customer'
                      GROUP BY u.id
                      ORDER BY total_spent DESC
                      LIMIT 10");
$stmt->execute();
$top_customers = $stmt->fetchAll() ?: [];

// ========== THỐNG KÊ SẢN PHẨM ==========
// Tổng số sản phẩm
$stmt = $db->query("SELECT COUNT(*) as total FROM products");
$total_products = $stmt->fetch()['total'] ?? 0;

// Sản phẩm đã bán trong kỳ
$stmt = $db->prepare("SELECT 
                      COUNT(DISTINCT oi.product_id) as unique_products,
                      COALESCE(SUM(oi.quantity), 0) as total_sold,
                      COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
                      FROM order_items oi
                      JOIN orders o ON oi.order_id = o.id
                      WHERE o.status = 'delivered'
                      AND DATE(o.created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$products_sold = $stmt->fetch() ?: ['unique_products' => 0, 'total_sold' => 0, 'revenue' => 0];

// Top sản phẩm bán chạy trong kỳ
$stmt = $db->prepare("SELECT 
                      p.id, p.name, p.price,
                      COALESCE(SUM(oi.quantity), 0) as total_sold,
                      COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
                      FROM order_items oi
                      JOIN products p ON oi.product_id = p.id
                      JOIN orders o ON oi.order_id = o.id
                      WHERE o.status = 'delivered'
                      AND DATE(o.created_at) BETWEEN ? AND ?
                      GROUP BY p.id
                      ORDER BY total_sold DESC
                      LIMIT 10");
$stmt->execute([$start_date, $end_date]);
$top_products = $stmt->fetchAll() ?: [];

// Sản phẩm bán theo ngày (cho biểu đồ)
$stmt = $db->prepare("SELECT DATE(o.created_at) as date, 
                      COALESCE(SUM(oi.quantity), 0) as quantity,
                      COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
                      FROM order_items oi
                      JOIN orders o ON oi.order_id = o.id
                      WHERE o.status = 'delivered'
                      AND DATE(o.created_at) BETWEEN ? AND ?
                      GROUP BY DATE(o.created_at)
                      ORDER BY date ASC");
$stmt->execute([$start_date, $end_date]);
$product_sales_daily = $stmt->fetchAll() ?: [];

// ========== THỐNG KÊ HÓA ĐƠN ==========
// Tổng số hóa đơn
$stmt = $db->query("SELECT COUNT(*) as total FROM orders");
$total_orders = $stmt->fetch()['total'] ?? 0;

// Hóa đơn trong kỳ
$stmt = $db->prepare("SELECT 
                      COUNT(*) as total_orders,
                      COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders,
                      COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
                      COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_orders,
                      COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
                      COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount END), 0) as revenue,
                      COALESCE(AVG(CASE WHEN status = 'delivered' THEN total_amount END), 0) as avg_order_value
                      FROM orders
                      WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$order_stats = $stmt->fetch() ?: [
    'total_orders' => 0,
    'delivered_orders' => 0,
    'pending_orders' => 0,
    'processing_orders' => 0,
    'cancelled_orders' => 0,
    'revenue' => 0,
    'avg_order_value' => 0
];

// Hóa đơn theo ngày (cho biểu đồ)
$stmt = $db->prepare("SELECT 
                      DATE(created_at) as date,
                      COUNT(*) as count,
                      COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount END), 0) as revenue
                      FROM orders
                      WHERE DATE(created_at) BETWEEN ? AND ?
                      GROUP BY DATE(created_at)
                      ORDER BY date ASC");
$stmt->execute([$start_date, $end_date]);
$orders_daily = $stmt->fetchAll() ?: [];

// Hóa đơn theo trạng thái
$stmt = $db->prepare("SELECT status, COUNT(*) as count
                      FROM orders
                      WHERE DATE(created_at) BETWEEN ? AND ?
                      GROUP BY status");
$stmt->execute([$start_date, $end_date]);
$orders_by_status_raw = $stmt->fetchAll() ?: [];

// Xử lý dữ liệu trạng thái cho biểu đồ
$status_labels_map = [
    'pending' => 'Chờ xử lý',
    'processing' => 'Đang xử lý',
    'delivered' => 'Đã giao',
    'cancelled' => 'Đã hủy'
];
$orders_by_status = array_map(function($item) use ($status_labels_map) {
    return [
        'status' => $item['status'],
        'label' => $status_labels_map[$item['status']] ?? $item['status'],
        'count' => (int)$item['count']
    ];
}, $orders_by_status_raw);

// Tổng doanh thu tất cả thời gian
$stmt = $db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'delivered'");
$total_revenue = $stmt->fetch()['total'] ?? 0;

// Doanh thu trong kỳ
$revenue_period = $order_stats['revenue'] ?? 0;

// ========== THỐNG KÊ DANH MỤC ==========
// Tổng số danh mục
$stmt = $db->query("SELECT COUNT(*) as total FROM categories");
$total_categories = $stmt->fetch()['total'] ?? 0;

// Thống kê sản phẩm theo danh mục
$stmt = $db->query("SELECT c.id, c.name, 
                    COUNT(DISTINCT p.id) as product_count,
                    COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN oi.quantity * oi.price END), 0) as revenue
                    FROM categories c
                    LEFT JOIN products p ON c.id = p.category_id
                    LEFT JOIN order_items oi ON p.id = oi.product_id
                    LEFT JOIN orders o ON oi.order_id = o.id
                    GROUP BY c.id
                    ORDER BY product_count DESC");
$categories_stats = $stmt->fetchAll() ?: [];

// ========== THỐNG KÊ VOUCHER ==========
// Tổng số voucher
$stmt = $db->query("SELECT COUNT(*) as total FROM vouchers");
$total_vouchers = $stmt->fetch()['total'] ?? 0;

// Voucher đã sử dụng
$stmt = $db->query("SELECT COUNT(DISTINCT voucher_id) as used FROM orders WHERE voucher_id IS NOT NULL");
$vouchers_used = $stmt->fetch()['used'] ?? 0;

// Voucher đang hoạt động
$stmt = $db->query("SELECT COUNT(*) as active FROM vouchers WHERE is_active = 1");
$vouchers_active = $stmt->fetch()['active'] ?? 0;

// Top voucher được sử dụng nhiều nhất
$stmt = $db->query("SELECT v.code, v.discount_type, v.discount_value,
                    COUNT(o.id) as usage_count,
                    COALESCE(SUM(o.total_amount), 0) as total_revenue
                    FROM vouchers v
                    LEFT JOIN orders o ON v.id = o.voucher_id
                    GROUP BY v.id
                    ORDER BY usage_count DESC
                    LIMIT 5");
$top_vouchers = $stmt->fetchAll() ?: [];

// ========== THỐNG KÊ GIỎ HÀNG ==========
// Tổng số sản phẩm trong giỏ hàng
$stmt = $db->query("SELECT COUNT(*) as total_items, COALESCE(SUM(quantity), 0) as total_quantity FROM cart");
$cart_stats = $stmt->fetch() ?: ['total_items' => 0, 'total_quantity' => 0];

// Số khách hàng có giỏ hàng
$stmt = $db->query("SELECT COUNT(DISTINCT user_id) as customers_with_cart FROM cart");
$customers_with_cart = $stmt->fetch()['customers_with_cart'] ?? 0;

// ========== THỐNG KÊ HÌNH ẢNH ==========
// Tổng số hình ảnh
$stmt = $db->query("SELECT COUNT(*) as total FROM images");
$total_images = $stmt->fetch()['total'] ?? 0;

// ========== THỐNG KÊ PHƯƠNG THỨC THANH TOÁN ==========
$stmt = $db->prepare("SELECT payment_method, COUNT(*) as count,
                      COALESCE(SUM(total_amount), 0) as total_revenue
                      FROM orders
                      WHERE DATE(created_at) BETWEEN ? AND ?
                      GROUP BY payment_method");
$stmt->execute([$start_date, $end_date]);
$payment_methods_stats = $stmt->fetchAll() ?: [];

// ========== THỐNG KÊ DOANH THU THEO DANH MỤC ==========
$stmt = $db->prepare("SELECT c.name as category_name,
                      COUNT(DISTINCT oi.product_id) as product_count,
                      COALESCE(SUM(oi.quantity), 0) as total_sold,
                      COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
                      FROM order_items oi
                      JOIN products p ON oi.product_id = p.id
                      JOIN categories c ON p.category_id = c.id
                      JOIN orders o ON oi.order_id = o.id
                      WHERE o.status = 'delivered'
                      AND DATE(o.created_at) BETWEEN ? AND ?
                      GROUP BY c.id
                      ORDER BY revenue DESC");
$stmt->execute([$start_date, $end_date]);
$category_revenue = $stmt->fetchAll() ?: [];

include 'includes/header.php';
?>

<!-- Bộ lọc thời gian -->
<div class="bg-white rounded-xl shadow-lg p-6 mb-6">
    <h2 class="text-xl font-bold mb-4 text-gray-800">
        <i class="fas fa-filter mr-2 text-[#FF9D00]"></i> Bộ lọc thời gian
    </h2>
    <form method="GET" action="" class="flex flex-wrap gap-4 items-end">
        <div class="flex gap-2">
            <a href="?filter=today" class="px-4 py-2 rounded-lg <?php echo $filter === 'today' ? 'bg-[#FF9D00] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Hôm nay
            </a>
            <a href="?filter=week" class="px-4 py-2 rounded-lg <?php echo $filter === 'week' ? 'bg-[#FF9D00] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Tuần này
            </a>
            <a href="?filter=month" class="px-4 py-2 rounded-lg <?php echo $filter === 'month' ? 'bg-[#FF9D00] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Tháng này
            </a>
            <a href="?filter=year" class="px-4 py-2 rounded-lg <?php echo $filter === 'year' ? 'bg-[#FF9D00] text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Năm nay
            </a>
        </div>
        <div class="flex gap-2 items-center">
            <label class="text-sm font-medium text-gray-700">Từ:</label>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" 
                   class="px-3 py-2 border border-gray-300 rounded-lg">
            <label class="text-sm font-medium text-gray-700">Đến:</label>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" 
                   class="px-3 py-2 border border-gray-300 rounded-lg">
            <input type="hidden" name="filter" value="custom">
            <button type="submit" class="bg-[#FF9D00] text-white px-6 py-2 rounded-lg hover:bg-[#FF9D00] font-semibold">
                <i class="fas fa-search mr-2"></i> Tùy chọn
            </button>
        </div>
    </form>
</div>

<!-- Thống kê tổng quan -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-blue-100 text-sm mb-1">Tổng khách hàng</p>
                <p class="text-4xl font-bold"><?php echo number_format($total_customers); ?></p>
                <p class="text-blue-200 text-xs mt-2">+<?php echo $new_customers; ?> trong kỳ</p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-users text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-green-100 text-sm mb-1">Tổng sản phẩm</p>
                <p class="text-4xl font-bold"><?php echo number_format($total_products); ?></p>
                <p class="text-green-200 text-xs mt-2"><?php echo number_format($products_sold['total_sold'] ?? 0); ?> đã bán</p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-box text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-purple-100 text-sm mb-1">Tổng hóa đơn</p>
                <p class="text-4xl font-bold"><?php echo number_format($total_orders); ?></p>
                <p class="text-purple-200 text-xs mt-2"><?php echo number_format($order_stats['total_orders'] ?? 0); ?> trong kỳ</p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-receipt text-3xl"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-gradient-to-r from-[#FF9D00] to-red-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[#FFEACC] text-sm mb-1">Tổng doanh thu</p>
                <p class="text-2xl font-bold"><?php echo formatPrice($total_revenue); ?></p>
                <p class="text-[#FFD699] text-xs mt-2"><?php echo formatPrice($revenue_period); ?> trong kỳ</p>
            </div>
            <div class="bg-white/20 p-4 rounded-full">
                <i class="fas fa-dollar-sign text-3xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Thống kê bổ sung -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-indigo-500">
        <p class="text-sm text-gray-600 mb-1">Danh mục</p>
        <p class="text-2xl font-bold text-indigo-700"><?php echo $total_categories; ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-pink-500">
        <p class="text-sm text-gray-600 mb-1">Voucher</p>
        <p class="text-2xl font-bold text-pink-700"><?php echo $total_vouchers; ?></p>
        <p class="text-xs text-gray-500"><?php echo $vouchers_active; ?> đang hoạt động</p>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-teal-500">
        <p class="text-sm text-gray-600 mb-1">Giỏ hàng</p>
        <p class="text-2xl font-bold text-teal-700"><?php echo number_format($cart_stats['total_quantity'] ?? 0); ?></p>
        <p class="text-xs text-gray-500"><?php echo $customers_with_cart; ?> khách hàng</p>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-yellow-500">
        <p class="text-sm text-gray-600 mb-1">Hình ảnh</p>
        <p class="text-2xl font-bold text-yellow-700"><?php echo $total_images; ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-cyan-500">
        <p class="text-sm text-gray-600 mb-1">Voucher đã dùng</p>
        <p class="text-2xl font-bold text-cyan-700"><?php echo $vouchers_used; ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Biểu đồ khách hàng đăng ký -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-line mr-2 text-[#FF9D00]"></i> Khách hàng đăng ký theo ngày
        </h2>
        <div style="height: 250px;">
            <canvas id="customerChart"></canvas>
        </div>
    </div>
    
    <!-- Biểu đồ hóa đơn -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-bar mr-2 text-[#FF9D00]"></i> Hóa đơn và doanh thu theo ngày
        </h2>
        <div style="height: 250px;">
            <canvas id="orderChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Biểu đồ sản phẩm bán -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-area mr-2 text-[#FF9D00]"></i> Sản phẩm bán theo ngày
        </h2>
        <div style="height: 250px;">
            <canvas id="productChart"></canvas>
        </div>
    </div>
    
    <!-- Hóa đơn theo trạng thái -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-pie mr-2 text-[#FF9D00]"></i> Hóa đơn theo trạng thái
        </h2>
        <div style="height: 250px;">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Top khách hàng -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-users mr-2 text-[#FF9D00]"></i> Top 10 khách hàng
        </h2>
        <?php if (empty($top_customers)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">STT</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Khách hàng</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Số đơn</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tổng chi tiêu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($top_customers as $index => $customer): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <span class="w-8 h-8 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-full flex items-center justify-center font-bold inline-block">
                                        <?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold"><?php echo htmlspecialchars($customer['username'] ?? 'N/A'); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($customer['email'] ?? ''); ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                        <?php echo $customer['total_orders'] ?? 0; ?> đơn
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-[#FF9D00]">
                                    <?php echo formatPrice($customer['total_spent'] ?? 0); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Top sản phẩm -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-star mr-2 text-[#FF9D00]"></i> Top 10 sản phẩm bán chạy
        </h2>
        <?php if (empty($top_products)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">STT</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Sản phẩm</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Đã bán</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($top_products as $index => $product): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <span class="w-8 h-8 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-full flex items-center justify-center font-bold inline-block">
                                        <?php echo $index + 1; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold"><?php echo htmlspecialchars($product['name'] ?? 'N/A'); ?></p>
                                    <p class="text-sm text-gray-500"><?php echo formatPrice($product['price'] ?? 0); ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                        <?php echo number_format($product['total_sold'] ?? 0); ?> sản phẩm
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-[#FF9D00]">
                                    <?php echo formatPrice($product['revenue'] ?? 0); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Thống kê theo danh mục và phương thức thanh toán -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Doanh thu theo danh mục -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-chart-bar mr-2 text-[#FF9D00]"></i> Doanh thu theo danh mục
        </h2>
        <?php if (empty($category_revenue)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($category_revenue as $index => $cat): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-full flex items-center justify-center font-bold mr-3">
                                <?php echo $index + 1; ?>
                            </span>
                            <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($cat['category_name'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600"><?php echo number_format($cat['total_sold'] ?? 0); ?> sản phẩm</p>
                            <p class="text-sm font-bold text-[#FF9D00]"><?php echo formatPrice($cat['revenue'] ?? 0); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Phương thức thanh toán -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-credit-card mr-2 text-[#FF9D00]"></i> Phương thức thanh toán
        </h2>
        <?php if (empty($payment_methods_stats)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php 
                $payment_labels = [
                    'COD' => 'Thanh toán khi nhận hàng',
                    'BankTransfer' => 'Chuyển khoản ngân hàng',
                    'Momo' => 'Ví Momo',
                    'VNPay' => 'VNPay'
                ];
                foreach ($payment_methods_stats as $payment): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div>
                            <p class="font-semibold text-gray-800"><?php echo $payment_labels[$payment['payment_method']] ?? $payment['payment_method']; ?></p>
                            <p class="text-sm text-gray-500"><?php echo $payment['count'] ?? 0; ?> đơn hàng</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-green-600"><?php echo formatPrice($payment['total_revenue'] ?? 0); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Thống kê danh mục và voucher -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Thống kê danh mục -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-folder mr-2 text-[#FF9D00]"></i> Thống kê danh mục
        </h2>
        <?php if (empty($categories_stats)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Danh mục</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Sản phẩm</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($categories_stats as $cat): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-semibold"><?php echo htmlspecialchars($cat['name'] ?? 'N/A'); ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-sm">
                                        <?php echo $cat['product_count'] ?? 0; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-[#FF9D00]">
                                    <?php echo formatPrice($cat['revenue'] ?? 0); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Top voucher -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800">
            <i class="fas fa-ticket-alt mr-2 text-[#FF9D00]"></i> Top 5 voucher được sử dụng
        </h2>
        <?php if (empty($top_vouchers)): ?>
            <p class="text-gray-500 text-center py-8">Chưa có dữ liệu</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($top_vouchers as $index => $voucher): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-gradient-to-r from-pink-500 to-purple-500 text-white rounded-full flex items-center justify-center font-bold mr-3">
                                <?php echo $index + 1; ?>
                            </span>
                            <div>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($voucher['code'] ?? 'N/A'); ?></p>
                                <p class="text-xs text-gray-500">
                                    <?php echo $voucher['discount_type'] === 'percent' ? ($voucher['discount_value'] ?? 0) . '%' : formatPrice($voucher['discount_value'] ?? 0); ?>
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600"><?php echo $voucher['usage_count'] ?? 0; ?> lần</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Chi tiết hóa đơn -->
<div class="bg-white rounded-xl shadow-lg p-6 mb-6">
    <h2 class="text-xl font-bold mb-4 text-gray-800">
        <i class="fas fa-receipt mr-2 text-[#FF9D00]"></i> Chi tiết hóa đơn trong kỳ
    </h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-yellow-50 rounded-lg p-4 border-l-4 border-yellow-500">
            <p class="text-sm text-gray-600 mb-1">Chờ xử lý</p>
            <p class="text-2xl font-bold text-yellow-700"><?php echo $order_stats['pending_orders'] ?? 0; ?></p>
        </div>
        <div class="bg-blue-50 rounded-lg p-4 border-l-4 border-blue-500">
            <p class="text-sm text-gray-600 mb-1">Đang xử lý</p>
            <p class="text-2xl font-bold text-blue-700"><?php echo $order_stats['processing_orders'] ?? 0; ?></p>
        </div>
        <div class="bg-green-50 rounded-lg p-4 border-l-4 border-green-500">
            <p class="text-sm text-gray-600 mb-1">Đã giao</p>
            <p class="text-2xl font-bold text-green-700"><?php echo $order_stats['delivered_orders'] ?? 0; ?></p>
        </div>
        <div class="bg-red-50 rounded-lg p-4 border-l-4 border-red-500">
            <p class="text-sm text-gray-600 mb-1">Đã hủy</p>
            <p class="text-2xl font-bold text-red-700"><?php echo $order_stats['cancelled_orders'] ?? 0; ?></p>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-[#FFF5E6] rounded-lg p-4 border-l-4 border-[#FF9D00]">
            <p class="text-sm text-gray-600 mb-1">Tổng doanh thu</p>
            <p class="text-2xl font-bold text-[#FF9D00]"><?php echo formatPrice($revenue_period); ?></p>
        </div>
        <div class="bg-purple-50 rounded-lg p-4 border-l-4 border-purple-500">
            <p class="text-sm text-gray-600 mb-1">Giá trị đơn trung bình</p>
            <p class="text-2xl font-bold text-purple-700"><?php echo formatPrice($order_stats['avg_order_value'] ?? 0); ?></p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Dữ liệu từ PHP
const customerData = <?php echo json_encode(array_map(function($item) {
    return [
        'date' => date('d/m', strtotime($item['date'])), 
        'count' => (int)($item['count'] ?? 0)
    ];
}, $customer_registrations), JSON_HEX_TAG | JSON_HEX_AMP); ?>;

const orderData = <?php echo json_encode(array_map(function($item) {
    return [
        'date' => date('d/m', strtotime($item['date'])), 
        'count' => (int)($item['count'] ?? 0),
        'revenue' => (float)($item['revenue'] ?? 0)
    ];
}, $orders_daily), JSON_HEX_TAG | JSON_HEX_AMP); ?>;

const productData = <?php echo json_encode(array_map(function($item) {
    return [
        'date' => date('d/m', strtotime($item['date'])), 
        'quantity' => (int)($item['quantity'] ?? 0),
        'revenue' => (float)($item['revenue'] ?? 0)
    ];
}, $product_sales_daily), JSON_HEX_TAG | JSON_HEX_AMP); ?>;

const statusData = <?php echo json_encode($orders_by_status, JSON_HEX_TAG | JSON_HEX_AMP); ?>;

// Biểu đồ khách hàng đăng ký
const customerCtx = document.getElementById('customerChart');
if (customerCtx) {
    new Chart(customerCtx, {
        type: 'line',
        data: {
            labels: customerData.map(d => d.date),
            datasets: [{
                label: 'Khách hàng đăng ký',
                data: customerData.map(d => d.count),
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
}

// Biểu đồ hóa đơn
const orderCtx = document.getElementById('orderChart');
if (orderCtx) {
    new Chart(orderCtx, {
        type: 'bar',
        data: {
            labels: orderData.map(d => d.date),
            datasets: [
                {
                    label: 'Số đơn hàng',
                    data: orderData.map(d => d.count),
                    backgroundColor: 'rgba(34, 197, 94, 0.6)',
                    borderColor: 'rgb(34, 197, 94)',
                    borderWidth: 1
                },
                {
                    label: 'Doanh thu (₫)',
                    data: orderData.map(d => d.revenue),
                    type: 'line',
                    borderColor: 'rgb(249, 115, 22)',
                    backgroundColor: 'rgba(249, 115, 22, 0.1)',
                    yAxisID: 'y1',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}

// Biểu đồ sản phẩm
const productCtx = document.getElementById('productChart');
if (productCtx) {
    new Chart(productCtx, {
        type: 'line',
        data: {
            labels: productData.map(d => d.date),
            datasets: [
                {
                    label: 'Số lượng bán',
                    data: productData.map(d => d.quantity),
                    borderColor: 'rgb(147, 51, 234)',
                    backgroundColor: 'rgba(147, 51, 234, 0.1)',
                    yAxisID: 'y',
                    tension: 0.4
                },
                {
                    label: 'Doanh thu (₫)',
                    data: productData.map(d => d.revenue),
                    borderColor: 'rgb(249, 115, 22)',
                    backgroundColor: 'rgba(249, 115, 22, 0.1)',
                    yAxisID: 'y1',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left'
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}

// Biểu đồ trạng thái hóa đơn
const statusCtx = document.getElementById('statusChart');
if (statusCtx) {
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusData.map(d => d.label),
            datasets: [{
                data: statusData.map(d => d.count),
                backgroundColor: [
                    'rgba(234, 179, 8, 0.8)',
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(34, 197, 94, 0.8)',
                    'rgba(239, 68, 68, 0.8)'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            }
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
