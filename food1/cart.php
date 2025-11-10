<?php
require_once 'config.php';
require_once 'functions.php';

$pageTitle = 'Giỏ hàng - Mealzy';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=cart.php');
    exit;
}

$cart = getCart();
$total = 0;

foreach ($cart as $item) {
    $total += $item['total_price'];
}

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-8">
        <i class="fas fa-shopping-cart mr-2"></i> Giỏ hàng
    </h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart)): ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
            <h2 class="text-2xl font-bold text-gray-600 mb-4">Giỏ hàng của bạn đang trống</h2>
            <a href="index.php" class="inline-block bg-[#FF9D00] text-white px-6 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold">
                <i class="fas fa-shopping-bag mr-2"></i> Tiếp tục mua sắm
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Danh sách sản phẩm -->
            <div class="lg:col-span-2 space-y-4">
                <?php foreach ($cart as $item): ?>
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center gap-4">
                            <a href="product.php?id=<?php echo $item['product_id']; ?>">
                                <?php if ($item['image']): ?>
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         class="w-24 h-24 object-cover rounded-lg">
                                <?php else: ?>
                                    <div class="w-24 h-24 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400 text-2xl"></i>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="flex-1">
                                <a href="product.php?id=<?php echo $item['product_id']; ?>" class="text-lg font-semibold hover:text-[#FF9D00]">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </a>
                                <p class="text-gray-600 text-sm mt-1">Giá: <?php echo formatPrice($item['price']); ?></p>
                                <?php if ($item['in_stock'] != 1): ?>
                                    <span class="inline-block bg-red-100 text-red-700 px-2 py-1 rounded text-xs mt-2">
                                        Hết hàng
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-4">
                                <form method="POST" action="cart_action.php" class="flex items-center border border-gray-300 rounded">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)" 
                                            class="px-3 py-1 bg-gray-100 hover:bg-gray-200" <?php echo $item['in_stock'] != 1 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" id="qty_<?php echo $item['id']; ?>" 
                                           name="quantity"
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" onchange="updateCart(<?php echo $item['id']; ?>)"
                                           class="w-16 px-2 py-1 text-center border-0 focus:outline-none"
                                           <?php echo $item['in_stock'] != 1 ? 'disabled' : ''; ?>>
                                    <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)" 
                                            class="px-3 py-1 bg-gray-100 hover:bg-gray-200" <?php echo $item['in_stock'] != 1 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </form>
                                
                                <div class="text-right min-w-[120px]">
                                    <p class="font-bold text-[#FF9D00]"><?php echo formatPrice($item['total_price']); ?></p>
                                </div>
                                
                                <form method="POST" action="cart_action.php" class="inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700 p-2" title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Tóm tắt đơn hàng -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-20">
                    <h2 class="text-xl font-bold mb-4">Tóm tắt đơn hàng</h2>
                    <div class="space-y-2 mb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tạm tính:</span>
                            <span><?php echo formatPrice($total); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Phí vận chuyển:</span>
                            <span class="text-green-600">Miễn phí</span>
                        </div>
                        <div class="border-t border-gray-200 pt-2 mt-2">
                            <div class="flex justify-between">
                                <span class="font-semibold">Tổng cộng:</span>
                                <span class="text-2xl font-bold text-[#FF9D00]"><?php echo formatPrice($total); ?></span>
                            </div>
                        </div>
                    </div>
                    <a href="checkout.php" class="block w-full bg-[#FF9D00] text-white text-center px-4 py-3 rounded-lg hover:bg-[#FF9D00] font-semibold mb-2">
                        <i class="fas fa-credit-card mr-2"></i> Thanh toán
                    </a>
                    <a href="index.php" class="block w-full bg-gray-500 text-white text-center px-4 py-3 rounded-lg hover:bg-gray-600 font-semibold">
                        <i class="fas fa-arrow-left mr-2"></i> Tiếp tục mua sắm
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateQuantity(id, change) {
    const input = document.getElementById('qty_' + id);
    let value = parseInt(input.value) + change;
    if (value < 1) value = 1;
    input.value = value;
    updateCart(id);
}

function updateCart(id) {
    const input = document.getElementById('qty_' + id);
    const form = input.closest('form');
    form.submit();
}
</script>

<?php include 'includes/footer.php'; ?>
