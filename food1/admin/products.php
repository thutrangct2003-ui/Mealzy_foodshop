<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../backup_functions.php';

$pageTitle = 'Quản lý Sản phẩm - Admin Panel';

// Kiểm tra đăng nhập và quyền admin - sử dụng requireAdmin() từ config.php
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Xử lý đồng bộ thủ công
if (isset($_GET['sync']) && $_GET['sync'] == '1') {
    // Đồng bộ tất cả hình ảnh từ products.image sang bảng images
    $stmt = $db->query("SELECT id, name, image FROM products WHERE image IS NOT NULL AND image != ''");
    $products = $stmt->fetchAll();
    $synced_count = 0;
    
    foreach ($products as $product) {
        if (!empty($product['image'])) {
            if (syncProductImageToImages($product['id'], $product['image'], $product['name'])) {
                $synced_count++;
            }
        }
    }
    
    $_SESSION['success'] = "Đã đồng bộ {$synced_count} hình ảnh vào bảng images";
    header('Location: products.php');
    exit;
}

// Tự động đồng bộ dữ liệu khi load trang lần đầu (chỉ chạy 1 lần mỗi session)
if (!isset($_SESSION['products_synced'])) {
    // Đồng bộ tất cả hình ảnh từ products.image sang bảng images
    $stmt = $db->query("SELECT id, name, image FROM products WHERE image IS NOT NULL AND image != ''");
    $products = $stmt->fetchAll();
    
    foreach ($products as $product) {
        if (!empty($product['image'])) {
            syncProductImageToImages($product['id'], $product['image'], $product['name']);
        }
    }
    
    $_SESSION['products_synced'] = true;
}

// Xử lý CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $image_url = $_POST['image_url'] ?? '';
        $category = $_POST['category'] ?? '';
        $in_stock = isset($_POST['in_stock']) ? 1 : 0;
        
        // Lấy category_id từ category name hoặc ID
        $category_id = null;
        if (!empty($category)) {
            // Nếu là số, dùng trực tiếp
            if (is_numeric($category)) {
                $category_id = intval($category);
            } else {
                // Nếu là tên, tìm hoặc tạo
                $catStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
                $catStmt->execute([$category]);
                $cat = $catStmt->fetch();
                if ($cat) {
                    $category_id = $cat['id'];
                } else {
                    // Tạo category mới nếu chưa có
                    $catStmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
                    $catStmt->execute([$category]);
                    $category_id = $db->lastInsertId();
                }
            }
        }
        
        if ($_POST['action'] === 'create') {
            $stmt = $db->prepare("INSERT INTO products (name, description, price, image, category_id, in_stock) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $image_url, $category_id, $in_stock]);
            $product_id = $db->lastInsertId();
            
            // Tự động đồng bộ 2 chiều: Đồng bộ hình ảnh vào bảng images
            if (!empty($image_url)) {
                syncProductImageToImages($product_id, $image_url, $name);
            }
            
            // Log thêm sản phẩm
            logProduct('create', $product_id, null, [
                'name' => $name,
                'price' => $price,
                'category_id' => $category_id,
                'image' => $image_url
            ]);
            
            $_SESSION['success'] = 'Thêm sản phẩm thành công';
        } else {
            $update_id = $_POST['id'] ?? 0;
            if ($update_id) {
                // Lấy dữ liệu cũ trước khi cập nhật
                $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$update_id]);
                $old_product = $stmt->fetch();
                $old_image_url = $old_product['image'] ?? '';
                
                // Cập nhật sản phẩm
                $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, 
                                      category_id = ?, in_stock = ? WHERE id = ?");
                $stmt->execute([$name, $description, $price, $image_url, $category_id, $in_stock, $update_id]);
                
                // Log cập nhật sản phẩm
                logProduct('update', $update_id, $old_product, [
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'image' => $image_url,
                    'category_id' => $category_id,
                    'in_stock' => $in_stock
                ]);
                
                // Tự động đồng bộ 2 chiều: Đồng bộ hình ảnh vào bảng images
                if (!empty($image_url)) {
                    // Nếu có hình ảnh mới, đồng bộ vào bảng images
                    syncProductImageToImages($update_id, $image_url, $name);
                } elseif (!empty($old_image_url)) {
                    // Nếu xóa hình ảnh (image_url rỗng), xóa hình ảnh chính trong bảng images
                    $stmt = $db->prepare("DELETE FROM images WHERE product_id = ? AND sort_order = 0");
                    $stmt->execute([$update_id]);
                    
                    // Cập nhật hình ảnh chính mới (nếu có)
                    $stmt = $db->prepare("SELECT image_url FROM images WHERE product_id = ? ORDER BY sort_order ASC, created_at ASC LIMIT 1");
                    $stmt->execute([$update_id]);
                    $new_main = $stmt->fetch();
                    if ($new_main) {
                        $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                        $stmt->execute([$new_main['image_url'], $update_id]);
                    }
                }
                
                $_SESSION['success'] = 'Cập nhật sản phẩm thành công';
            } else {
                $_SESSION['error'] = 'Không tìm thấy sản phẩm cần cập nhật';
                header('Location: products.php');
                exit;
            }
        }
        header('Location: products.php');
        exit;
    }
    
    if ($_POST['action'] === 'delete') {
        $delete_id = $_POST['id'] ?? 0;
        if ($delete_id) {
            // Lấy dữ liệu sản phẩm trước khi xóa để log
            $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$delete_id]);
            $deleted_product = $stmt->fetch();
            
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$delete_id]);
            
            // Log xóa sản phẩm
            if ($deleted_product) {
                logProduct('delete', $delete_id, $deleted_product, null);
            }
            
            $_SESSION['success'] = 'Xóa sản phẩm thành công';
        } else {
            $_SESSION['error'] = 'Không tìm thấy sản phẩm cần xóa';
        }
        header('Location: products.php');
        exit;
    }
}

// Lấy danh sách sản phẩm
$products = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT p.*, c.name as category_name 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       ORDER BY p.id DESC");
    $products = $stmt->fetchAll();
}

// Lấy sản phẩm để edit
$product = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT p.*, c.name as category_name 
                         FROM products p 
                         LEFT JOIN categories c ON p.category_id = c.id 
                         WHERE p.id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        header('Location: products.php');
        exit;
    }
}

// Lấy danh sách categories để chọn
$categories = [];
$catStmt = $db->query("SELECT id, name FROM categories ORDER BY name");
$categories = $catStmt->fetchAll();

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
    <h2 class="text-2xl font-bold text-gray-800">Danh sách Sản phẩm</h2>
    <div class="flex gap-2">
        <a href="products.php?sync=1" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 font-semibold shadow-lg" title="Đồng bộ hình ảnh vào bảng images">
            <i class="fas fa-sync mr-2"></i> Đồng bộ hình ảnh
        </a>
        <a href="products.php?action=create" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg">
            <i class="fas fa-plus mr-2"></i> Thêm sản phẩm
        </a>
    </div>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form thêm/sửa sản phẩm -->
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-4xl mx-auto">
        <h3 class="text-xl font-bold mb-6 text-gray-800">
            <?php echo $action === 'create' ? 'Thêm sản phẩm mới' : 'Sửa sản phẩm'; ?>
        </h3>
        
        <?php if (empty($categories)): ?>
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i> 
                Chưa có danh mục nào. Vui lòng thêm danh mục trước khi thêm sản phẩm.
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="product-form">
            <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
            <?php if ($product): ?>
                <input type="hidden" name="id" value="<?php echo $product['id']; ?>" id="product-id">
            <?php endif; ?>
            
            <!-- Thông báo auto-save -->
            <div id="auto-save-indicator" class="mb-4 text-sm text-gray-500 flex items-center">
                <i class="fas fa-save mr-2"></i>
                <span id="auto-save-status-text">Sẵn sàng lưu tự động</span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên sản phẩm *</label>
                    <input type="text" name="name" required 
                           value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent">
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mô tả</label>
                    <textarea name="description" rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Giá *</label>
                    <input type="number" name="price" required min="0" step="0.01"
                           value="<?php echo $product['price'] ?? ''; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent">
                </div>
                
                <div>
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="in_stock" value="1"
                               <?php echo ($product['in_stock'] ?? 1) == 1 ? 'checked' : ''; ?>
                               class="w-4 h-4 text-[#FF9D00] border-gray-300 rounded focus:ring-[#FF9D00]">
                        <span class="text-sm font-medium text-gray-700">Còn hàng</span>
                    </label>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Danh mục</label>
                    <select name="category" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent">
                        <option value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                    <?php echo ($product['category_name'] ?? '') === $cat['name'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">URL Hình ảnh</label>
                    <input type="url" name="image_url"
                           value="<?php echo htmlspecialchars($product['image'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="https://example.com/image.jpg">
                    <?php if ($product && $product['image']): ?>
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                             alt="Preview" class="mt-2 w-32 h-32 object-cover rounded-lg">
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-6 flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold">
                    <i class="fas fa-save mr-2"></i> Lưu
                </button>
                <a href="products.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-times mr-2"></i> Hủy
                </a>
            </div>
        </form>
    </div>
<?php else: ?>
    <!-- Danh sách sản phẩm -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">ID</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Hình ảnh</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tên sản phẩm</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Danh mục</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Giá</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Trạng thái</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">#<?php echo $p['id']; ?></td>
                            <td class="px-4 py-3">
                                <?php if ($p['image']): ?>
                                    <img src="<?php echo htmlspecialchars($p['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="w-16 h-16 object-cover rounded-lg">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-semibold"><?php echo htmlspecialchars($p['name']); ?></td>
                            <td class="px-4 py-3"><?php echo htmlspecialchars($p['category_name'] ?? 'Chưa phân loại'); ?></td>
                            <td class="px-4 py-3 font-bold text-[#FF9D00]"><?php echo formatPrice($p['price']); ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo ($p['in_stock'] ?? 0) == 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ($p['in_stock'] ?? 0) == 1 ? 'Còn hàng' : 'Hết hàng'; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="products.php?action=edit&id=<?php echo $p['id']; ?>" 
                                       class="text-blue-500 hover:text-blue-700" title="Sửa">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="" class="inline"
                                          onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700" title="Xóa">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Tích hợp Auto-save và Real-time Sync -->
<?php if ($action === 'create' || $action === 'edit'): ?>
<script src="js/auto_save.js"></script>
<script>
    // Khởi tạo Auto-save cho form sản phẩm
    document.addEventListener('DOMContentLoaded', function() {
        const autoSave = new AutoSave('#product-form', {
            saveInterval: 3000, // Lưu sau 3 giây không nhập
            apiEndpoint: 'api/auto_save.php',
            showNotification: true,
            onSave: function(result) {
                // Cập nhật product ID nếu là tạo mới
                if (result.product_id && !document.getElementById('product-id')) {
                    const hiddenId = document.createElement('input');
                    hiddenId.type = 'hidden';
                    hiddenId.name = 'id';
                    hiddenId.id = 'product-id';
                    hiddenId.value = result.product_id;
                    document.getElementById('product-form').appendChild(hiddenId);
                }
                
                // Cập nhật trạng thái
                const statusText = document.getElementById('auto-save-status-text');
                if (statusText) {
                    statusText.textContent = 'Đã lưu tự động lúc ' + new Date().toLocaleTimeString('vi-VN');
                    statusText.className = 'text-green-600 font-semibold';
                    setTimeout(() => {
                        statusText.textContent = 'Sẵn sàng lưu tự động';
                        statusText.className = 'text-gray-500';
                    }, 5000);
                }
            }
        });
    });
</script>
<?php endif; ?>

<!-- Real-time Sync cho trang danh sách -->
<?php if ($action === 'list'): ?>
<script src="js/auto_save.js"></script>
<script>
    // Khởi tạo Real-time Sync
    document.addEventListener('DOMContentLoaded', function() {
        const sync = new RealTimeSync({
            syncInterval: 5000, // Kiểm tra mỗi 5 giây
            apiEndpoint: 'api/sync_status.php',
            autoReload: true, // Tự động reload khi có thay đổi
            onSync: function(result) {
                console.log('Có thay đổi mới:', result);
            }
        });
    });
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

