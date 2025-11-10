"""
Module scraper cho hệ thống backup website nhà hàng
"""

from .main_page import MainPageScraper
from .admin_page import AdminPageScraper
from .utils import download_image, calculate_image_hash

__all__ = [
    'MainPageScraper',
    'AdminPageScraper',
    'download_image',
    'calculate_image_hash',
]



