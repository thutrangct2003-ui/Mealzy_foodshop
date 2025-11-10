<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../backup_functions.php';

$pageTitle = 'Quản lý Hình ảnh - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;
$product_id = $_GET['product_id'] ?? null;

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
    
    $_SESSION['success'] = "Đã đồng bộ {$synced_count} hình ảnh từ sản phẩm";
    header('Location: images.php');
    exit;
}

// Tự động đồng bộ dữ liệu khi load trang lần đầu (chỉ chạy 1 lần mỗi session)
if (!isset($_SESSION['images_synced'])) {
    // Đồng bộ tất cả hình ảnh từ products.image sang bảng images
    $stmt = $db->query("SELECT id, name, image FROM products WHERE image IS NOT NULL AND image != ''");
    $products = $stmt->fetchAll();
    
    foreach ($products as $product) {
        if (!empty($product['image'])) {
            syncProductImageToImages($product['id'], $product['image'], $product['name']);
        }
    }
    
    $_SESSION['images_synced'] = true;
}

// Xử lý CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $product_id = $_POST['product_id'] ?? 0;
        $image_url = $_POST['image_url'] ?? '';
        $alt_text = $_POST['alt_text'] ?? '';
        $sort_order = $_POST['sort_order'] ?? 0;
        
        $stmt = $db->prepare("INSERT INTO images (product_id, image_url, alt_text, sort_order) 
                              VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_id, $image_url, $alt_text, $sort_order]);
        $new_image_id = $db->lastInsertId();
        
        // Log thêm hình ảnh
        logImage('create', $new_image_id, [
            'product_id' => $product_id,
            'image_url' => $image_url,
            'alt_text' => $alt_text,
            'sort_order' => $sort_order
        ]);
        
        // Tự động đồng bộ 2 chiều: Cập nhật products.image
        // Nếu đây là hình ảnh chính (sort_order = 0) hoặc chưa có hình ảnh chính nào
        if ($sort_order == 0) {
            // Đây là hình ảnh chính, cập nhật products.image
            $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
            $stmt->execute([$image_url, $product_id]);
        } else {
            // Kiểm tra xem sản phẩm có hình ảnh chính nào chưa (sort_order = 0)
            $stmt = $db->prepare("SELECT id FROM images WHERE product_id = ? AND sort_order = 0 LIMIT 1");
            $stmt->execute([$product_id]);
            $has_main_image = $stmt->fetch();
            
            // Nếu chưa có hình ảnh chính, cập nhật products.image với hình ảnh này
            if (!$has_main_image) {
                $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                $stmt->execute([$image_url, $product_id]);
            }
        }
        
        $_SESSION['success'] = 'Thêm hình ảnh thành công';
        header('Location: images.php?product_id=' . $product_id);
        exit;
    }
    
    if ($_POST['action'] === 'update') {
        $image_id = $_POST['image_id'] ?? 0;
        $image_url = $_POST['image_url'] ?? '';
        $alt_text = $_POST['alt_text'] ?? '';
        $sort_order = $_POST['sort_order'] ?? 0;
        
        // Lấy product_id từ image hiện tại
        $stmt = $db->prepare("SELECT * FROM images WHERE id = ?");
        $stmt->execute([$image_id]);
        $current_image = $stmt->fetch();
        $product_id = $current_image['product_id'] ?? 0;
        
        $stmt = $db->prepare("UPDATE images SET image_url = ?, alt_text = ?, sort_order = ? WHERE id = ?");
        $stmt->execute([$image_url, $alt_text, $sort_order, $image_id]);
        
        // Log cập nhật hình ảnh
        logImage('update', $image_id, [
            'product_id' => $product_id,
            'image_url' => $image_url,
            'alt_text' => $alt_text,
            'sort_order' => $sort_order
        ]);
        
        // Tự động đồng bộ 2 chiều: Cập nhật products.image
        if ($product_id > 0) {
            if ($sort_order == 0) {
                // Đây là hình ảnh chính, cập nhật products.image
                $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                $stmt->execute([$image_url, $product_id]);
            } else {
                // Kiểm tra xem có hình ảnh chính nào khác không (sort_order = 0)
                $stmt = $db->prepare("SELECT image_url FROM images WHERE product_id = ? AND sort_order = 0 LIMIT 1");
                $stmt->execute([$product_id]);
                $main_image = $stmt->fetch();
                
                if ($main_image) {
                    // Có hình ảnh chính khác, cập nhật products.image với hình ảnh chính đó
                    $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                    $stmt->execute([$main_image['image_url'], $product_id]);
                } else {
                    // Không có hình ảnh chính nào, lấy hình ảnh có sort_order nhỏ nhất
                    $stmt = $db->prepare("SELECT image_url FROM images WHERE product_id = ? ORDER BY sort_order ASC, created_at ASC LIMIT 1");
                    $stmt->execute([$product_id]);
                    $first_image = $stmt->fetch();
                    if ($first_image) {
                        $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                        $stmt->execute([$first_image['image_url'], $product_id]);
                    }
                }
            }
        }
        
        $_SESSION['success'] = 'Cập nhật hình ảnh thành công';
        header('Location: images.php');
        exit;
    }
    
    if ($_POST['action'] === 'delete') {
        // Lấy thông tin hình ảnh trước khi xóa
        $stmt = $db->prepare("SELECT product_id, image_url, sort_order FROM images WHERE id = ?");
        $stmt->execute([$id]);
        $image_to_delete = $stmt->fetch();
        $product_id = $image_to_delete['product_id'] ?? 0;
        $deleted_image_url = $image_to_delete['image_url'] ?? '';
        $was_main_image = ($image_to_delete['sort_order'] ?? 999) == 0;
        
        // Log xóa hình ảnh
        logImage('delete', $id, [
            'product_id' => $product_id,
            'image_url' => $deleted_image_url
        ]);
        
        // Xóa hình ảnh
        $stmt = $db->prepare("DELETE FROM images WHERE id = ?");
        $stmt->execute([$id]);
        
        // Nếu xóa hình ảnh chính hoặc hình ảnh đang được dùng trong products.image
        // Cần cập nhật products.image với hình ảnh chính mới hoặc hình ảnh đầu tiên còn lại
        if ($product_id > 0) {
            // Kiểm tra xem hình ảnh vừa xóa có phải là hình ảnh đang dùng trong products.image không
            $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if ($product && ($product['image'] == $deleted_image_url || $was_main_image)) {
                // Lấy hình ảnh chính mới (sort_order nhỏ nhất) hoặc hình ảnh đầu tiên
                $stmt = $db->prepare("SELECT image_url FROM images WHERE product_id = ? ORDER BY sort_order ASC, created_at ASC LIMIT 1");
                $stmt->execute([$product_id]);
                $new_main_image = $stmt->fetch();
                
                if ($new_main_image) {
                    // Cập nhật products.image với hình ảnh chính mới
                    $stmt = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                    $stmt->execute([$new_main_image['image_url'], $product_id]);
                } else {
                    // Không còn hình ảnh nào, xóa image trong products
                    $stmt = $db->prepare("UPDATE products SET image = '' WHERE id = ?");
                    $stmt->execute([$product_id]);
                }
            }
        }
        
        $_SESSION['success'] = 'Xóa hình ảnh thành công';
        header('Location: images.php');
        exit;
    }
}

// Lấy danh sách hình ảnh
$images = [];
if ($action === 'list') {
    if ($product_id) {
        $stmt = $db->prepare("SELECT i.*, p.name as product_name 
                               FROM images i 
                               JOIN products p ON i.product_id = p.id 
                               WHERE i.product_id = ? 
                               ORDER BY i.sort_order, i.created_at DESC");
        $stmt->execute([$product_id]);
        $images = $stmt->fetchAll();
    } else {
        $stmt = $db->query("SELECT i.*, p.name as product_name 
                           FROM images i 
                           JOIN products p ON i.product_id = p.id 
                           ORDER BY i.created_at DESC 
                           LIMIT 50");
        $images = $stmt->fetchAll();
    }
}

// Lấy danh sách sản phẩm để filter
$products = [];
$stmt = $db->query("SELECT id, name FROM products ORDER BY name");
$products = $stmt->fetchAll();

// Lấy image để edit
$image = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT i.*, p.name as product_name 
                          FROM images i 
                          JOIN products p ON i.product_id = p.id 
                          WHERE i.id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();
    if (!$image) {
        header('Location: images.php');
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

<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Quản lý Hình ảnh</h2>
    <div class="flex gap-2">
        <a href="images.php?sync=1" class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 font-semibold shadow-lg" title="Đồng bộ dữ liệu từ sản phẩm">
            <i class="fas fa-sync mr-2"></i> Đồng bộ
        </a>
        <a href="images.php?action=create" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg">
            <i class="fas fa-plus mr-2"></i> Thêm hình ảnh
        </a>
    </div>
</div>

<!-- Bộ lọc -->
<div class="bg-white rounded-xl shadow-lg p-4 mb-6">
    <form method="GET" action="" class="flex gap-4">
        <select name="product_id" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
            <option value="">Tất cả sản phẩm</option>
            <?php foreach ($products as $p): ?>
                <option value="<?php echo $p['id']; ?>" 
                        <?php echo ($product_id ?? '') == $p['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($p['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
            <i class="fas fa-filter mr-2"></i> Lọc
        </button>
    </form>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form thêm/sửa hình ảnh -->
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-4xl mx-auto">
        <h3 class="text-xl font-bold mb-6 text-gray-800">
            <?php echo $action === 'create' ? 'Thêm hình ảnh mới' : 'Sửa hình ảnh'; ?>
        </h3>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
            <?php if ($image): ?>
                <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
            <?php endif; ?>
            
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sản phẩm *</label>
                    <select name="product_id" required
                            <?php echo $image ? 'disabled' : ''; ?>
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                        <option value="">Chọn sản phẩm</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?php echo $p['id']; ?>" 
                                    <?php echo ($image['product_id'] ?? $product_id ?? '') == $p['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($image): ?>
                        <input type="hidden" name="product_id" value="<?php echo $image['product_id']; ?>">
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">URL Hình ảnh *</label>
                    <input type="url" name="image_url" required
                           value="<?php echo htmlspecialchars($image['image_url'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]"
                           placeholder="https://example.com/image.jpg">
                    <?php if ($image && $image['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($image['image_url']); ?>" 
                             alt="Preview" class="mt-2 w-48 h-48 object-cover rounded-lg">
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Alt Text</label>
                    <input type="text" name="alt_text"
                           value="<?php echo htmlspecialchars($image['alt_text'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]"
                           placeholder="Mô tả hình ảnh">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Thứ tự sắp xếp</label>
                    <input type="number" name="sort_order" min="0"
                           value="<?php echo $image['sort_order'] ?? 0; ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
            </div>
            
            <div class="mt-6 flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold">
                    <i class="fas fa-save mr-2"></i> Lưu
                </button>
                <a href="images.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-times mr-2"></i> Hủy
                </a>
            </div>
        </form>
    </div>
<?php else: ?>
    <!-- Danh sách hình ảnh -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <?php if (empty($images)): ?>
            <div class="p-12 text-center">
                <i class="fas fa-images text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">Chưa có hình ảnh nào</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 p-6">
                <?php foreach ($images as $img): ?>
                    <div class="bg-gray-50 rounded-lg overflow-hidden shadow-md hover:shadow-xl transition-shadow">
                        <div class="relative aspect-square bg-gray-200">
                            <img src="<?php echo htmlspecialchars($img['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($img['alt_text'] ?? ''); ?>"
                                 class="w-full h-full object-cover">
                            <div class="absolute top-2 right-2 bg-black/50 text-white px-2 py-1 rounded text-xs">
                                #<?php echo $img['id']; ?>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="font-semibold text-sm mb-1"><?php echo htmlspecialchars($img['product_name']); ?></p>
                            <p class="text-xs text-gray-500 mb-2"><?php echo htmlspecialchars($img['alt_text'] ?? 'Chưa có mô tả'); ?></p>
                            <div class="flex gap-2">
                                <a href="images.php?action=edit&id=<?php echo $img['id']; ?>" 
                                   class="flex-1 bg-blue-500 text-white px-3 py-1 rounded text-center text-xs hover:bg-blue-600">
                                    <i class="fas fa-edit mr-1"></i> Sửa
                                </a>
                                <form method="POST" action="" class="inline"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn xóa hình ảnh này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $img['id']; ?>">
                                    <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-xs hover:bg-red-600">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

