"""
Scraper cho trang chính (main page) của website nhà hàng
"""

import os
import sys
import logging
import time
import hashlib
from urllib.parse import urlparse
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoSuchElementException
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from webdriver_manager.chrome import ChromeDriverManager
from typing import List, Dict, Optional

# Thêm thư mục cha vào path để import config và database
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from .utils import download_image, calculate_image_hash, clean_text, extract_price
import config

logger = logging.getLogger(__name__)


class MainPageScraper:
    """Lớp scraper cho trang chính"""
    
    def __init__(self, base_url: str, images_path: str):
        """
        Khởi tạo scraper
        
        Args:
            base_url: URL cơ sở của website
            images_path: Đường dẫn thư mục lưu hình ảnh
        """
        self.base_url = base_url
        self.images_path = images_path
        self.driver = None
        self._init_driver()
    
    def _init_driver(self):
        """Khởi tạo Selenium WebDriver"""
        try:
            chrome_options = Options()
            
            if config.SELENIUM_CONFIG["headless"]:
                chrome_options.add_argument("--headless")
                chrome_options.add_argument("--no-sandbox")
                chrome_options.add_argument("--disable-dev-shm-usage")
            
            chrome_options.add_argument(f"--window-size={config.SELENIUM_CONFIG['window_size'][0]},{config.SELENIUM_CONFIG['window_size'][1]}")
            chrome_options.add_argument(f"user-agent={config.USER_AGENT}")
            chrome_options.add_argument("--disable-blink-features=AutomationControlled")
            chrome_options.add_experimental_option("excludeSwitches", ["enable-logging"])
            chrome_options.add_experimental_option('useAutomationExtension', False)
            
            service = Service(ChromeDriverManager().install())
            self.driver = webdriver.Chrome(service=service, options=chrome_options)
            self.driver.set_page_load_timeout(config.SELENIUM_CONFIG["page_load_timeout"])
            self.driver.implicitly_wait(config.SELENIUM_CONFIG["implicit_wait"])
            
            logger.info("Đã khởi tạo Chrome WebDriver")
            
        except Exception as e:
            logger.error(f"Lỗi khi khởi tạo WebDriver: {e}")
            raise
    
    def scrape_menu_items(self) -> List[Dict]:
        """
        Scrape danh sách món ăn từ trang chính
        
        Returns:
            List các dictionary chứa thông tin món ăn
        """
        items = []
        
        try:
            logger.info(f"Đang truy cập trang chính: {self.base_url}")
            self.driver.get(self.base_url)
            
            # Đợi trang load xong
            time.sleep(3)
            
            # Tìm tất cả các menu items
            menu_item_selectors = [
                config.SELECTORS["menu_items"],
                ".grid > div",  # Fallback selector
                "div.bg-white.rounded-xl",  # Alternative selector
            ]
            
            menu_elements = []
            for selector in menu_item_selectors:
                try:
                    menu_elements = self.driver.find_elements(By.CSS_SELECTOR, selector)
                    if menu_elements:
                        logger.info(f"Tìm thấy {len(menu_elements)} món ăn với selector: {selector}")
                        break
                except NoSuchElementException:
                    continue
            
            if not menu_elements:
                logger.warning("Không tìm thấy món ăn nào trên trang")
                return items
            
            # Scrape thông tin từng món ăn
            for idx, element in enumerate(menu_elements):
                try:
                    item = self._scrape_menu_item(element, idx)
                    if item:
                        items.append(item)
                except Exception as e:
                    logger.error(f"Lỗi khi scrape món ăn thứ {idx}: {e}")
                    continue
            
            logger.info(f"Đã scrape thành công {len(items)} món ăn")
            
        except TimeoutException:
            logger.error("Timeout khi tải trang chính")
        except Exception as e:
            logger.error(f"Lỗi khi scrape trang chính: {e}")
        
        return items
    
    def _scrape_menu_item(self, element, index: int) -> Optional[Dict]:
        """
        Scrape thông tin một món ăn
        
        Args:
            element: WebElement chứa thông tin món ăn
            index: Chỉ số món ăn
            
        Returns:
            Dictionary chứa thông tin món ăn hoặc None
        """
        try:
            # Tên món ăn
            name = ""
            name_selectors = [
                config.SELECTORS["item_name"],
                "h3",
                "h3.text-xl",
                ".text-xl.font-bold",
            ]
            for selector in name_selectors:
                try:
                    name_elem = element.find_element(By.CSS_SELECTOR, selector)
                    name = clean_text(name_elem.text)
                    if name:
                        break
                except NoSuchElementException:
                    continue
            
            if not name:
                logger.warning(f"Món ăn thứ {index}: Không tìm thấy tên")
                return None
            
            # Giá món ăn
            price = "0"
            price_selectors = [
                config.SELECTORS["item_price"],
                ".text-2xl.font-bold",
                "[class*='text-2xl']",
            ]
            for selector in price_selectors:
                try:
                    price_elem = element.find_element(By.CSS_SELECTOR, selector)
                    price_text = clean_text(price_elem.text)
                    price = extract_price(price_text)
                    if price and price != "0":
                        break
                except NoSuchElementException:
                    continue
            
            # Mô tả món ăn
            desc = ""
            desc_selectors = [
                config.SELECTORS["item_desc"],
                "p.text-gray-600",
                "p.text-sm",
                "p",
            ]
            for selector in desc_selectors:
                try:
                    desc_elem = element.find_element(By.CSS_SELECTOR, selector)
                    desc = clean_text(desc_elem.text)
                    if desc and len(desc) > 10:  # Chỉ lấy mô tả có độ dài hợp lý
                        break
                except NoSuchElementException:
                    continue
            
            # Hình ảnh món ăn
            image_url = ""
            image_hash = ""
            image_path = ""
            image_selectors = [
                config.SELECTORS["item_image"],
                "img",
                "img.object-cover",
            ]
            for selector in image_selectors:
                try:
                    img_elem = element.find_element(By.CSS_SELECTOR, selector)
                    image_url = img_elem.get_attribute("src")
                    if image_url:
                        break
                except NoSuchElementException:
                    continue
            
            # Tải và lưu hình ảnh
            if image_url:
                try:
                    # Tạo tên file từ hash của URL và tên món ăn
                    url_hash = hashlib.md5(image_url.encode()).hexdigest()
                    file_extension = os.path.splitext(urlparse(image_url).path)[1] or ".jpg"
                    image_filename = f"{url_hash}{file_extension}"
                    image_path = os.path.join(self.images_path, image_filename)
                    
                    # Tải hình ảnh
                    if download_image(image_url, image_path, self.base_url):
                        # Tính hash của hình ảnh đã tải
                        image_hash = calculate_image_hash(image_path) or url_hash
                        # Cập nhật tên file với hash thực tế
                        if image_hash != url_hash:
                            new_image_filename = f"{image_hash}{file_extension}"
                            new_image_path = os.path.join(self.images_path, new_image_filename)
                            if os.path.exists(image_path):
                                if not os.path.exists(new_image_path):
                                    os.rename(image_path, new_image_path)
                                else:
                                    os.remove(image_path)
                                image_path = new_image_path
                    else:
                        image_path = ""
                        image_hash = url_hash
                        
                except Exception as e:
                    logger.error(f"Lỗi khi xử lý hình ảnh cho {name}: {e}")
                    image_hash = hashlib.md5(image_url.encode()).hexdigest() if image_url else ""
            
            # Tính hash cho món ăn (MD5 của name + price + desc)
            content = f"{name}{price}{desc or ''}"
            item_hash = hashlib.md5(content.encode('utf-8')).hexdigest()
            
            return {
                "name": name,
                "price": price,
                "desc": desc,
                "image_url": image_url,
                "image_hash": image_hash,
                "image_path": image_path,
                "hash": item_hash,
            }
            
        except Exception as e:
            logger.error(f"Lỗi khi scrape món ăn: {e}")
            return None
    
    def get_visitor_count(self) -> Optional[int]:
        """
        Lấy số lượt truy cập khách hàng (nếu có)
        
        Returns:
            Số lượt truy cập hoặc None
        """
        try:
            visitor_selector = config.SELECTORS["visitor_count"]
            visitor_elem = self.driver.find_element(By.CSS_SELECTOR, visitor_selector)
            count_text = clean_text(visitor_elem.text)
            
            # Trích xuất số từ text
            import re
            numbers = re.findall(r'\d+', count_text)
            if numbers:
                return int(numbers[0])
            
            return None
            
        except NoSuchElementException:
            logger.debug("Không tìm thấy visitor counter")
            return None
        except Exception as e:
            logger.error(f"Lỗi khi lấy visitor count: {e}")
            return None
    
    def close(self):
        """Đóng browser"""
        if self.driver:
            try:
                self.driver.quit()
                logger.info("Đã đóng browser")
            except Exception as e:
                logger.error(f"Lỗi khi đóng browser: {e}")
    
    def __enter__(self):
        """Context manager entry"""
        return self
    
    def __exit__(self, exc_type, exc_val, exc_tb):
        """Context manager exit"""
        self.close()

