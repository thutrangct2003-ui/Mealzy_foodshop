"""
Hệ thống tự động backup website nhà hàng
Chạy script này để bắt đầu quá trình backup tự động
"""

import os
import sys
import time
import logging
import schedule
from datetime import datetime
from typing import List, Dict

# Thêm thư mục hiện tại vào path để import modules
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import config
from database import Database
from scraper.main_page import MainPageScraper
from scraper.admin_page import AdminPageScraper


# Cấu hình logging
def setup_logging():
    """Cấu hình logging"""
    log_dir = os.path.dirname(config.BACKUP_CONFIG["log_path"])
    if log_dir and not os.path.exists(log_dir):
        os.makedirs(log_dir, exist_ok=True)
    
    logging.basicConfig(
        level=logging.INFO,
        format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
        handlers=[
            logging.FileHandler(config.BACKUP_CONFIG["log_path"], encoding='utf-8'),
            logging.StreamHandler(sys.stdout)
        ]
    )


logger = logging.getLogger(__name__)


class BackupSystem:
    """Lớp quản lý hệ thống backup"""
    
    def __init__(self):
        """Khởi tạo hệ thống backup"""
        self.db = Database(config.BACKUP_CONFIG["database_path"])
        self.main_scraper = None
        self.admin_scraper = None
    
    def run_backup(self):
        """Chạy quá trình backup một lần"""
        logger.info("=" * 80)
        logger.info("BẮT ĐẦU QUÁ TRÌNH BACKUP")
        logger.info("=" * 80)
        
        try:
            # 1. Backup menu items từ trang chính
            self._backup_menu_items()
            
            # 2. Backup visitor count
            self._backup_visitor_count()
            
            # 3. Backup admin actions
            self._backup_admin_actions()
            
            logger.info("=" * 80)
            logger.info("HOÀN THÀNH QUÁ TRÌNH BACKUP")
            logger.info("=" * 80)
            
        except Exception as e:
            logger.error(f"Lỗi trong quá trình backup: {e}", exc_info=True)
    
    def _backup_menu_items(self):
        """Backup menu items từ trang chính"""
        logger.info("Bắt đầu backup menu items...")
        
        scraper = None
        try:
            # Khởi tạo scraper cho trang chính
            scraper = MainPageScraper(
                config.MAIN_URL,
                config.BACKUP_CONFIG["images_path"]
            )
            self.main_scraper = scraper
            
            # Scrape menu items
            current_items = scraper.scrape_menu_items()
            
            if not current_items:
                logger.warning("Không tìm thấy món ăn nào")
                return
            
            logger.info(f"Tìm thấy {len(current_items)} món ăn trên website")
            
            # Phát hiện thay đổi
            added_items, updated_items, deleted_items = self.db.detect_changes(current_items)
            
            logger.info(f"Phát hiện: {len(added_items)} món mới, {len(updated_items)} món cập nhật, {len(deleted_items)} món đã xóa")
            
            # Log các món mới được thêm
            for item in added_items:
                self.db.save_admin_action(
                    action="add",
                    item_name=item["name"],
                    details=f"Đã thêm món mới: {item['name']} - Giá: {item['price']}"
                )
            
            # Log các món đã xóa
            for item in deleted_items:
                self.db.save_admin_action(
                    action="delete",
                    item_name=item["name"],
                    details=f"Đã xóa món: {item['name']}"
                )
            
            # Lưu các món ăn vào database
            saved_count = 0
            for item in current_items:
                success = self.db.save_menu_item(
                    name=item["name"],
                    price=item["price"],
                    desc=item["desc"],
                    image_hash=item["image_hash"],
                    image_path=item["image_path"]
                )
                if success:
                    saved_count += 1
            
            logger.info(f"Đã lưu {saved_count}/{len(current_items)} món ăn vào database")
            
        except Exception as e:
            logger.error(f"Lỗi khi backup menu items: {e}", exc_info=True)
        finally:
            # Đóng scraper sau khi hoàn thành
            if scraper:
                try:
                    scraper.close()
                except:
                    pass
    
    def _backup_visitor_count(self):
        """Backup visitor count"""
        logger.info("Bắt đầu backup visitor count...")
        
        try:
            if not self.main_scraper:
                with MainPageScraper(
                    config.MAIN_URL,
                    config.BACKUP_CONFIG["images_path"]
                ) as scraper:
                    self.main_scraper = scraper
                    visitor_count = scraper.get_visitor_count()
            else:
                visitor_count = self.main_scraper.get_visitor_count()
            
            if visitor_count is not None:
                self.db.save_visitor_count(visitor_count)
                logger.info(f"Đã lưu visitor count: {visitor_count}")
            else:
                logger.info("Không tìm thấy visitor counter trên trang")
                
        except Exception as e:
            logger.error(f"Lỗi khi backup visitor count: {e}", exc_info=True)
    
    def _backup_admin_actions(self):
        """Backup admin actions"""
        logger.info("Bắt đầu backup admin actions...")
        
        scraper = None
        try:
            # Khởi tạo scraper cho trang admin
            scraper = AdminPageScraper(
                config.ADMIN_URL,
                config.ADMIN_CREDENTIALS
            )
            self.admin_scraper = scraper
            
            # Đăng nhập
            if scraper.login():
                # Scrape admin actions
                actions = scraper.scrape_admin_actions()
                logger.info(f"Tìm thấy {len(actions)} admin actions")
                # Các actions sẽ được xử lý thông qua detect_changes trong _backup_menu_items
            else:
                logger.warning("Không thể đăng nhập vào trang admin")
            
            # Đóng scraper sau khi hoàn thành
            if scraper:
                scraper.close()
                    
        except Exception as e:
            logger.error(f"Lỗi khi backup admin actions: {e}", exc_info=True)
            if scraper:
                try:
                    scraper.close()
                except:
                    pass
    
    def start_scheduled_backup(self):
        """Bắt đầu backup tự động theo lịch"""
        logger.info("Khởi động hệ thống backup tự động...")
        logger.info(f"Kiểm tra mỗi {config.BACKUP_CONFIG['check_interval']} giây")
        
        # Chạy backup ngay lần đầu
        self.run_backup()
        
        # Lên lịch chạy backup định kỳ
        schedule.every(config.BACKUP_CONFIG["check_interval"]).seconds.do(self.run_backup)
        
        # Chạy vòng lặp vô hạn
        try:
            while True:
                schedule.run_pending()
                time.sleep(1)
        except KeyboardInterrupt:
            logger.info("Dừng hệ thống backup...")
        except Exception as e:
            logger.error(f"Lỗi trong vòng lặp backup: {e}", exc_info=True)


def main():
    """Hàm main"""
    # Cấu hình logging
    setup_logging()
    
    logger.info("=" * 80)
    logger.info("HỆ THỐNG TỰ ĐỘNG BACKUP WEBSITE NHÀ HÀNG")
    logger.info("=" * 80)
    logger.info(f"Main URL: {config.MAIN_URL}")
    logger.info(f"Admin URL: {config.ADMIN_URL}")
    logger.info(f"Database: {config.BACKUP_CONFIG['database_path']}")
    logger.info(f"Images Path: {config.BACKUP_CONFIG['images_path']}")
    logger.info(f"Check Interval: {config.BACKUP_CONFIG['check_interval']} giây")
    logger.info("=" * 80)
    
    # Khởi tạo và chạy hệ thống backup
    backup_system = BackupSystem()
    
    # Chạy backup một lần hoặc chạy theo lịch
    if len(sys.argv) > 1 and sys.argv[1] == "--once":
        # Chạy một lần rồi thoát
        backup_system.run_backup()
    else:
        # Chạy theo lịch
        backup_system.start_scheduled_backup()


if __name__ == "__main__":
    main()

