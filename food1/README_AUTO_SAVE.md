# Hệ thống Tự động Lưu trữ và Đồng bộ hóa Dữ liệu

## Tổng quan

Hệ thống này cung cấp các tính năng:
1. **Auto-save**: Tự động lưu trữ dữ liệu khi cập nhật trong admin panel
2. **Real-time Sync**: Đồng bộ hóa real-time giữa trang admin và trang chủ
3. **Auto-backup**: Tự động backup database định kỳ
4. **Audit Log**: Ghi lại mọi thay đổi dữ liệu

## Các tính năng chính

### 1. Auto-save trong Admin Panel

**Vị trí**: `admin/products.php` (khi tạo/sửa sản phẩm)

**Tính năng**:
- Tự động lưu sau 3 giây không nhập liệu
- Lưu định kỳ mỗi phút
- Hiển thị trạng thái lưu trữ (Đang lưu, Đã lưu, Lưu thất bại)
- Lưu tự động khi rời khỏi trang

**Cách sử dụng**:
1. Mở trang `admin/products.php?action=create` hoặc `admin/products.php?action=edit&id=X`
2. Nhập thông tin sản phẩm
3. Hệ thống sẽ tự động lưu sau 3 giây không nhập
4. Xem trạng thái lưu ở phía trên form

### 2. Real-time Sync

**Vị trí**: 
- `admin/products.php` (trang danh sách)
- `index.php` (trang chủ)

**Tính năng**:
- Kiểm tra thay đổi mỗi 5 giây
- Tự động reload khi có thay đổi từ admin
- Hiển thị thông báo khi có cập nhật mới

**Cách hoạt động**:
1. Mở cả 2 trang: `admin/products.php` và `index.php`
2. Khi cập nhật sản phẩm ở admin, trang chủ sẽ tự động cập nhật sau 5 giây
3. Thông báo sẽ hiển thị khi có thay đổi

### 3. Auto-backup Database

**Vị trí**: `admin/backup.php`

**Tính năng**:
- Tạo backup thủ công
- Xem danh sách backup
- Tải về backup
- Xóa backup cũ
- Tự động xóa backup cũ (giữ tối đa 30 backup)

**Cách sử dụng**:
1. Truy cập `admin/backup.php`
2. Nhấn nút "Tạo Backup Ngay" để tạo backup thủ công
3. Xem danh sách backup và tải về nếu cần

**Cấu hình Backup Tự động**:

**Linux (Crontab)**:
```bash
# Backup mỗi ngày lúc 2 giờ sáng
0 2 * * * /usr/bin/php /path/to/auto_backup.php run
```

**Windows (Task Scheduler)**:
1. Mở Task Scheduler
2. Tạo task mới
3. Action: Start a program
4. Program: `C:\xampp\php\php.exe`
5. Arguments: `C:\xampp\htdocs\food1\auto_backup.php run`
6. Trigger: Daily at 2:00 AM

**Hoặc truy cập URL**:
```
http://localhost/food1/auto_backup.php?run=1
```

### 4. Audit Log

**Vị trí**: Bảng `audit_log` trong database

**Tính năng**:
- Ghi lại mọi thay đổi (create, update, delete)
- Lưu thông tin chi tiết (old data, new data)
- Lưu thông tin người dùng (user_id, username, IP)
- Lưu thời gian thực hiện

**Các hành động được ghi log**:
- Thêm/sửa/xóa sản phẩm
- Thêm/sửa/xóa danh mục
- Thêm/sửa/xóa hình ảnh
- Đăng ký người dùng
- Đặt hàng

## Cấu trúc Files

```
food1/
├── admin/
│   ├── api/
│   │   ├── auto_save.php          # API auto-save
│   │   └── sync_status.php        # API sync status
│   ├── js/
│   │   └── auto_save.js           # JavaScript auto-save & sync
│   ├── backup.php                 # Trang quản lý backup
│   └── products.php               # Trang quản lý sản phẩm (có auto-save)
├── js/
│   └── realtime_sync.js           # JavaScript sync cho trang chủ
├── auto_backup.php                # Script backup database
├── backup_functions.php           # Hàm audit log
└── backups/                       # Thư mục lưu backup
```

## API Endpoints

### 1. POST `/admin/api/auto_save.php`

**Yêu cầu**:
```json
{
    "action": "save_product",
    "id": 1,  // Optional, nếu có thì update, không có thì create
    "name": "Tên sản phẩm",
    "description": "Mô tả",
    "price": 100000,
    "image_url": "https://example.com/image.jpg",
    "category": "Danh mục",
    "in_stock": 1
}
```

**Response**:
```json
{
    "success": true,
    "message": "Đã tự động lưu sản phẩm",
    "product_id": 1,
    "timestamp": "2024-01-01 12:00:00"
}
```

### 2. GET `/admin/api/sync_status.php?last_check=2024-01-01T12:00:00&table=products`

**Response**:
```json
{
    "success": true,
    "has_changes": true,
    "change_count": 5,
    "last_change": "2024-01-01 12:30:00",
    "changes": [...],
    "stats": {
        "total_products": 100
    },
    "timestamp": "2024-01-01 12:35:00"
}
```

## Cấu hình

### Thay đổi thời gian auto-save

Trong `admin/products.php`, tìm dòng:
```javascript
saveInterval: 3000, // Lưu sau 3 giây không nhập
```

### Thay đổi thời gian sync

Trong `admin/products.php` hoặc `index.php`, tìm dòng:
```javascript
syncInterval: 5000, // Kiểm tra mỗi 5 giây
```

### Thay đổi số lượng backup tối đa

Trong `auto_backup.php`, tìm dòng:
```php
define('MAX_BACKUPS', 30); // Giữ tối đa 30 backup
```

## Lưu ý

1. **Quyền truy cập**: 
   - Auto-save API yêu cầu đăng nhập và quyền admin
   - Sync status API có thể truy cập công khai (để đồng bộ từ trang chủ)

2. **Performance**:
   - Auto-save chỉ lưu khi có thay đổi so với lần lưu trước
   - Sync chỉ kiểm tra thay đổi, không tải toàn bộ dữ liệu

3. **Backup**:
   - Backup được nén thành file ZIP
   - Backup cũ tự động xóa khi vượt quá MAX_BACKUPS
   - Backup log được lưu trong `backups/backup.log`

4. **Audit Log**:
   - Tất cả thay đổi đều được ghi vào bảng `audit_log`
   - Có thể xem lịch sử thay đổi trong database

## Troubleshooting

### Auto-save không hoạt động

1. Kiểm tra console browser để xem lỗi
2. Kiểm tra quyền truy cập API
3. Kiểm tra đường dẫn API trong JavaScript

### Sync không hoạt động

1. Kiểm tra đường dẫn API
2. Kiểm tra CORS headers
3. Kiểm tra console browser để xem lỗi

### Backup thất bại

1. Kiểm tra quyền ghi vào thư mục `backups/`
2. Kiểm tra đường dẫn mysqldump
3. Kiểm tra file `backups/backup.log` để xem lỗi chi tiết

## Hỗ trợ

Nếu gặp vấn đề, vui lòng kiểm tra:
1. Console browser (F12)
2. File log: `backups/backup.log`
3. Database: bảng `audit_log`
