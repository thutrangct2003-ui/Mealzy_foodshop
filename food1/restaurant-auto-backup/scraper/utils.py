"""
Các utility functions cho scraper
"""

import os
import hashlib
import requests
import logging
from urllib.parse import urlparse, urljoin
from typing import Optional

logger = logging.getLogger(__name__)


def calculate_image_hash(image_path: str) -> Optional[str]:
    """
    Tính MD5 hash của hình ảnh
    
    Args:
        image_path: Đường dẫn đến file hình ảnh
        
    Returns:
        MD5 hash string hoặc None nếu lỗi
    """
    try:
        if not os.path.exists(image_path):
            return None
        
        with open(image_path, 'rb') as f:
            image_data = f.read()
            return hashlib.md5(image_data).hexdigest()
            
    except Exception as e:
        logger.error(f"Lỗi khi tính hash hình ảnh: {e}")
        return None


def download_image(image_url: str, save_path: str, 
                  base_url: str = None) -> bool:
    """
    Tải hình ảnh từ URL và lưu vào đường dẫn cụ thể
    
    Args:
        image_url: URL của hình ảnh
        save_path: Đường dẫn để lưu hình ảnh
        base_url: URL cơ sở để xử lý relative URL
        
    Returns:
        True nếu thành công, False nếu thất bại
    """
    try:
        # Xử lý relative URL
        if not image_url.startswith('http'):
            if base_url:
                image_url = urljoin(base_url, image_url)
            else:
                logger.error(f"Không thể xử lý relative URL: {image_url}")
                return False
        
        # Đảm bảo thư mục tồn tại
        save_dir = os.path.dirname(save_path)
        if save_dir and not os.path.exists(save_dir):
            os.makedirs(save_dir, exist_ok=True)
        
        # Tải hình ảnh
        response = requests.get(image_url, timeout=30, stream=True)
        response.raise_for_status()
        
        # Lưu hình ảnh
        with open(save_path, 'wb') as f:
            for chunk in response.iter_content(chunk_size=8192):
                f.write(chunk)
        
        logger.info(f"Đã tải hình ảnh: {image_url} -> {save_path}")
        return True
        
    except Exception as e:
        logger.error(f"Lỗi khi tải hình ảnh {image_url}: {e}")
        return False


def clean_text(text: str) -> str:
    """
    Làm sạch text (loại bỏ whitespace thừa)
    
    Args:
        text: Text cần làm sạch
        
    Returns:
        Text đã làm sạch
    """
    if not text:
        return ""
    return " ".join(text.split())


def extract_price(price_text: str) -> str:
    """
    Trích xuất giá từ text (loại bỏ ký tự không cần thiết)
    
    Args:
        price_text: Text chứa giá
        
    Returns:
        Giá đã làm sạch
    """
    if not price_text:
        return "0"
    
    # Loại bỏ các ký tự không phải số và dấu chấm, phẩy
    import re
    # Giữ lại số, dấu chấm, phẩy
    cleaned = re.sub(r'[^\d.,]', '', price_text)
    # Thay thế dấu phẩy bằng dấu chấm (để chuẩn hóa)
    cleaned = cleaned.replace(',', '.')
    return cleaned if cleaned else "0"



