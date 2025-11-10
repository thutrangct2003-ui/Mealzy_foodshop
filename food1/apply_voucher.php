<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
    exit;
}

$code = strtoupper(trim($_POST['code'] ?? ''));

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã voucher']);
    exit;
}

$db = getDB();

// Lấy giỏ hàng để tính tổng tiền
$cart = getCart();
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['total_price'];
}

// Kiểm tra voucher
$stmt = $db->prepare("SELECT * FROM vouchers WHERE code = ? AND is_active = 1");
$stmt->execute([$code]);
$voucher = $stmt->fetch();

if (!$voucher) {
    echo json_encode(['success' => false, 'message' => 'Mã voucher không hợp lệ hoặc đã bị tắt']);
    exit;
}

// Kiểm tra hết hạn
if ($voucher['expiry_date'] && strtotime($voucher['expiry_date']) < time()) {
    echo json_encode(['success' => false, 'message' => 'Voucher đã hết hạn']);
    exit;
}

// Kiểm tra đơn hàng tối thiểu
if ($voucher['min_order'] > 0 && $subtotal < $voucher['min_order']) {
    echo json_encode([
        'success' => false, 
        'message' => 'Đơn hàng phải đạt tối thiểu ' . formatPrice($voucher['min_order']) . ' để sử dụng voucher này'
    ]);
    exit;
}

// Tính giảm giá
$discount = 0;
if ($voucher['discount_type'] === 'percent') {
    $discount = ($subtotal * $voucher['discount_value']) / 100;
} else {
    $discount = $voucher['discount_value'];
}

// Đảm bảo giảm giá không vượt quá tổng tiền
if ($discount > $subtotal) {
    $discount = $subtotal;
}

$final_total = max(0, $subtotal - $discount);

// Lưu voucher vào session
$_SESSION['voucher_id'] = $voucher['id'];
$_SESSION['voucher_code'] = $voucher['code'];
$_SESSION['voucher_discount'] = $discount;

echo json_encode([
    'success' => true,
    'message' => 'Áp dụng voucher thành công!',
    'voucher' => [
        'code' => $voucher['code'],
        'discount_type' => $voucher['discount_type'],
        'discount_value' => $voucher['discount_value'],
        'discount' => $discount,
    ],
    'pricing' => [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $final_total
    ]
]);
?>

