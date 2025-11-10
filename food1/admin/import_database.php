<?php
/**
 * Script import database tự động
 * Truy cập: http://localhost/fastfood_shop/admin_new/import_database.php
 */

// Kết nối MySQL (không chọn database)
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    echo "<h2>🔧 Import Database Mealzy</h2>";
    
    // Kết nối MySQL
    $conn = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Kết nối MySQL thành công!</p>";
    
    // Đọc file SQL
    $sql_file = __DIR__ . '/../database_new.sql';
    if (!file_exists($sql_file)) {
        die("<p style='color: red;'>❌ Không tìm thấy file database_new.sql</p>");
    }
    
    $sql_content = file_get_contents($sql_file);
    
    // Tách các câu lệnh SQL (bỏ comment và xử lý encoding)
    $sql_statements = array_filter(
        array_map('trim', explode(';', $sql_content)),
        function($sql) {
            return !empty($sql) && 
                   !preg_match('/^--/', $sql) && 
                   !preg_match('/^\/\*/', $sql) &&
                   strlen($sql) > 10;
        }
    );
    
    echo "<p>📦 Đang import database...</p>";
    echo "<ul>";
    
    $success_count = 0;
    $error_count = 0;
    
    foreach ($sql_statements as $sql) {
        try {
            $conn->exec($sql);
            $success_count++;
            echo "<li style='color: green;'>✅ Thành công</li>";
        } catch (PDOException $e) {
            // Bỏ qua lỗi "table already exists" hoặc "database already exists"
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Unknown database') === false) {
                $error_count++;
                echo "<li style='color: #FF9D00;'>⚠️ " . htmlspecialchars(substr($e->getMessage(), 0, 100)) . "</li>";
            } else {
                $success_count++;
                echo "<li style='color: blue;'>ℹ️ Đã tồn tại (bỏ qua)</li>";
            }
        }
    }
    
    echo "</ul>";
    
    // Kiểm tra database sau khi import
    echo "<h3>🔍 Kiểm tra kết quả:</h3>";
    
    try {
        $conn->exec("USE fastfood_shop_new");
        $stmt = $conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<p><strong>Danh sách bảng:</strong></p><ul>";
        foreach ($tables as $table) {
            // Đếm số bản ghi
            $count_stmt = $conn->query("SELECT COUNT(*) as total FROM `$table`");
            $count = $count_stmt->fetch()['total'];
            echo "<li><strong>$table</strong>: $count bản ghi</li>";
        }
        echo "</ul>";
        
        // Kiểm tra tài khoản admin
        $stmt = $conn->query("SELECT Username, Email, Role FROM users WHERE Role = 'Admin' LIMIT 1");
        $admin = $stmt->fetch();
        if ($admin) {
            echo "<p style='color: green;'><strong>✅ Tài khoản Admin:</strong></p>";
            echo "<ul>";
            echo "<li>Username: <strong>" . htmlspecialchars($admin['Username']) . "</strong></li>";
            echo "<li>Email: " . htmlspecialchars($admin['Email']) . "</li>";
            echo "<li>Password mặc định: <strong>admin123</strong></li>";
            echo "</ul>";
        }
        
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin-top: 20px;'>";
        echo "<h3 style='color: green;'>✅ Import thành công!</h3>";
        echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>→ Đăng nhập ngay</a></p>";
        echo "</div>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Lỗi khi kiểm tra: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "<hr>";
    echo "<p><strong>Kết quả:</strong> $success_count thành công, $error_count lỗi</p>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px;'>";
    echo "<h3 style='color: red;'>❌ Lỗi kết nối MySQL</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Hãy kiểm tra:</strong></p>";
    echo "<ul>";
    echo "<li>MySQL đã được khởi động chưa? (XAMPP Control Panel)</li>";
    echo "<li>Username và Password trong file này có đúng không?</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 50px auto;
    padding: 20px;
    background: #f5f5f5;
}
h2, h3 {
    color: #333;
}
ul {
    background: white;
    padding: 15px;
    border-radius: 5px;
}
</style>

