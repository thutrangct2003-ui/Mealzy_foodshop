<?php
require_once 'config.php';
require_once 'functions.php';

$id = $_GET['id'] ?? 0;
$product = getProduct($id);

if (!$product) {
    header('Location: index.php');
    exit;
}

$pageTitle = $product['name'] . ' - Mealzy';

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <a href="index.php" class="text-gray-600 hover:text-[#FF9D00] mb-4 inline-block">
        <i class="fas fa-arrow-left mr-2"></i> Quay lại
    </a>
    
    <div class="bg-white rounded-lg shadow-md p-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Hình ảnh -->
            <div>
                <div class="mb-4">
                    <img src="<?php echo htmlspecialchars($product['image'] ?: 'https://via.placeholder.com/600x400'); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="w-full h-96 object-cover rounded-lg">
                </div>
            </div>
            
            <!-- Thông tin sản phẩm -->
            <div>
                <?php if ($product['in_stock'] != 1): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        Sản phẩm hiện đang hết hàng
                    </div>
                <?php endif; ?>
                
                <h1 class="text-3xl font-bold mb-4"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <?php if ($product['category_name']): ?>
                    <span class="inline-block bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm mb-4">
                        <?php echo htmlspecialchars($product['category_name']); ?>
                    </span>
                <?php endif; ?>
                
                <div class="mb-4">
                    <span class="text-4xl font-bold text-[#FF9D00]">
                        <?php echo formatPrice($product['price']); ?>
                    </span>
                </div>
                
                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-2">Mô tả:</h3>
                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($product['description'] ?? 'Chưa có mô tả')); ?></p>
                </div>
                
                <?php if (isLoggedIn() && $product['in_stock'] == 1): ?>
                    <form method="POST" action="cart_action.php" class="flex items-center gap-4">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <div class="flex items-center border border-gray-300 rounded">
                            <button type="button" onclick="changeQuantity(-1)" class="px-4 py-2 bg-gray-100 hover:bg-gray-200">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" name="quantity" id="quantity" value="1" min="1" 
                                   class="w-20 px-4 py-2 text-center border-0 focus:outline-none">
                            <button type="button" onclick="changeQuantity(1)" class="px-4 py-2 bg-gray-100 hover:bg-gray-200">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <button type="submit" class="flex-1 bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                            <i class="fas fa-cart-plus mr-2"></i> Thêm vào giỏ hàng
                        </button>
                    </form>
                <?php elseif (!isLoggedIn()): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                        Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng
                    </div>
                    <a href="login.php" class="inline-block bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                        <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập ngay
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function changeQuantity(change) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value) + change;
    if (value < 1) value = 1;
    input.value = value;
}
</script>

<?php include 'includes/footer.php'; ?>
