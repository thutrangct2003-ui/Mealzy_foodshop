/**
 * Hệ thống tự động lưu trữ (Auto-save)
 * Tự động lưu dữ liệu khi người dùng nhập liệu trong form
 */

class AutoSave {
    constructor(formSelector, options = {}) {
        this.form = document.querySelector(formSelector);
        this.options = {
            saveInterval: options.saveInterval || 3000, // Lưu sau 3 giây không nhập
            apiEndpoint: options.apiEndpoint || 'api/auto_save.php',
            showNotification: options.showNotification !== false,
            onSave: options.onSave || null,
            ...options
        };
        
        this.lastSaveTime = null;
        this.saveTimer = null;
        this.isSaving = false;
        this.lastSavedData = null;
        
        if (this.form) {
            this.init();
        }
    }
    
    init() {
        // Lắng nghe sự kiện thay đổi trong form
        this.form.addEventListener('input', () => this.onInputChange());
        this.form.addEventListener('change', () => this.onInputChange());
        
        // Lưu khi người dùng rời khỏi trang
        window.addEventListener('beforeunload', () => this.forceSave());
        
        // Lưu định kỳ
        setInterval(() => this.periodicSave(), 60000); // Mỗi phút
        
        console.log('Auto-save đã được khởi tạo');
    }
    
    onInputChange() {
        // Hủy timer cũ
        if (this.saveTimer) {
            clearTimeout(this.saveTimer);
        }
        
        // Tạo timer mới
        this.saveTimer = setTimeout(() => {
            this.save();
        }, this.options.saveInterval);
        
        this.updateSaveStatus('Đang nhập...', 'text-gray-500');
    }
    
    async save() {
        if (this.isSaving) {
            return;
        }
        
        const formData = this.getFormData();
        
        // Kiểm tra xem có thay đổi so với lần lưu trước không
        if (JSON.stringify(formData) === JSON.stringify(this.lastSavedData)) {
            return;
        }
        
        this.isSaving = true;
        this.updateSaveStatus('Đang lưu...', 'text-blue-500');
        
        try {
            // Đảm bảo đường dẫn API đúng (từ thư mục admin/js)
            const apiUrl = this.options.apiEndpoint.startsWith('http') 
                ? this.options.apiEndpoint 
                : (this.options.apiEndpoint.startsWith('/') 
                    ? this.options.apiEndpoint 
                    : '../' + this.options.apiEndpoint);
            
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'save_product',
                    ...formData
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.lastSavedData = formData;
                this.lastSaveTime = new Date();
                this.updateSaveStatus('Đã lưu tự động', 'text-green-500');
                
                // Gọi callback nếu có
                if (this.options.onSave) {
                    this.options.onSave(result);
                }
                
                // Ẩn thông báo sau 3 giây
                setTimeout(() => {
                    this.updateSaveStatus('', '');
                }, 3000);
            } else {
                throw new Error(result.message || 'Lưu thất bại');
            }
        } catch (error) {
            console.error('Auto-save error:', error);
            this.updateSaveStatus('Lưu thất bại', 'text-red-500');
        } finally {
            this.isSaving = false;
        }
    }
    
    async forceSave() {
        if (this.saveTimer) {
            clearTimeout(this.saveTimer);
        }
        await this.save();
    }
    
    async periodicSave() {
        // Kiểm tra xem có thay đổi nào không
        const formData = this.getFormData();
        if (JSON.stringify(formData) !== JSON.stringify(this.lastSavedData)) {
            await this.save();
        }
    }
    
    getFormData() {
        const formData = {};
        const inputs = this.form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            if (input.type === 'checkbox') {
                formData[input.name] = input.checked ? 1 : 0;
            } else if (input.type === 'radio') {
                if (input.checked) {
                    formData[input.name] = input.value;
                }
            } else if (input.name && input.name !== 'action') {
                formData[input.name] = input.value;
            }
        });
        
        return formData;
    }
    
    updateSaveStatus(message, className) {
        if (!this.options.showNotification) {
            return;
        }
        
        let statusElement = document.getElementById('auto-save-status');
        if (!statusElement) {
            statusElement = document.createElement('div');
            statusElement.id = 'auto-save-status';
            statusElement.className = 'fixed bottom-4 right-4 bg-white shadow-lg rounded-lg px-4 py-2 z-50';
            document.body.appendChild(statusElement);
        }
        
        if (message) {
            statusElement.textContent = message;
            statusElement.className = `fixed bottom-4 right-4 bg-white shadow-lg rounded-lg px-4 py-2 z-50 ${className}`;
            statusElement.style.display = 'block';
        } else {
            statusElement.style.display = 'none';
        }
    }
}

/**
 * Hệ thống đồng bộ hóa real-time
 */
class RealTimeSync {
    constructor(options = {}) {
        this.options = {
            syncInterval: options.syncInterval || 5000, // Kiểm tra mỗi 5 giây
            apiEndpoint: options.apiEndpoint || 'api/sync_status.php',
            onSync: options.onSync || null,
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
            // Đảm bảo đường dẫn API đúng
            const apiUrl = this.options.apiEndpoint.startsWith('http') 
                ? this.options.apiEndpoint 
                : (this.options.apiEndpoint.startsWith('/') 
                    ? this.options.apiEndpoint 
                    : '../' + this.options.apiEndpoint);
            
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
                if (this.options.autoReload !== false) {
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
            const message = `Có ${changes.length} thay đổi mới: ${change.description}`;
            
            // Tạo notification
            const notification = document.createElement('div');
            notification.className = 'fixed top-4 right-4 bg-blue-500 text-white px-6 py-4 rounded-lg shadow-lg z-50';
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-sync-alt mr-3 animate-spin"></i>
                    <div>
                        <div class="font-semibold">Đồng bộ dữ liệu</div>
                        <div class="text-sm">${message}</div>
                    </div>
                </div>
            `;
            document.body.appendChild(notification);
            
            // Xóa notification sau 5 giây
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
    }
}

// Export để sử dụng
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { AutoSave, RealTimeSync };
}
