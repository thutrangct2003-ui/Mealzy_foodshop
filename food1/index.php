<?php
require_once 'config.php';
require_once 'functions.php';

$pageTitle = 'Trang chủ - Mealzy';
$category_id = $_GET['category_id'] ?? $_GET['danh_muc_id'] ?? null;  // Hỗ trợ cả 2 tên parameter
$search = $_GET['search'] ?? null;
$products = getProducts($category_id, $search);
$categories = getCategories();

include 'includes/header.php';
?>

<!-- Hero Section với hình nền đồ ăn -->
<div class="relative min-h-[600px] mb-12 overflow-hidden">
    <!-- Hình nền -->
    <div class="absolute inset-0 bg-cover bg-center" 
         style="background-image: url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80');">
        <!-- Overlay gradient -->
        <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/60 to-black/40"></div>
    </div>
    
    <!-- Nội dung Hero -->
    <div class="relative z-10 container mx-auto px-4 py-20 flex items-center justify-center min-h-[600px]">
        <div class="max-w-2xl text-white text-center">
            <h1 class="text-6xl md:text-7xl font-bold mb-6 leading-tight">
                <span class="bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent">
                    Mealzy
                </span>
            </h1>
            <p class="text-2xl md:text-3xl mb-4 font-light">
                Thèm món gì - Đặt ngay món đó!
            </p>
            <p class="text-lg md:text-xl mb-8 text-gray-200">
                Đồ ăn nhanh chất lượng, giao hàng tận nơi nhanh chóng
            </p>
            <div class="flex flex-wrap gap-4 justify-center">
                <?php if (isLoggedIn()): ?>
                    <a href="#products" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-8 py-4 rounded-lg text-lg font-semibold shadow-xl transform hover:scale-105 transition-all duration-200">
                        <i class="fas fa-utensils mr-2"></i> Đặt hàng ngay
                    </a>
                <?php else: ?>
                    <a href="register.php" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-8 py-4 rounded-lg text-lg font-semibold shadow-xl transform hover:scale-105 transition-all duration-200">
                        <i class="fas fa-user-plus mr-2"></i> Đăng ký ngay
                    </a>
                    <a href="login.php" class="bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white px-8 py-4 rounded-lg text-lg font-semibold border-2 border-white/50 transition-all duration-200">
                        <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Pattern overlay -->
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 40px 40px;"></div>
</div>

<!-- Giới thiệu về Mealzy -->
<section class="bg-gradient-to-br from-gray-50 to-white py-16 mb-12">
    <div class="container mx-auto px-4">
        <div class="max-w-6xl mx-auto">
            <!-- Tiêu đề -->
            <div class="text-center mb-12">
                <h2 class="text-4xl md:text-5xl font-bold mb-4 bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent">
                    <i class="fas fa-info-circle mr-3"></i> Về Mealzy
                </h2>
                <p class="text-gray-600 text-lg max-w-2xl mx-auto">
                    Hệ thống giao đồ ăn nhanh hàng đầu, mang đến trải nghiệm ẩm thực tuyệt vời cho bạn
                </p>
            </div>

            <!-- Nội dung giới thiệu -->
            <div class="grid md:grid-cols-2 gap-12 items-center mb-12">
                <!-- Văn bản giới thiệu -->
                <div class="space-y-6">
                    <div class="bg-white rounded-2xl shadow-lg p-8 border border-gray-100">
                        <h3 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-utensils text-[#FF9D00] mr-3"></i>
                            Chúng tôi là ai?
                        </h3>
                        <p class="text-gray-700 leading-relaxed mb-4">
                            <strong>Mealzy</strong> là hệ thống giao đồ ăn nhanh hiện đại, được xây dựng với mục tiêu mang đến cho khách hàng những món ăn chất lượng cao, đa dạng và giao hàng nhanh chóng tận nơi.
                        </p>
                        <p class="text-gray-700 leading-relaxed">
                            Với phương châm <strong>"Thèm món gì - Đặt ngay món đó!"</strong>, chúng tôi cam kết cung cấp dịch vụ tốt nhất, từ việc lựa chọn nguyên liệu tươi ngon đến quy trình chế biến và giao hàng chuyên nghiệp.
                        </p>
                    </div>
                </div>

                <!-- Ưu điểm nổi bật -->
                <div class="space-y-4">
                    <div class="bg-gradient-to-br from-[#FF9D00] to-red-500 rounded-2xl shadow-xl p-8 text-white">
                        <h3 class="text-2xl font-bold mb-6 flex items-center">
                            <i class="fas fa-star mr-3"></i>
                            Tại sao chọn Mealzy?
                        </h3>
                        <ul class="space-y-4">
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-2xl mr-4 mt-1 flex-shrink-0"></i>
                                <div>
                                    <strong class="text-lg">Đa dạng món ăn</strong>
                                    <p class="text-white/90 text-sm mt-1">Hàng trăm món ăn từ đồ uống, cơm, bún phở đến combo tiện lợi</p>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-2xl mr-4 mt-1 flex-shrink-0"></i>
                                <div>
                                    <strong class="text-lg">Giao hàng nhanh</strong>
                                    <p class="text-white/90 text-sm mt-1">Đặt hàng và nhận món trong thời gian ngắn nhất có thể</p>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-2xl mr-4 mt-1 flex-shrink-0"></i>
                                <div>
                                    <strong class="text-lg">Chất lượng đảm bảo</strong>
                                    <p class="text-white/90 text-sm mt-1">Nguyên liệu tươi ngon, chế biến vệ sinh an toàn</p>
                                </div>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-2xl mr-4 mt-1 flex-shrink-0"></i>
                                <div>
                                    <strong class="text-lg">Giá cả hợp lý</strong>
                                    <p class="text-white/90 text-sm mt-1">Nhiều ưu đãi, voucher hấp dẫn cho khách hàng</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Thống kê / Số liệu -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mt-12">
                <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100 hover:shadow-xl transition-shadow">
                    <div class="inline-block bg-gradient-to-br from-[#FF9D00] to-[#FF9D00]/80 p-4 rounded-full mb-4">
                        <i class="fas fa-utensils text-3xl text-white"></i>
                    </div>
                    <h4 class="text-3xl font-bold text-gray-800 mb-2">100+</h4>
                    <p class="text-gray-600">Món ăn đa dạng</p>
                </div>
                <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100 hover:shadow-xl transition-shadow">
                    <div class="inline-block bg-gradient-to-br from-green-500 to-green-600 p-4 rounded-full mb-4">
                        <i class="fas fa-shipping-fast text-3xl text-white"></i>
                    </div>
                    <h4 class="text-3xl font-bold text-gray-800 mb-2">30'</h4>
                    <p class="text-gray-600">Giao hàng nhanh</p>
                </div>
                <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100 hover:shadow-xl transition-shadow">
                    <div class="inline-block bg-gradient-to-br from-blue-500 to-blue-600 p-4 rounded-full mb-4">
                        <i class="fas fa-users text-3xl text-white"></i>
                    </div>
                    <h4 class="text-3xl font-bold text-gray-800 mb-2">1000+</h4>
                    <p class="text-gray-600">Khách hàng tin dùng</p>
                </div>
                <div class="bg-white rounded-xl shadow-lg p-6 text-center border border-gray-100 hover:shadow-xl transition-shadow">
                    <div class="inline-block bg-gradient-to-br from-red-500 to-red-600 p-4 rounded-full mb-4">
                        <i class="fas fa-heart text-3xl text-white"></i>
                    </div>
                    <h4 class="text-3xl font-bold text-gray-800 mb-2">98%</h4>
                    <p class="text-gray-600">Hài lòng khách hàng</p>
                </div>
            </div>

            <!-- Cam kết -->
            <div class="mt-12 bg-gradient-to-r from-gray-800 to-gray-900 rounded-2xl shadow-2xl p-8 md:p-12 text-white">
                <div class="max-w-4xl mx-auto text-center">
                    <h3 class="text-3xl md:text-4xl font-bold mb-6">
                        <i class="fas fa-handshake mr-3 text-[#FF9D00]"></i>
                        Cam kết của chúng tôi
                    </h3>
                    <p class="text-xl text-gray-200 leading-relaxed mb-6">
                        Mealzy cam kết mang đến cho bạn trải nghiệm ẩm thực tuyệt vời nhất với chất lượng món ăn cao, dịch vụ chuyên nghiệp và sự hài lòng của khách hàng là ưu tiên hàng đầu của chúng tôi.
                    </p>
                    <div class="flex flex-wrap justify-center gap-4 mt-8">
                        <span class="bg-white/10 backdrop-blur-sm px-6 py-3 rounded-full border border-white/20">
                            <i class="fas fa-shield-alt mr-2 text-[#FF9D00]"></i> An toàn vệ sinh
                        </span>
                        <span class="bg-white/10 backdrop-blur-sm px-6 py-3 rounded-full border border-white/20">
                            <i class="fas fa-clock mr-2 text-[#FF9D00]"></i> Giao hàng đúng giờ
                        </span>
                        <span class="bg-white/10 backdrop-blur-sm px-6 py-3 rounded-full border border-white/20">
                            <i class="fas fa-smile mr-2 text-[#FF9D00]"></i> Dịch vụ tận tâm
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container mx-auto px-4 py-8">

    <!-- Tìm kiếm và lọc -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-12 border border-gray-100">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Tìm kiếm món ăn..." 
                       value="<?php echo htmlspecialchars($search ?? ''); ?>"
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
            </div>
            <div class="md:w-64">
                <select name="category_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#FF9D00]">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($category_id == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-6 py-2 bg-gradient-to-r from-[#FF9D00] to-red-500 text-white rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                <i class="fas fa-search mr-2"></i> Tìm kiếm
            </button>
            <?php if ($category_id || $search): ?>
                <a href="index.php" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                    <i class="fas fa-times mr-2"></i> Xóa bộ lọc
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Danh sách sản phẩm -->
    <div class="mb-8" id="products">
        <div class="text-center mb-12">
            <h2 class="text-4xl md:text-5xl font-bold mb-4 bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent">
                <i class="fas fa-utensils mr-3"></i> Menu của chúng tôi
            </h2>
            <p class="text-gray-600 text-lg">Khám phá những món ăn ngon miệng và hấp dẫn</p>
        </div>
        <?php if (empty($products)): ?>
            <div class="bg-white rounded-2xl shadow-xl p-12 text-center border border-gray-100">
                <div class="inline-block bg-gradient-to-br from-gray-100 to-gray-200 p-8 rounded-full mb-6">
                    <i class="fas fa-search text-6xl text-gray-400"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-700 mb-2">Không tìm thấy sản phẩm nào</h3>
                <p class="text-gray-500 text-lg mb-6">Hãy thử tìm kiếm với từ khóa khác hoặc chọn danh mục khác</p>
                <a href="index.php" class="inline-block bg-gradient-to-r from-[#FF9D00] to-red-500 text-white px-6 py-3 rounded-lg hover:from-[#FF9D00] hover:to-red-600 font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                    <i class="fas fa-home mr-2"></i> Về trang chủ
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 border border-gray-100">
                        <a href="product.php?id=<?php echo $product['id']; ?>">
                            <div class="relative h-48 bg-gradient-to-br from-gray-200 to-gray-300 overflow-hidden group">
                                <?php if ($product['image']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                                        <i class="fas fa-image text-4xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                <?php if ($product['in_stock'] != 1): ?>
                                    <div class="absolute top-2 right-2 bg-red-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                        <i class="fas fa-times-circle mr-1"></i> Hết hàng
                                    </div>
                                <?php else: ?>
                                    <div class="absolute top-2 left-2 bg-green-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                        <i class="fas fa-check-circle mr-1"></i> Còn hàng
                                    </div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="p-5">
                            <a href="product.php?id=<?php echo $product['id']; ?>">
                                <h3 class="text-xl font-bold mb-3 hover:text-[#FF9D00] transition-colors">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h3>
                            </a>
                            <?php if ($product['category_name']): ?>
                                <span class="inline-block text-xs text-white bg-gradient-to-r from-[#FF9D00] to-[#FF9D00] px-3 py-1 rounded-full font-semibold mb-3 shadow-md">
                                    <i class="fas fa-tag mr-1"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                                </span>
                            <?php endif; ?>
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2 min-h-[40px]">
                                <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)); ?>
                                <?php if (strlen($product['description'] ?? '') > 100) echo '...'; ?>
                            </p>
                            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                                <div>
                                    <span class="text-2xl font-bold bg-gradient-to-r from-[#FF9D00] to-red-500 bg-clip-text text-transparent">
                                        <?php echo formatPrice($product['price']); ?>
                                    </span>
                                </div>
                                <?php if (isLoggedIn() && $product['in_stock'] == 1): ?>
                                    <form method="POST" action="cart_action.php" class="inline">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="bg-gradient-to-r from-[#FF9D00] to-red-500 hover:from-[#FF9D00] hover:to-red-600 text-white px-5 py-2.5 rounded-lg font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                                            <i class="fas fa-cart-plus mr-2"></i> Thêm vào giỏ
                                        </button>
                                    </form>
                                <?php elseif (!isLoggedIn()): ?>
                                    <a href="login.php" class="bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white px-5 py-2.5 rounded-lg font-semibold shadow-lg transform hover:scale-105 transition-all duration-200">
                                        <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Real-time Sync Script -->
<script src="js/realtime_sync.js"></script>

<?php include 'includes/footer.php'; ?>

