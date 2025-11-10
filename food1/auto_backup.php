<?php
/**
 * Script tự động backup database
 * Chạy định kỳ để backup database và lưu trữ lâu dài
 */

require_once 'config.php';
require_once 'db.php';

// Cấu hình backup
define('BACKUP_DIR', __DIR__ . '/backups/');
define('MAX_BACKUPS', 30); // Giữ tối đa 30 backup

// Tạo thư mục backup nếu chưa có
if (!is_dir(BACKUP_DIR)) {
    mkdir(BACKUP_DIR, 0777, true);
}

/**
 * Backup database
 */
function backupDatabase() {
    try {
        $db_name = DB_NAME;
        $db_user = DB_USER;
        $db_pass = DB_PASS;
        $db_host = DB_HOST;
        
        // Tên file backup
        $timestamp = date('Y-m-d_H-i-s');
        $backup_file = BACKUP_DIR . "backup_{$db_name}_{$timestamp}.sql";
        
        // Command để backup MySQL
        $command = sprintf(
            'mysqldump --host=%s --user=%s --password=%s --single-transaction --routines --triggers %s > %s 2>&1',
            escapeshellarg($db_host),
            escapeshellarg($db_user),
            escapeshellarg($db_pass),
            escapeshellarg($db_name),
            escapeshellarg($backup_file)
        );
        
        // Thực thi command
        exec($command, $output, $return_var);
        
        if ($return_var === 0 && file_exists($backup_file) && filesize($backup_file) > 0) {
            // Nén file backup
            $zip_file = $backup_file . '.zip';
            $zip = new ZipArchive();
            if ($zip->open($zip_file, ZipArchive::CREATE) === TRUE) {
                $zip->addFile($backup_file, basename($backup_file));
                $zip->close();
                unlink($backup_file); // Xóa file SQL gốc sau khi nén
                
                // Ghi log
                $log_message = date('Y-m-d H:i:s') . " - Backup thành công: " . basename($zip_file) . "\n";
                file_put_contents(BACKUP_DIR . 'backup.log', $log_message, FILE_APPEND);
                
                // Xóa các backup cũ
                cleanupOldBackups();
                
                return [
                    'success' => true,
                    'file' => $zip_file,
                    'size' => filesize($zip_file),
                    'message' => 'Backup thành công'
                ];
            } else {
                throw new Exception('Không thể tạo file ZIP');
            }
        } else {
            throw new Exception('Backup thất bại: ' . implode("\n", $output));
        }
    } catch (Exception $e) {
        $log_message = date('Y-m-d H:i:s') . " - Backup thất bại: " . $e->getMessage() . "\n";
        file_put_contents(BACKUP_DIR . 'backup.log', $log_message, FILE_APPEND);
        
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Xóa các backup cũ
 */
function cleanupOldBackups() {
    $files = glob(BACKUP_DIR . 'backup_*.zip');
    
    if (count($files) > MAX_BACKUPS) {
        // Sắp xếp theo thời gian tạo
        usort($files, function($a, $b) {
            return filemtime($a) - filemtime($b);
        });
        
        // Xóa các file cũ nhất
        $files_to_delete = array_slice($files, 0, count($files) - MAX_BACKUPS);
        foreach ($files_to_delete as $file) {
            unlink($file);
        }
    }
}

/**
 * Lấy danh sách backup
 */
function getBackupList() {
    $files = glob(BACKUP_DIR . 'backup_*.zip');
    $backups = [];
    
    foreach ($files as $file) {
        $backups[] = [
            'file' => basename($file),
            'path' => $file,
            'size' => filesize($file),
            'date' => date('Y-m-d H:i:s', filemtime($file))
        ];
    }
    
    // Sắp xếp theo thời gian (mới nhất trước)
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    
    return $backups;
}

// Nếu chạy từ command line hoặc cron
if (php_sapi_name() === 'cli' || isset($_GET['run'])) {
    $result = backupDatabase();
    if (php_sapi_name() === 'cli') {
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    } else {
        header('Content-Type: application/json');
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
?>
