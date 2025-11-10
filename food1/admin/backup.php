<?php
/**
 * Trang quản lý backup database
 * Cho phép admin xem, tải và tạo backup thủ công
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auto_backup.php';

$pageTitle = 'Quản lý Backup - Admin Panel';

// Kiểm tra đăng nhập và quyền admin
requireAdmin();

// Xử lý tạo backup thủ công
if (isset($_GET['create_backup'])) {
    $result = backupDatabase();
    if ($result['success']) {
        $_SESSION['success'] = 'Backup thành công: ' . basename($result['file']);
    } else {
        $_SESSION['error'] = 'Backup thất bại: ' . $result['message'];
    }
    header('Location: backup.php');
    exit;
}

// Xử lý tải backup
if (isset($_GET['download']) && isset($_GET['file'])) {
    $file = $_GET['file'];
    $file_path = BACKUP_DIR . basename($file);
    
    if (file_exists($file_path) && strpos($file_path, BACKUP_DIR) === 0) {
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        $_SESSION['error'] = 'File không tồn tại';
        header('Location: backup.php');
        exit;
    }
}

// Xử lý xóa backup
if (isset($_GET['delete']) && isset($_GET['file'])) {
    $file = $_GET['file'];
    $file_path = BACKUP_DIR . basename($file);
    
    if (file_exists($file_path) && strpos($file_path, BACKUP_DIR) === 0) {
        if (unlink($file_path)) {
            $_SESSION['success'] = 'Đã xóa backup: ' . basename($file_path);
        } else {
            $_SESSION['error'] = 'Không thể xóa file';
        }
    } else {
        $_SESSION['error'] = 'File không tồn tại';
    }
    header('Location: backup.php');
    exit;
}

// Lấy danh sách backup
$backups = getBackupList();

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
    <h2 class="text-2xl font-bold text-gray-800">Quản lý Backup Database</h2>
    <div class="flex gap-2">
        <a href="backup.php?create_backup=1" class="bg-gradient-to-r from-green-500 to-green-600 text-white px-6 py-2 rounded-lg hover:from-green-600 hover:to-green-700 font-semibold shadow-lg">
            <i class="fas fa-database mr-2"></i> Tạo Backup Ngay
        </a>
    </div>
</div>

<!-- Thông tin Backup -->
<div class="bg-white rounded-xl shadow-lg p-6 mb-6">
    <h3 class="text-xl font-bold mb-4 text-gray-800">Thông tin Backup</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="text-sm text-gray-600 mb-1">Tổng số Backup</div>
            <div class="text-2xl font-bold text-blue-600"><?php echo count($backups); ?></div>
        </div>
        <div class="bg-green-50 p-4 rounded-lg">
            <div class="text-sm text-gray-600 mb-1">Backup Mới Nhất</div>
            <div class="text-sm font-semibold text-green-600">
                <?php echo !empty($backups) ? date('d/m/Y H:i', strtotime($backups[0]['date'])) : 'Chưa có'; ?>
            </div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
            <div class="text-sm text-gray-600 mb-1">Tổng Dung Lượng</div>
            <div class="text-sm font-semibold text-purple-600">
                <?php 
                $total_size = 0;
                foreach ($backups as $backup) {
                    $total_size += $backup['size'];
                }
                echo number_format($total_size / 1024 / 1024, 2) . ' MB';
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Danh sách Backup -->
<div class="bg-white rounded-xl shadow-lg overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tên File</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Ngày Tạo</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kích Thước</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($backups)): ?>
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-database text-4xl mb-4 block"></i>
                            Chưa có backup nào. Hãy tạo backup đầu tiên!
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center">
                                    <i class="fas fa-file-archive text-yellow-500 mr-2"></i>
                                    <span class="font-semibold"><?php echo htmlspecialchars($backup['file']); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <?php echo date('d/m/Y H:i:s', strtotime($backup['date'])); ?>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <?php echo number_format($backup['size'] / 1024 / 1024, 2); ?> MB
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <a href="backup.php?download=1&file=<?php echo urlencode($backup['file']); ?>" 
                                       class="text-blue-500 hover:text-blue-700" title="Tải về">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <a href="backup.php?delete=1&file=<?php echo urlencode($backup['file']); ?>" 
                                       class="text-red-500 hover:text-red-700" 
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa backup này?');" 
                                       title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Hướng dẫn Backup Tự Động -->
<div class="bg-white rounded-xl shadow-lg p-6 mt-6">
    <h3 class="text-xl font-bold mb-4 text-gray-800">Cấu hình Backup Tự Động</h3>
    <div class="bg-gray-50 p-4 rounded-lg">
        <p class="text-sm text-gray-700 mb-4">
            Để tự động backup database định kỳ, hãy thêm dòng sau vào crontab (Linux) hoặc Task Scheduler (Windows):
        </p>
        <div class="bg-gray-800 text-green-400 p-4 rounded-lg font-mono text-sm mb-4">
            # Backup mỗi ngày lúc 2 giờ sáng<br>
            0 2 * * * /usr/bin/php <?php echo __DIR__ . '/../auto_backup.php'; ?> run
        </div>
        <p class="text-sm text-gray-700">
            <i class="fas fa-info-circle text-blue-500 mr-2"></i>
            Hoặc truy cập: <code class="bg-gray-200 px-2 py-1 rounded">auto_backup.php?run=1</code> để tạo backup thủ công.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
