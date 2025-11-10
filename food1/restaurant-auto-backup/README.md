# HỆ THỐNG TỰ ĐỘNG BACKUP WEBSITE NHÀ HÀNG

Hệ thống tự động backup dữ liệu từ website nhà hàng, bao gồm:
- Menu items (món ăn)
- Visitor counter (lượt truy cập)
- Admin actions (hành động admin: thêm/sửa/xóa món)

## CẤU TRÚC DỰ ÁN

```
restaurant-auto-backup/
├── main.py                 # File chính để chạy hệ thống
├── config.py              # File cấu hình
├── database.py            # Module quản lý database SQLite
├── requirements.txt       # Dependencies
├── README.md             # Hướng dẫn sử dụng
├── scraper/
│   ├── __init__.py
│   ├── main_page.py      # Scraper cho trang chính
│   ├── admin_page.py     # Scraper cho trang admin
│   └── utils.py          # Utility functions
├── storage/
│   ├── images/           # Thư mục lưu hình ảnh món ăn
│   └── backups/          # Thư mục lưu database backup
│       └── backup.db     # Database SQLite
└── logs/
    └── backup.log        # File log
```

## CÀI ĐẶT

### 1. Cài đặt Python

Đảm bảo bạn đã cài đặt Python 3.7 trở lên.

### 2. Cài đặt dependencies

```bash
pip install -r requirements.txt
```

### 3. Cấu hình

Mở file `config.py` và cấu hình các thông tin sau:

```python
# URL của website
MAIN_URL = "http://localhost/food1"
ADMIN_URL = "http://localhost/food1/admin"

# Thông tin đăng nhập admin
ADMIN_CREDENTIALS = {
    "username": "admin",
    "password": "admin123123"
}

# CSS Selectors (nếu cần thay đổi)
SELECTORS = {
    # ... các selector
}
```

### 4. Tạo thư mục

Các thư mục sẽ được tạo tự động khi chạy chương trình lần đầu, nhưng bạn có thể tạo thủ công:

```bash
mkdir -p storage/images storage/backups logs
```

## CÁCH SỬ DỤNG

### Chạy backup một lần

```bash
python main.py --once
```

### Chạy backup tự động (mỗi 5 phút)

```bash
python main.py
```

Hệ thống sẽ:
1. Tự động kiểm tra website mỗi 5 phút
2. Phát hiện thay đổi (thêm/sửa/xóa món ăn) bằng MD5 hash
3. Lưu dữ liệu vào SQLite database
4. Tải và lưu hình ảnh vào thư mục `storage/images/`
5. Ghi log chi tiết vào `logs/backup.log`

## XEM DỮ LIỆU BACKUP

### Sử dụng DB Browser for SQLite

1. Tải và cài đặt [DB Browser for SQLite](https://sqlitebrowser.org/)
2. Mở file `storage/backups/backup.db`
3. Xem các bảng:
   - `menu_items`: Danh sách món ăn
   - `visitor_logs`: Lịch sử lượt truy cập
   - `admin_actions`: Lịch sử hành động admin

### Sử dụng Python

```python
import sqlite3

conn = sqlite3.connect('storage/backups/backup.db')
cursor = conn.cursor()

# Xem tất cả món ăn
cursor.execute("SELECT * FROM menu_items")
items = cursor.fetchall()
for item in items:
    print(item)

# Xem visitor logs
cursor.execute("SELECT * FROM visitor_logs ORDER BY timestamp DESC LIMIT 10")
logs = cursor.fetchall()
for log in logs:
    print(log)

# Xem admin actions
cursor.execute("SELECT * FROM admin_actions ORDER BY timestamp DESC LIMIT 10")
actions = cursor.fetchall()
for action in actions:
    print(action)

conn.close()
```

## CẤU TRÚC DATABASE

### Bảng `menu_items`

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INTEGER | ID tự động |
| name | TEXT | Tên món ăn |
| price | TEXT | Giá món ăn |
| desc | TEXT | Mô tả món ăn |
| image_hash | TEXT | Hash MD5 của hình ảnh |
| image_path | TEXT | Đường dẫn đến hình ảnh |
| item_hash | TEXT | Hash MD5 của món ăn (name + price + desc) |
| updated_at | DATETIME | Thời gian cập nhật |
| created_at | DATETIME | Thời gian tạo |

### Bảng `visitor_logs`

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INTEGER | ID tự động |
| count | INTEGER | Số lượt truy cập |
| timestamp | DATETIME | Thời gian ghi log |

### Bảng `admin_actions`

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| id | INTEGER | ID tự động |
| action | TEXT | Hành động (add, edit, delete) |
| item_name | TEXT | Tên món ăn |
| timestamp | DATETIME | Thời gian thực hiện |
| details | TEXT | Chi tiết bổ sung |

## THAY ĐỔI SELECTOR

Nếu cấu trúc HTML của website thay đổi, bạn cần cập nhật các CSS selector trong file `config.py`:

```python
SELECTORS = {
    "menu_items": ".grid .bg-white.rounded-xl",  # Selector cho container món ăn
    "item_name": "h3.text-xl.font-bold",         # Selector cho tên món
    "item_price": ".text-2xl.font-bold",         # Selector cho giá
    "item_desc": "p.text-gray-600.text-sm",      # Selector cho mô tả
    "item_image": "img.object-cover",            # Selector cho hình ảnh
    # ...
}
```

## XỬ LÝ LỖI

### Lỗi timeout

Nếu gặp lỗi timeout, tăng giá trị timeout trong `config.py`:

```python
SELENIUM_CONFIG = {
    "timeout": 60,  # Tăng từ 30 lên 60 giây
    "page_load_timeout": 60,
}
```

### Lỗi không tìm thấy selector

Kiểm tra lại các CSS selector trong `config.py` và đảm bảo chúng đúng với cấu trúc HTML hiện tại.

### Lỗi đăng nhập admin

Kiểm tra lại thông tin đăng nhập trong `config.py`:

```python
ADMIN_CREDENTIALS = {
    "username": "admin",
    "password": "your_password"
}
```

## LOG

Tất cả log được ghi vào file `logs/backup.log` với format:

```
2025-11-08 20:15:30 - scraper.main_page - INFO - Đang truy cập trang chính: http://localhost/food1
2025-11-08 20:15:35 - scraper.main_page - INFO - Tìm thấy 10 món ăn
2025-11-08 20:15:40 - database - INFO - Đã lưu món ăn mới: Trà sữa trân châu
```

## LƯU Ý

1. **Headless Mode**: Mặc định hệ thống chạy ở chế độ headless (không hiển thị browser). Để xem browser, set `headless: False` trong `config.py`.

2. **ChromeDriver**: Hệ thống tự động tải ChromeDriver thông qua `webdriver-manager`, không cần cài đặt thủ công.

3. **Images**: Hình ảnh được lưu với tên file = hash MD5 để tránh trùng lặp.

4. **Hash Detection**: Hệ thống sử dụng MD5 hash để phát hiện thay đổi. Hash = MD5(name + price + desc).

5. **Interval**: Mặc định kiểm tra mỗi 5 phút (300 giây). Có thể thay đổi trong `config.py`:

```python
BACKUP_CONFIG = {
    "check_interval": 600,  # 10 phút
}
```

## TROUBLESHOOTING

### Chrome không chạy được

Đảm bảo đã cài đặt Google Chrome trên hệ thống.

### Không tìm thấy món ăn

1. Kiểm tra URL trong `config.py` có đúng không
2. Kiểm tra các CSS selector có đúng không
3. Xem log trong `logs/backup.log` để biết chi tiết lỗi

### Database không được tạo

Đảm bảo thư mục `storage/backups/` có quyền ghi.

## PHÁT TRIỂN

Để mở rộng hệ thống:

1. Thêm chức năng mới trong các module tương ứng
2. Cập nhật database schema nếu cần
3. Thêm test cases cho các chức năng mới

## LICENSE

MIT License

## LIÊN HỆ

Nếu có vấn đề hoặc câu hỏi, vui lòng tạo issue trên GitHub.



