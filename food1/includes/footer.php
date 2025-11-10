    <footer class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 text-white mt-20 border-t-4 border-[#FF9D00]">
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <div>
                    <h3 class="text-2xl font-bold mb-4 bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent">
                        <i class="fas fa-hamburger mr-2 text-[#FF9D00]"></i>Mealzy
                    </h3>
                    <p class="text-gray-300 leading-relaxed">Đồ ăn nhanh chất lượng, giao hàng tận nơi nhanh chóng. Thèm món gì - Đặt ngay món đó!</p>
                </div>
                <div>
                    <h3 class="text-lg font-bold mb-4 text-[#FF9D00]">Thông tin</h3>
                    <ul class="space-y-2 text-gray-300">
                        <li><a href="index.php" class="hover:text-[#FF9D00] transition-colors"><i class="fas fa-home mr-2"></i> Trang chủ</a></li>
                        <li><a href="index.php#products" class="hover:text-[#FF9D00] transition-colors"><i class="fas fa-utensils mr-2"></i> Menu</a></li>
                        <?php if (isLoggedIn()): ?>
                            <li><a href="orders.php" class="hover:text-[#FF9D00] transition-colors"><i class="fas fa-receipt mr-2"></i> Đơn hàng</a></li>
                            <li><a href="profile.php" class="hover:text-[#FF9D00] transition-colors"><i class="fas fa-user mr-2"></i> Thông tin cá nhân</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h3 class="text-lg font-bold mb-4 text-[#FF9D00]">Liên hệ</h3>
                    <ul class="space-y-3 text-gray-300">
                        <li class="flex items-center"><i class="fas fa-phone mr-3 text-[#FF9D00]"></i> 0123 456 789</li>
                        <li class="flex items-center"><i class="fas fa-envelope mr-3 text-[#FF9D00]"></i> info@mealzy.com</li>
                        <li class="flex items-center"><i class="fas fa-map-marker-alt mr-3 text-[#FF9D00]"></i> 123 Đường ABC, Quận XYZ</li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-lg font-bold mb-4 text-[#FF9D00]">Theo dõi chúng tôi</h3>
                    <div class="flex space-x-4 mb-4">
                        <a href="#" class="w-12 h-12 bg-gray-700 hover:bg-gradient-to-r hover:from-blue-600 hover:to-blue-700 rounded-full flex items-center justify-center text-xl transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="#" class="w-12 h-12 bg-gray-700 hover:bg-gradient-to-r hover:from-pink-600 hover:to-purple-600 rounded-full flex items-center justify-center text-xl transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-12 h-12 bg-gray-700 hover:bg-gradient-to-r hover:from-blue-400 hover:to-blue-500 rounded-full flex items-center justify-center text-xl transition-all duration-200 transform hover:scale-110">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                    <p class="text-gray-300 text-sm">Nhận thông tin về khuyến mãi mới nhất!</p>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-8 text-center">
                <p class="text-gray-400">
                    &copy; <?php echo date('Y'); ?> <span class="font-bold text-[#FF9D00]">Mealzy</span>. All rights reserved.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>

