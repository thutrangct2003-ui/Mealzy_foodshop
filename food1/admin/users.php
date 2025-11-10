<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$pageTitle = 'Quản lý Người dùng - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? 0;

// Xử lý CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $full_name = $_POST['full_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $role = $_POST['role'] ?? 'customer';
        
        // Kiểm tra username/email đã tồn tại
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Username hoặc Email đã tồn tại';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, phone, address, role) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $email, $full_name, $phone, $address, $role]);
            $_SESSION['success'] = 'Thêm người dùng thành công';
        }
        header('Location: users.php');
        exit;
    }
    
    if ($_POST['action'] === 'update') {
        $user_id = $_POST['user_id'] ?? 0;
        $email = $_POST['email'] ?? '';
        $full_name = $_POST['full_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $role = $_POST['role'] ?? 'customer';
        
        // Không cho phép thay đổi vai trò của chính mình
        if ($user_id == $_SESSION['user_id']) {
            $_SESSION['error'] = 'Không thể thay đổi vai trò của chính mình';
        } else {
            $stmt = $db->prepare("UPDATE users SET email = ?, full_name = ?, phone = ?, address = ?, role = ? 
                                  WHERE id = ?");
            $stmt->execute([$email, $full_name, $phone, $address, $role, $user_id]);
            $_SESSION['success'] = 'Cập nhật người dùng thành công';
        }
        header('Location: users.php');
        exit;
    }
    
    if ($_POST['action'] === 'update_password') {
        $user_id = $_POST['user_id'] ?? 0;
        $new_password = $_POST['new_password'] ?? '';
        
        if (strlen($new_password) < 6) {
            $_SESSION['error'] = 'Mật khẩu phải có ít nhất 6 ký tự';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            $_SESSION['success'] = 'Đổi mật khẩu thành công';
        }
        header('Location: users.php');
        exit;
    }
    
    if ($_POST['action'] === 'delete') {
        $user_id = $_POST['user_id'] ?? 0;
        
        // Không cho phép xóa chính mình
        if ($user_id == $_SESSION['user_id']) {
            $_SESSION['error'] = 'Không thể xóa chính mình';
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['success'] = 'Xóa người dùng thành công';
        }
        header('Location: users.php');
        exit;
    }
}

// Lấy danh sách người dùng
$users = [];
if ($action === 'list') {
    $filter_role = $_GET['role'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $sql = "SELECT u.*, 
            (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as total_orders,
            (SELECT SUM(total_amount) FROM orders WHERE user_id = u.id AND status = 'delivered') as total_spent
            FROM users u WHERE 1=1";
    $params = [];
    
    if ($filter_role && in_array($filter_role, ['admin', 'customer'])) {
        $sql .= " AND u.role = ?";
        $params[] = $filter_role;
    }
    
    if ($search) {
        $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $sql .= " ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
}

// Lấy user để edit
$user = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        header('Location: users.php');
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

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-3xl font-bold text-gray-800">
        <i class="fas fa-users mr-2 text-[#FF9D00]"></i> Quản lý Người dùng
    </h1>
    <a href="users.php?action=create" class="bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold shadow-lg">
        <i class="fas fa-plus mr-2"></i> Thêm người dùng
    </a>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <h2 class="text-2xl font-bold mb-6">
            <?php echo $action === 'create' ? 'Thêm người dùng mới' : 'Sửa thông tin người dùng'; ?>
        </h2>
        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
            <?php if ($user): ?>
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Username *</label>
                    <input type="text" name="username" required
                           value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>"
                           <?php echo $user ? 'readonly' : ''; ?>
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                    <input type="email" name="email" required
                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Vai trò</label>
                    <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]"
                            <?php echo ($user && $user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                        <option value="customer" <?php echo ($user['role'] ?? 'customer') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                        <option value="admin" <?php echo ($user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                    <?php if ($user && $user['id'] == $_SESSION['user_id']): ?>
                        <input type="hidden" name="role" value="<?php echo $user['role']; ?>">
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Họ tên</label>
                    <input type="text" name="full_name"
                           value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Số điện thoại</label>
                    <input type="text" name="phone"
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Địa chỉ</label>
                    <input type="text" name="address"
                           value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
            </div>
            
            <?php if ($action === 'create'): ?>
                <div class="mt-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mật khẩu *</label>
                    <input type="password" name="password" required minlength="6"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
            <?php else: ?>
                <div class="mt-6">
                    <a href="users.php?action=change_password&id=<?php echo $user['id']; ?>" 
                       class="text-blue-500 hover:text-blue-700 font-semibold">
                        <i class="fas fa-key mr-2"></i> Đổi mật khẩu
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="mt-6 flex gap-4">
                <button type="submit" class="bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                    <i class="fas fa-save mr-2"></i> Lưu
                </button>
                <a href="users.php" class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                    <i class="fas fa-times mr-2"></i> Hủy
                </a>
            </div>
        </form>
    </div>
    
    <?php if ($action === 'change_password' && $id): ?>
        <?php
        $user = null;
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        ?>
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <h2 class="text-2xl font-bold mb-6">Đổi mật khẩu</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_password">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mật khẩu mới *</label>
                    <input type="password" name="new_password" required minlength="6"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 font-semibold">
                        <i class="fas fa-save mr-2"></i> Cập nhật mật khẩu
                    </button>
                    <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" 
                       class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                        <i class="fas fa-times mr-2"></i> Hủy
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
<?php else: ?>
    <!-- Bộ lọc -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <form method="GET" action="" class="flex gap-4">
            <input type="text" name="search" placeholder="Tìm kiếm..." 
                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                   class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
            <select name="role" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#FF9D00]">
                <option value="">Tất cả vai trò</option>
                <option value="admin" <?php echo ($_GET['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="customer" <?php echo ($_GET['role'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
            </select>
            <button type="submit" class="bg-[#FF9D00] text-white px-6 py-2 rounded-lg hover:bg-[#FF9D00]">
                <i class="fas fa-search mr-2"></i> Tìm kiếm
            </button>
        </form>
    </div>
    
    <!-- Danh sách người dùng -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">ID</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Username</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Email</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Họ tên</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Vai trò</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Đơn hàng</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">#<?php echo $u['id']; ?></td>
                            <td class="px-4 py-3 font-semibold"><?php echo htmlspecialchars($u['username']); ?></td>
                            <td class="px-4 py-3"><?php echo htmlspecialchars($u['email']); ?></td>
                            <td class="px-4 py-3"><?php echo htmlspecialchars($u['full_name'] ?? 'Chưa cập nhật'); ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $u['role'] === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $u['role']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                    <span class="text-gray-400">-</span>
                                <?php else: ?>
                                    <span class="font-semibold"><?php echo $u['total_orders'] ?? 0; ?></span>
                                    <?php if ($u['total_spent'] > 0): ?>
                                        <span class="text-sm text-gray-500">(<?php echo formatPrice($u['total_spent']); ?>)</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="users.php?action=edit&id=<?php echo $u['id']; ?>" 
                                       class="text-blue-500 hover:text-blue-700" title="Sửa">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" action="" class="inline"
                                              onsubmit="return confirm('Bạn có chắc chắn muốn xóa người dùng này?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700" title="Xóa">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>


