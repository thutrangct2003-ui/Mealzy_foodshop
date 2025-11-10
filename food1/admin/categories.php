<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../backup_functions.php';

$pageTitle = 'Quản lý Danh mục - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Xử lý CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
        $name = trim($_POST['name'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');
        
        if (empty($name)) {
            $_SESSION['error'] = 'Vui lòng nhập tên danh mục';
        } else {
            if ($_POST['action'] === 'create') {
                $stmt = $db->prepare("INSERT INTO categories (name, image) VALUES (?, ?)");
                $stmt->execute([$name, $image_url ?: null]);
                $category_id = $db->lastInsertId();
                
                // Log thêm danh mục
                logCategory('create', $category_id, null, [
                    'name' => $name,
                    'image' => $image_url
                ]);
                
                $_SESSION['success'] = 'Thêm danh mục thành công';
            } else {
                // Lấy dữ liệu cũ trước khi cập nhật
                $update_id = $_POST['id'];
                $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
                $stmt->execute([$update_id]);
                $old_category = $stmt->fetch();
                
                $stmt = $db->prepare("UPDATE categories SET name = ?, image = ? WHERE id = ?");
                $stmt->execute([$name, $image_url ?: null, $update_id]);
                
                // Log cập nhật danh mục
                logCategory('update', $update_id, $old_category, [
                    'name' => $name,
                    'image' => $image_url
                ]);
                
                $_SESSION['success'] = 'Cập nhật danh mục thành công';
            }
            header('Location: categories.php');
            exit;
        }
    }
    
    if ($_POST['action'] === 'delete') {
        $delete_id = $_POST['id'] ?? 0;
        if ($delete_id) {
            // Kiểm tra xem danh mục có sản phẩm không
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
            $stmt->execute([$delete_id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                $_SESSION['error'] = 'Không thể xóa danh mục này vì đang có ' . $result['count'] . ' sản phẩm thuộc danh mục';
            } else {
                // Lấy dữ liệu danh mục trước khi xóa để log
                $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
                $stmt->execute([$delete_id]);
                $deleted_category = $stmt->fetch();
                
                $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$delete_id]);
                
                // Log xóa danh mục
                if ($deleted_category) {
                    logCategory('delete', $delete_id, $deleted_category, null);
                }
                
                $_SESSION['success'] = 'Xóa danh mục thành công';
            }
        } else {
            $_SESSION['error'] = 'Không tìm thấy danh mục cần xóa';
        }
        header('Location: categories.php');
        exit;
    }
}

// Lấy danh sách danh mục
$categories = [];
if ($action === 'list') {
    $stmt = $db->query("SELECT c.*, 
                        (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count
                        FROM categories c 
                        ORDER BY c.id DESC");
    $categories = $stmt->fetchAll();
}

// Lấy danh mục để edit
$category = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    if (!$category) {
        header('Location: categories.php');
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
    <h2 class="text-2xl font-bold text-gray-800">Quản lý Danh mục</h2>
    <a href="categories.php?action=create" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg">
        <i class="fas fa-plus mr-2"></i> Thêm danh mục
    </a>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form thêm/sửa danh mục -->
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-4xl mx-auto">
        <h3 class="text-xl font-bold mb-6 text-gray-800">
            <?php echo $action === 'create' ? 'Thêm danh mục mới' : 'Sửa danh mục'; ?>
        </h3>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
            <?php if ($category): ?>
                <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
            <?php endif; ?>
            
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tên danh mục *</label>
                    <input type="text" name="name" required 
                           value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="Ví dụ: Đồ uống, Món chính...">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">URL Hình ảnh (tùy chọn)</label>
                    <input type="url" name="image_url"
                           value="<?php echo htmlspecialchars($category['image'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00] focus:border-transparent"
                           placeholder="https://example.com/image.jpg">
                    <?php if ($category && $category['image']): ?>
                        <img src="<?php echo htmlspecialchars($category['image']); ?>" 
                             alt="Preview" class="mt-2 w-32 h-32 object-cover rounded-lg">
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-6 flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-2 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold">
                    <i class="fas fa-save mr-2"></i> Lưu
                </button>
                <a href="categories.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-times mr-2"></i> Hủy
                </a>
            </div>
        </form>
    </div>
<?php else: ?>
    <!-- Danh sách danh mục -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <?php if (empty($categories)): ?>
            <div class="p-12 text-center">
                <i class="fas fa-folder text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">Chưa có danh mục nào</p>
                <a href="categories.php?action=create" class="inline-block mt-4 bg-[#FF9D00] text-white px-6 py-2 rounded-lg hover:bg-[#FF9D00]">
                    <i class="fas fa-plus mr-2"></i> Thêm danh mục đầu tiên
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">ID</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tên danh mục</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Hình ảnh</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Số sản phẩm</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($categories as $cat): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">#<?php echo $cat['id']; ?></td>
                                <td class="px-4 py-3 font-semibold"><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($cat['image']): ?>
                                        <img src="<?php echo htmlspecialchars($cat['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($cat['name']); ?>"
                                             class="w-16 h-16 object-cover rounded-lg">
                                    <?php else: ?>
                                        <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-image text-gray-400"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                        <?php echo $cat['product_count']; ?> sản phẩm
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <a href="categories.php?action=edit&id=<?php echo $cat['id']; ?>" 
                                           class="text-blue-500 hover:text-blue-700" title="Sửa">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" action="" class="inline"
                                              onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này? <?php echo $cat['product_count'] > 0 ? '\\nCảnh báo: Danh mục này có ' . $cat['product_count'] . ' sản phẩm!' : ''; ?>');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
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
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

