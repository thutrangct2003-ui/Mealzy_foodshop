<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$action = $_POST['action'] ?? '';
$product_id = $_POST['product_id'] ?? $_POST['mon_an_id'] ?? 0;  // Hỗ trợ cả 2 field
$quantity = intval($_POST['quantity'] ?? $_POST['so_luong'] ?? 1);

$db = getDB();

if ($action === 'add') {
    // Lấy thông tin sản phẩm
    $product = getProduct($product_id);
    if (!$product || $product['in_stock'] != 1) {
        $_SESSION['error'] = 'Sản phẩm không tồn tại hoặc đã hết hàng';
        header('Location: index.php');
        exit;
    }
    
    // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
    $stmt = $db->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    $cartItem = $stmt->fetch();
    
    if ($cartItem) {
        // Cập nhật số lượng
        $newQuantity = $cartItem['quantity'] + $quantity;
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$newQuantity, $cartItem['id']]);
    } else {
        // Thêm mới
        $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
    }
    
    $_SESSION['success'] = 'Đã thêm sản phẩm vào giỏ hàng';
    header('Location: ' . ($_POST['redirect'] ?? 'cart.php'));
    exit;
}

if ($action === 'update') {
    $id = $_POST['id'] ?? 0;
    $quantity = max(1, intval($quantity));
    
    // Lấy thông tin giỏ hàng và sản phẩm
    $stmt = $db->prepare("SELECT c.*, p.in_stock, p.price 
                         FROM cart c 
                         JOIN products p ON c.product_id = p.id 
                         WHERE c.id = ? AND c.user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    $cartItem = $stmt->fetch();
    
    if ($cartItem && $cartItem['in_stock'] == 1) {
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$quantity, $id]);
    }
    
    header('Location: cart.php');
    exit;
}

if ($action === 'delete') {
    $id = $_POST['id'] ?? 0;
    
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    
    $_SESSION['success'] = 'Đã xóa sản phẩm khỏi giỏ hàng';
    header('Location: cart.php');
    exit;
}

header('Location: cart.php');
exit;
?>
