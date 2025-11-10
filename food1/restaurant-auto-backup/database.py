"""
Module quản lý database SQLite cho hệ thống backup
"""

import sqlite3
import os
import hashlib
from datetime import datetime
from typing import Optional, List, Dict, Tuple
import logging

logger = logging.getLogger(__name__)


class Database:
    """Lớp quản lý database SQLite"""
    
    def __init__(self, db_path: str):
        """
        Khởi tạo kết nối database
        
        Args:
            db_path: Đường dẫn đến file database SQLite
        """
        self.db_path = db_path
        self._ensure_db_directory()
        self._init_database()
    
    def _ensure_db_directory(self):
        """Đảm bảo thư mục chứa database tồn tại"""
        db_dir = os.path.dirname(self.db_path)
        if db_dir and not os.path.exists(db_dir):
            os.makedirs(db_dir, exist_ok=True)
            logger.info(f"Đã tạo thư mục: {db_dir}")
    
    def _init_database(self):
        """Khởi tạo database và các bảng nếu chưa tồn tại"""
        conn = sqlite3.connect(self.db_path)
        cursor = conn.cursor()
        
        # Tạo bảng menu_items
        cursor.execute("""
            CREATE TABLE IF NOT EXISTS menu_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price TEXT NOT NULL,
                desc TEXT,
                image_hash TEXT,
                image_path TEXT,
                item_hash TEXT UNIQUE NOT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        """)
        
        # Tạo bảng visitor_logs
        cursor.execute("""
            CREATE TABLE IF NOT EXISTS visitor_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                count INTEGER NOT NULL,
                timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        """)
        
        # Tạo bảng admin_actions
        cursor.execute("""
            CREATE TABLE IF NOT EXISTS admin_actions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                item_name TEXT,
                timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
                details TEXT
            )
        """)
        
        # Tạo index để tăng tốc truy vấn
        cursor.execute("""
            CREATE INDEX IF NOT EXISTS idx_menu_items_hash 
            ON menu_items(item_hash)
        """)
        
        cursor.execute("""
            CREATE INDEX IF NOT EXISTS idx_visitor_logs_timestamp 
            ON visitor_logs(timestamp)
        """)
        
        cursor.execute("""
            CREATE INDEX IF NOT EXISTS idx_admin_actions_timestamp 
            ON admin_actions(timestamp)
        """)
        
        conn.commit()
        conn.close()
        logger.info(f"Database đã được khởi tạo: {self.db_path}")
    
    def get_connection(self) -> sqlite3.Connection:
        """Lấy kết nối database"""
        return sqlite3.connect(self.db_path)
    
    def calculate_item_hash(self, name: str, price: str, desc: str) -> str:
        """
        Tính MD5 hash cho món ăn
        
        Args:
            name: Tên món ăn
            price: Giá món ăn
            desc: Mô tả món ăn
            
        Returns:
            MD5 hash string
        """
        content = f"{name}{price}{desc or ''}"
        return hashlib.md5(content.encode('utf-8')).hexdigest()
    
    def save_menu_item(self, name: str, price: str, desc: str, 
                      image_hash: str, image_path: str) -> bool:
        """
        Lưu thông tin món ăn vào database
        
        Args:
            name: Tên món ăn
            price: Giá món ăn
            desc: Mô tả món ăn
            image_hash: Hash của hình ảnh
            image_path: Đường dẫn đến hình ảnh
            
        Returns:
            True nếu thành công, False nếu thất bại
        """
        try:
            item_hash = self.calculate_item_hash(name, price, desc)
            conn = self.get_connection()
            cursor = conn.cursor()
            
            # Kiểm tra xem món ăn đã tồn tại chưa
            cursor.execute(
                "SELECT id, item_hash FROM menu_items WHERE item_hash = ?",
                (item_hash,)
            )
            existing = cursor.fetchone()
            
            if existing:
                # Cập nhật thông tin món ăn
                cursor.execute("""
                    UPDATE menu_items 
                    SET name = ?, price = ?, desc = ?, 
                        image_hash = ?, image_path = ?, 
                        updated_at = CURRENT_TIMESTAMP
                    WHERE item_hash = ?
                """, (name, price, desc, image_hash, image_path, item_hash))
                logger.info(f"Đã cập nhật món ăn: {name}")
            else:
                # Thêm món ăn mới
                cursor.execute("""
                    INSERT INTO menu_items 
                    (name, price, desc, image_hash, image_path, item_hash)
                    VALUES (?, ?, ?, ?, ?, ?)
                """, (name, price, desc, image_hash, image_path, item_hash))
                logger.info(f"Đã thêm món ăn mới: {name}")
            
            conn.commit()
            conn.close()
            return True
            
        except Exception as e:
            logger.error(f"Lỗi khi lưu món ăn: {e}")
            return False
    
    def get_menu_item_by_hash(self, item_hash: str) -> Optional[Dict]:
        """
        Lấy thông tin món ăn theo hash
        
        Args:
            item_hash: Hash của món ăn
            
        Returns:
            Dictionary chứa thông tin món ăn hoặc None
        """
        try:
            conn = self.get_connection()
            cursor = conn.cursor()
            cursor.execute(
                "SELECT * FROM menu_items WHERE item_hash = ?",
                (item_hash,)
            )
            row = cursor.fetchone()
            conn.close()
            
            if row:
                return {
                    "id": row[0],
                    "name": row[1],
                    "price": row[2],
                    "desc": row[3],
                    "image_hash": row[4],
                    "image_path": row[5],
                    "item_hash": row[6],
                    "updated_at": row[7],
                    "created_at": row[8],
                }
            return None
            
        except Exception as e:
            logger.error(f"Lỗi khi lấy món ăn: {e}")
            return None
    
    def save_visitor_count(self, count: int) -> bool:
        """
        Lưu lượt truy cập khách hàng
        
        Args:
            count: Số lượt truy cập
            
        Returns:
            True nếu thành công
        """
        try:
            conn = self.get_connection()
            cursor = conn.cursor()
            cursor.execute(
                "INSERT INTO visitor_logs (count) VALUES (?)",
                (count,)
            )
            conn.commit()
            conn.close()
            logger.info(f"Đã lưu visitor count: {count}")
            return True
            
        except Exception as e:
            logger.error(f"Lỗi khi lưu visitor count: {e}")
            return False
    
    def save_admin_action(self, action: str, item_name: str = None, 
                         details: str = None) -> bool:
        """
        Lưu hành động admin
        
        Args:
            action: Hành động (add, edit, delete)
            item_name: Tên món ăn
            details: Chi tiết bổ sung
            
        Returns:
            True nếu thành công
        """
        try:
            conn = self.get_connection()
            cursor = conn.cursor()
            cursor.execute("""
                INSERT INTO admin_actions (action, item_name, details)
                VALUES (?, ?, ?)
            """, (action, item_name, details))
            conn.commit()
            conn.close()
            logger.info(f"Đã lưu admin action: {action} - {item_name}")
            return True
            
        except Exception as e:
            logger.error(f"Lỗi khi lưu admin action: {e}")
            return False
    
    def get_all_menu_items(self) -> List[Dict]:
        """
        Lấy tất cả món ăn từ database
        
        Returns:
            List các dictionary chứa thông tin món ăn
        """
        try:
            conn = self.get_connection()
            cursor = conn.cursor()
            cursor.execute("SELECT * FROM menu_items ORDER BY updated_at DESC")
            rows = cursor.fetchall()
            conn.close()
            
            items = []
            for row in rows:
                items.append({
                    "id": row[0],
                    "name": row[1],
                    "price": row[2],
                    "desc": row[3],
                    "image_hash": row[4],
                    "image_path": row[5],
                    "item_hash": row[6],
                    "updated_at": row[7],
                    "created_at": row[8],
                })
            return items
            
        except Exception as e:
            logger.error(f"Lỗi khi lấy danh sách món ăn: {e}")
            return []
    
    def detect_changes(self, current_items: List[Dict]) -> Tuple[List[Dict], List[Dict], List[Dict]]:
        """
        Phát hiện thay đổi (thêm/sửa/xóa) món ăn
        
        Args:
            current_items: Danh sách món ăn hiện tại từ website (có key "hash")
            
        Returns:
            Tuple (added_items, updated_items, deleted_items)
        """
        try:
            # Lấy tất cả món ăn từ database
            db_items = self.get_all_menu_items()
            db_hashes = {item["item_hash"]: item for item in db_items}
            current_hashes = {item["hash"]: item for item in current_items}
            
            # Tìm món ăn mới (có trong current nhưng không có trong db)
            added_items = [
                item for hash_val, item in current_hashes.items()
                if hash_val not in db_hashes
            ]
            
            # Tìm món ăn đã cập nhật
            # (Nếu hash thay đổi, đó là món mới. Nếu hash giống nhưng thông tin khác, đó là cập nhật)
            # Vì hash = MD5(name + price + desc), nếu hash giống thì thông tin giống
            # Vậy chỉ cần kiểm tra món mới và món đã xóa
            updated_items = []  # Hash thay đổi = món mới, không phải update
            
            # Tìm món ăn đã xóa (có trong db nhưng không có trong current)
            deleted_items = [
                db_item for hash_val, db_item in db_hashes.items()
                if hash_val not in current_hashes
            ]
            
            return added_items, updated_items, deleted_items
            
        except Exception as e:
            logger.error(f"Lỗi khi phát hiện thay đổi: {e}", exc_info=True)
            return [], [], []

