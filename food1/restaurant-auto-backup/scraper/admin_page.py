"""
Scraper cho trang admin của website nhà hàng
"""

import os
import sys
import logging
import time
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException, NoSuchElementException
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from webdriver_manager.chrome import ChromeDriverManager
from typing import List, Dict, Optional

# Thêm thư mục cha vào path để import config
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

import config

logger = logging.getLogger(__name__)


class AdminPageScraper:
    """Lớp scraper cho trang admin"""
    
    def __init__(self, admin_url: str, credentials: Dict[str, str]):
        """
        Khởi tạo scraper
        
        Args:
            admin_url: URL trang admin
            credentials: Dictionary chứa username và password
        """
        self.admin_url = admin_url
        self.credentials = credentials
        self.driver = None
        self.is_logged_in = False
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
            
            logger.info("Đã khởi tạo Chrome WebDriver cho admin")
            
        except Exception as e:
            logger.error(f"Lỗi khi khởi tạo WebDriver: {e}")
            raise
    
    def login(self) -> bool:
        """
        Đăng nhập vào trang admin
        
        Returns:
            True nếu đăng nhập thành công, False nếu thất bại
        """
        try:
            logger.info(f"Đang truy cập trang đăng nhập: {self.admin_url}/login.php")
            login_url = f"{self.admin_url}/login.php"
            self.driver.get(login_url)
            
            # Đợi trang load
            time.sleep(2)
            
            # Tìm và điền username
            username_selectors = [
                config.SELECTORS["login_user"],
                "#username",
                "input[name='username']",
                "input[type='text']",
            ]
            
            username_elem = None
            for selector in username_selectors:
                try:
                    username_elem = WebDriverWait(self.driver, 10).until(
                        EC.presence_of_element_located((By.CSS_SELECTOR, selector))
                    )
                    break
                except TimeoutException:
                    continue
            
            if not username_elem:
                logger.error("Không tìm thấy ô nhập username")
                return False
            
            username_elem.clear()
            username_elem.send_keys(self.credentials["username"])
            
            # Tìm và điền password
            password_selectors = [
                config.SELECTORS["login_pass"],
                "#password",
                "input[name='password']",
                "input[type='password']",
            ]
            
            password_elem = None
            for selector in password_selectors:
                try:
                    password_elem = self.driver.find_element(By.CSS_SELECTOR, selector)
                    break
                except NoSuchElementException:
                    continue
            
            if not password_elem:
                logger.error("Không tìm thấy ô nhập password")
                return False
            
            password_elem.clear()
            password_elem.send_keys(self.credentials["password"])
            
            # Tìm và click nút đăng nhập
            login_btn_selectors = [
                config.SELECTORS["login_btn"],
                "button[type='submit']",
                "input[type='submit']",
                "button",
            ]
            
            login_btn = None
            for selector in login_btn_selectors:
                try:
                    login_btn = self.driver.find_element(By.CSS_SELECTOR, selector)
                    if login_btn.is_displayed():
                        break
                except NoSuchElementException:
                    continue
            
            if not login_btn:
                logger.error("Không tìm thấy nút đăng nhập")
                return False
            
            # Click nút đăng nhập
            login_btn.click()
            
            # Đợi đăng nhập xong (chờ redirect hoặc thay đổi URL)
            time.sleep(3)
            
            # Kiểm tra xem đã đăng nhập thành công chưa
            current_url = self.driver.current_url
            if "login.php" not in current_url:
                self.is_logged_in = True
                logger.info("Đăng nhập thành công")
                return True
            else:
                # Kiểm tra xem có thông báo lỗi không
                try:
                    error_elem = self.driver.find_element(By.CSS_SELECTOR, ".bg-red-100, .error, .alert-danger")
                    error_msg = error_elem.text
                    logger.error(f"Đăng nhập thất bại: {error_msg}")
                except NoSuchElementException:
                    logger.error("Đăng nhập thất bại: Không xác định được lỗi")
                return False
                
        except TimeoutException:
            logger.error("Timeout khi đăng nhập")
            return False
        except Exception as e:
            logger.error(f"Lỗi khi đăng nhập: {e}")
            return False
    
    def scrape_admin_actions(self) -> List[Dict]:
        """
        Scrape các hành động admin (thêm/sửa/xóa món ăn)
        
        Returns:
            List các dictionary chứa thông tin hành động admin
        """
        actions = []
        
        if not self.is_logged_in:
            logger.warning("Chưa đăng nhập, không thể scrape admin actions")
            return actions
        
        try:
            # Truy cập trang quản lý sản phẩm
            products_url = f"{self.admin_url}/products.php"
            logger.info(f"Đang truy cập trang quản lý sản phẩm: {products_url}")
            self.driver.get(products_url)
            
            # Đợi trang load
            time.sleep(3)
            
            # Tìm bảng sản phẩm
            table_selectors = [
                "table tbody tr",
                config.SELECTORS["admin_products_table"],
                "tbody tr",
            ]
            
            rows = []
            for selector in table_selectors:
                try:
                    rows = self.driver.find_elements(By.CSS_SELECTOR, selector)
                    if rows:
                        logger.info(f"Tìm thấy {len(rows)} hàng trong bảng")
                        break
                except NoSuchElementException:
                    continue
            
            # Kiểm tra các nút thêm/sửa/xóa để phát hiện thay đổi
            # (Có thể cần cải thiện logic này dựa trên cấu trúc thực tế của trang admin)
            
            # Tạm thời, chúng ta sẽ log các hành động dựa trên việc so sánh với database
            # Logic chi tiết sẽ được xử lý trong main.py
            
        except Exception as e:
            logger.error(f"Lỗi khi scrape admin actions: {e}")
        
        return actions
    
    def close(self):
        """Đóng browser"""
        if self.driver:
            try:
                self.driver.quit()
                logger.info("Đã đóng browser admin")
            except Exception as e:
                logger.error(f"Lỗi khi đóng browser: {e}")
    
    def __enter__(self):
        """Context manager entry"""
        return self
    
    def __exit__(self, exc_type, exc_val, exc_tb):
        """Context manager exit"""
        self.close()

