<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$pageTitle = 'Quản lý Voucher - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();

// Tự động thêm trường description vào bảng vouchers nếu chưa có
try {
    $stmt = $db->query("SHOW COLUMNS FROM vouchers LIKE 'description'");
    if (!$stmt->fetch()) {
        $db->exec("ALTER TABLE vouchers ADD COLUMN description TEXT NULL AFTER expiry_date");
    }
} catch (Exception $e) {
    // Bỏ qua lỗi nếu đã có trường
}

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Xử lý CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discount_type = $_POST['discount_type'] ?? 'percent';
        $discount_value = floatval($_POST['discount_value'] ?? 0);
        $min_order = floatval($_POST['min_order'] ?? 0);
        $expiry_date = $_POST['expiry_date'] ?? null;
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($code)) {
            $_SESSION['error'] = 'Vui lòng nhập mã voucher';
        } elseif ($discount_value <= 0) {
            $_SESSION['error'] = 'Giá trị giảm giá phải lớn hơn 0';
        } else {
            if ($_POST['action'] === 'create') {
                // Kiểm tra mã voucher đã tồn tại chưa
                $stmt = $db->prepare("SELECT id FROM vouchers WHERE code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetch()) {
                    $_SESSION['error'] = 'Mã voucher đã tồn tại';
                } else {
                    $stmt = $db->prepare("INSERT INTO vouchers (code, discount_type, discount_value, min_order, expiry_date, description, is_active) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$code, $discount_type, $discount_value, $min_order, 
                                    $expiry_date ?: null, $description ?: null, $is_active]);
                    $_SESSION['success'] = 'Thêm voucher thành công';
                    header('Location: vouchers.php');
                    exit;
                }
            } else {
                // Kiểm tra mã voucher trùng (trừ chính nó)
                $stmt = $db->prepare("SELECT id FROM vouchers WHERE code = ? AND id != ?");
                $stmt->execute([$code, $_POST['id']]);
                if ($stmt->fetch()) {
                    $_SESSION['error'] = 'Mã voucher đã tồn tại';
                } else {
                    $stmt = $db->prepare("UPDATE vouchers SET code = ?, discount_type = ?, discount_value = ?, 
                                          min_order = ?, expiry_date = ?, description = ?, is_active = ? WHERE id = ?");
                    $stmt->execute([$code, $discount_type, $discount_value, $min_order, 
                                    $expiry_date ?: null, $description ?: null, $is_active, $_POST['id']]);
                    $_SESSION['success'] = 'Cập nhật voucher thành công';
                    header('Location: vouchers.php');
                    exit;
                }
            }
        }
    }
    
    if ($_POST['action'] === 'delete') {
        $delete_id = $_POST['id'] ?? 0;
        if ($delete_id) {
            $stmt = $db->prepare("DELETE FROM vouchers WHERE id = ?");
            $stmt->execute([$delete_id]);
            $_SESSION['success'] = 'Xóa voucher thành công';
        } else {
            $_SESSION['error'] = 'Không tìm thấy voucher cần xóa';
        }
        header('Location: vouchers.php');
        exit;
    }
    
    if ($_POST['action'] === 'toggle_active') {
        $toggle_id = $_POST['id'] ?? 0;
        if ($toggle_id) {
            $stmt = $db->prepare("UPDATE vouchers SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$toggle_id]);
            $_SESSION['success'] = 'Cập nhật trạng thái voucher thành công';
        } else {
            $_SESSION['error'] = 'Không tìm thấy voucher cần cập nhật';
        }
        header('Location: vouchers.php');
        exit;
    }
}

// Lấy danh sách voucher
$vouchers = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT v.*, 
                        (SELECT COUNT(*) FROM orders WHERE voucher_id = v.id) as usage_count
                        FROM vouchers v 
                        ORDER BY v.id DESC");
    $vouchers = $stmt->fetchAll();
}

// Lấy voucher để edit
$voucher = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM vouchers WHERE id = ?");
    $stmt->execute([$id]);
    $voucher = $stmt->fetch();
    if (!$voucher) {
        header('Location: vouchers.php');
        exit;
    }
}

include 'includes/header.php';
?>

<?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
        <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
        <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Quản lý Voucher</h2>
    <a href="vouchers.php?action=create" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg">
        <i class="fas fa-plus mr-2"></i> Thêm voucher
    </a>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form thêm/sửa voucher -->
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-4xl mx-auto">
        <h3 class="text-xl font-bold mb-6 text-gray-800">
            <?php echo $action === 'create' ? 'Thêm voucher mới' : 'Sửa voucher'; ?>
        </h3>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
            <?php if ($voucher): ?>
                <input type="hidden" name="id" value="<?php echo $voucher['id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mã voucher *</label>
                    <input type="text" name="code" required 
                           value="<?php echo htmlspecialchars($voucher['code'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="Ví dụ: GIAM50, TRIA10..."
                           style="text-transform: uppercase;">
                    <p class="text-xs text-gray-500 mt-1">Mã sẽ được tự động chuyển thành chữ hoa</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Loại giảm giá *</label>
                    <select name="discount_type" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent">
                        <option value="percent" <?php echo ($voucher['discount_type'] ?? 'percent') === 'percent' ? 'selected' : ''; ?>>
                            Theo phần trăm (%)
                        </option>
                        <option value="fixed" <?php echo ($voucher['discount_type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>
                            Theo số tiền cố định (₫)
                        </option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giá trị giảm giá *</label>
                    <input type="number" name="discount_value" required min="0" step="0.01"
                           value="<?php echo $voucher['discount_value'] ?? ''; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="<?php echo ($voucher['discount_type'] ?? 'percent') === 'percent' ? 'Ví dụ: 10 (10%)' : 'Ví dụ: 50000 (50.000₫)'; ?>">
                    <p class="text-xs text-gray-500 mt-1">
                        <?php if (($voucher['discount_type'] ?? 'percent') === 'percent'): ?>
                            Nhập số phần trăm (1-100)
                        <?php else: ?>
                            Nhập số tiền giảm (₫)
                        <?php endif; ?>
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Đơn hàng tối thiểu (₫)</label>
                    <input type="number" name="min_order" min="0" step="1000"
                           value="<?php echo $voucher['min_order'] ?? 0; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="0 = không giới hạn">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ngày hết hạn</label>
                    <input type="date" name="expiry_date"
                           value="<?php echo $voucher['expiry_date'] ? date('Y-m-d', strtotime($voucher['expiry_date'])) : ''; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           min="<?php echo date('Y-m-d'); ?>">
                    <p class="text-xs text-gray-500 mt-1">Để trống nếu không có hạn sử dụng</p>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả voucher</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                              placeholder="Nhập mô tả về voucher (ví dụ: Giảm giá đặc biệt cho khách hàng mới, Chương trình khuyến mãi cuối năm...)"><?php echo htmlspecialchars($voucher['description'] ?? ''); ?></textarea>
                    <p class="text-xs text-gray-500 mt-1">Mô tả sẽ hiển thị khi khách hàng áp dụng voucher</p>
                </div>
                
                <div>
                    <label class="flex items-center space-x-2 cursor-pointer mt-8">
                        <input type="checkbox" name="is_active" value="1"
                               <?php echo ($voucher['is_active'] ?? 1) == 1 ? 'checked' : ''; ?>
                               class="w-4 h-4 text-[#FF9D00] border-gray-300 rounded focus:ring-[#FF9D00]">
                        <span class="text-sm font-medium text-gray-700">Kích hoạt voucher</span>
                    </label>
                </div>
            </div>
            
            <div class="mt-6 flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold">
                    <i class="fas fa-save mr-2"></i> Lưu
                </button>
                <a href="vouchers.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-times mr-2"></i> Hủy
                </a>
            </div>
        </form>
    </div>
<?php else: ?>
    <!-- Danh sách voucher -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <?php if (empty($vouchers)): ?>
            <div class="p-12 text-center">
                <i class="fas fa-ticket-alt text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">Chưa có voucher nào</p>
                <a href="vouchers.php?action=create" class="inline-block mt-4 bg-[#FF9D00] text-white px-6 py-2 rounded-lg hover:bg-[#FF9D00]">
                    <i class="fas fa-plus mr-2"></i> Thêm voucher đầu tiên
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Mã voucher</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Loại giảm giá</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Giá trị</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Đơn tối thiểu</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Mô tả</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Hạn sử dụng</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Đã dùng</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Trạng thái</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($vouchers as $v): ?>
                            <?php
                            $is_expired = $v['expiry_date'] && strtotime($v['expiry_date']) < time();
                            $status_class = !$v['is_active'] ? 'bg-gray-100 text-gray-800' : 
                                          ($is_expired ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800');
                            $status_text = !$v['is_active'] ? 'Tắt' : ($is_expired ? 'Hết hạn' : 'Hoạt động');
                            
                            $discount_display = $v['discount_type'] === 'percent' 
                                ? $v['discount_value'] . '%' 
                                : formatPrice($v['discount_value']);
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <span class="font-bold text-lg text-[#FF9D00]"><?php echo htmlspecialchars($v['code']); ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">
                                        <?php echo $v['discount_type'] === 'percent' ? 'Phần trăm' : 'Cố định'; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold text-green-600">
                                    <?php echo $discount_display; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php echo $v['min_order'] > 0 ? formatPrice($v['min_order']) : 'Không giới hạn'; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($v['description'] ?? 'Chưa có mô tả'); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <?php echo $v['expiry_date'] ? date('d/m/Y', strtotime($v['expiry_date'])) : 'Không hạn'; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-sm">
                                        <?php echo $v['usage_count']; ?> lần
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <a href="vouchers.php?action=edit&id=<?php echo $v['id']; ?>" 
                                           class="text-blue-500 hover:text-blue-700" title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="" class="inline"
                                              onsubmit="return confirm('Bạn có chắc chắn muốn xóa voucher này?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700" title="Xóa">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="" class="inline">
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
                                            <button type="submit" class="text-<?php echo $v['is_active'] ? 'yellow' : 'green'; ?>-500 hover:text-<?php echo $v['is_active'] ? 'yellow' : 'green'; ?>-700" 
                                                    title="<?php echo $v['is_active'] ? 'Tắt' : 'Bật'; ?>">
                                                <i class="fas fa-<?php echo $v['is_active'] ? 'pause' : 'play'; ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

