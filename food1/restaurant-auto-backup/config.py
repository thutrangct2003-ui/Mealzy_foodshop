"""
Cấu hình cho hệ thống tự động backup website nhà hàng
"""

# URL của website
MAIN_URL = "http://localhost/food1"
ADMIN_URL = "http://localhost/food1/admin"

# Thông tin đăng nhập admin
ADMIN_CREDENTIALS = {
    "username": "admin",
    "password": "admin123123"
}

# CSS Selectors cho các phần tử trên trang
SELECTORS = {
    # Selectors cho trang đăng nhập admin
    "login_user": "#username",
    "login_pass": "#password",
    "login_btn": "button[type='submit']",
    
    # Selectors cho trang chính (menu items)
    "menu_items": ".grid .bg-white.rounded-xl",  # Product card container
    "item_name": "h3.text-xl.font-bold",  # Tên món ăn
    "item_price": ".text-2xl.font-bold",  # Giá món ăn
    "item_desc": "p.text-gray-600.text-sm",  # Mô tả món ăn
    "item_image": "img.object-cover",  # Hình ảnh món ăn
    "item_link": "a[href*='product.php']",  # Link đến trang chi tiết
    
    # Selector cho visitor counter (nếu có)
    "visitor_count": "#visitor-counter",  # Có thể cần điều chỉnh
    
    # Selectors cho trang admin (admin actions)
    "admin_log_rows": "#admin-log tbody tr",  # Các hàng trong bảng log admin
    "admin_products_table": "table tbody tr",  # Bảng sản phẩm trong admin
}

# Cấu hình Selenium
SELENIUM_CONFIG = {
    "headless": True,  # Chạy headless Chrome
    "window_size": (1920, 1080),
    "timeout": 30,  # Timeout cho các thao tác (giây)
    "page_load_timeout": 30,
    "implicit_wait": 10,
}

# Cấu hình backup
BACKUP_CONFIG = {
    "check_interval": 300,  # Kiểm tra mỗi 5 phút (300 giây)
    "database_path": "storage/backups/backup.db",
    "images_path": "storage/images",
    "log_path": "logs/backup.log",
}

# User-Agent cho browser
USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"



