<?php
require_once __DIR__ . '/../app/config/database.php';
requireBuyer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['coupon_code'] ?? '');
    $subtotal = (float)($_POST['subtotal'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active' AND (expiry_date IS NULL OR expiry_date >= CURDATE())");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        $_SESSION['error'] = 'Invalid or expired coupon';
    } elseif ($subtotal < $coupon['min_order']) {
        $_SESSION['error'] = 'Minimum order amount is ' . formatPrice($coupon['min_order']);
    } elseif ($coupon['max_uses'] && $coupon['used_count'] >= $coupon['max_uses']) {
        $_SESSION['error'] = 'Coupon usage limit reached';
    } else {
        $discount = $coupon['type'] === 'percentage' ? ($subtotal * $coupon['value'] / 100) : $coupon['value'];
        if ($discount > $subtotal) $discount = $subtotal;
        $_SESSION['coupon'] = ['id' => $coupon['id'], 'code' => $coupon['code'], 'discount' => $discount];
        $_SESSION['success'] = 'Coupon applied! You saved ' . formatPrice($discount);
    }
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
exit;
