/**
 * Hệ thống đồng bộ hóa real-time cho trang chủ
 * Tự động cập nhật khi có thay đổi từ admin panel
 */

class RealTimeSync {
    constructor(options = {}) {
        this.options = {
            syncInterval: options.syncInterval || 5000, // Kiểm tra mỗi 5 giây
            apiEndpoint: options.apiEndpoint || 'admin/api/sync_status.php',
            onSync: options.onSync || null,
            autoReload: options.autoReload !== false,
            ...options
        };
        
        this.lastCheckTime = new Date().toISOString();
        this.syncTimer = null;
        this.isSyncing = false;
        
        this.init();
    }
    
    init() {
        // Bắt đầu đồng bộ
        this.startSync();
        
        // Đồng bộ khi trang được focus
        window.addEventListener('focus', () => this.checkSync());
        
        // Đồng bộ khi có thay đổi visibility
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.checkSync();
            }
        });
    }
    
    startSync() {
        this.syncTimer = setInterval(() => {
            this.checkSync();
        }, this.options.syncInterval);
    }
    
    stopSync() {
        if (this.syncTimer) {
            clearInterval(this.syncTimer);
            this.syncTimer = null;
        }
    }
    
    async checkSync() {
        if (this.isSyncing) {
            return;
        }
        
        this.isSyncing = true;
        
        try {
            // Đảm bảo đường dẫn API đúng (từ thư mục gốc)
            const apiUrl = this.options.apiEndpoint.startsWith('http') 
                ? this.options.apiEndpoint 
                : (this.options.apiEndpoint.startsWith('/') 
                    ? this.options.apiEndpoint 
                    : this.options.apiEndpoint);
            
            const response = await fetch(`${apiUrl}?last_check=${encodeURIComponent(this.lastCheckTime)}&table=products`);
            const result = await response.json();
            
            if (result.success && result.has_changes) {
                // Có thay đổi mới
                this.lastCheckTime = result.last_change || new Date().toISOString();
                
                // Gọi callback
                if (this.options.onSync) {
                    this.options.onSync(result);
                }
                
                // Hiển thị thông báo
                this.showSyncNotification(result.changes);
                
                // Reload trang để cập nhật dữ liệu
                if (this.options.autoReload) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                }
            }
        } catch (error) {
            console.error('Sync error:', error);
        } finally {
            this.isSyncing = false;
        }
    }
    
    showSyncNotification(changes) {
        if (changes && changes.length > 0) {
            const change = changes[0];
            const message = `Có ${changes.length} thay đổi mới từ admin`;
            
            // Tạo notification
            const notification = document.createElement('div');
            notification.className = 'fixed top-4 right-4 bg-blue-500 text-white px-6 py-4 rounded-lg shadow-lg z-50 animate-slide-in';
            notification.style.animation = 'slideIn 0.3s ease-out';
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-sync-alt mr-3 animate-spin"></i>
                    <div>
                        <div class="font-semibold">Đang cập nhật dữ liệu</div>
                        <div class="text-sm">${message}</div>
                    </div>
                </div>
            `;
            document.body.appendChild(notification);
            
            // Xóa notification sau 5 giây
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 5000);
        }
    }
}

// Khởi tạo khi trang load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSync);
} else {
    initSync();
}

function initSync() {
    const sync = new RealTimeSync({
        syncInterval: 5000, // Kiểm tra mỗi 5 giây
        apiEndpoint: 'admin/api/sync_status.php',
        autoReload: true, // Tự động reload khi có thay đổi
        onSync: function(result) {
            console.log('Có thay đổi mới từ admin:', result);
        }
    });
    
    // Thêm style cho animation
    if (!document.getElementById('sync-styles')) {
        const style = document.createElement('style');
        style.id = 'sync-styles';
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }
}
