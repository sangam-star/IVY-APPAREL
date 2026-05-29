<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Checkout';
requireBuyer();

$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}

$coupon_discount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon_discount = $_SESSION['coupon']['discount'];
}

$shipping_fee = ($subtotal - $coupon_discount) >= ($settings['free_shipping_min'] ?? 50) ? 0 : ($settings['shipping_fee'] ?? 5);
$total = $subtotal - $coupon_discount + $shipping_fee;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $shipping_name = $_POST['shipping_name'] ?? $user['name'];
    $shipping_phone = $_POST['shipping_phone'] ?? $user['phone'];
    $shipping_address = $_POST['shipping_address'] ?? $user['address'];
    $shipping_city = $_POST['shipping_city'] ?? $user['city'];
    $shipping_state = $_POST['shipping_state'] ?? $user['state'];

    $payment_method = in_array($_POST['payment_method'] ?? '', ['cod', 'esewa']) ? $_POST['payment_method'] : 'cod';
    $notes = $_POST['notes'] ?? '';

    $order_number = generateOrderNumber();
    $coupon_id = isset($_SESSION['coupon']) ? $_SESSION['coupon']['id'] : null;
    $coupon_code = isset($_SESSION['coupon']) ? $_SESSION['coupon']['code'] : null;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, subtotal, discount, shipping_cost, tax, total, coupon_id, coupon_code, payment_method, payment_status, order_status, shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $order_number, $subtotal, $coupon_discount, $shipping_fee, 0.00, $total, $coupon_id, $coupon_code, $payment_method, $shipping_name, $shipping_phone, $shipping_address, $shipping_city, $shipping_state, $notes]);
        $order_id = $pdo->lastInsertId();

        foreach ($cart_items as $item) {
            $price = $item['sale_price'] ?: $item['price'];
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, size, color, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['product_id'], $item['name'], $price, $item['quantity'], $item['size'], $item['color'], $price * $item['quantity']]);

            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$_SESSION['user_id']]);

        if ($coupon_id) {
            $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")->execute([$coupon_id]);
        }

        $pdo->commit();

        unset($_SESSION['coupon']);

        if ($payment_method === 'esewa') {
            header('Location: esewa-payment.php?order_id=' . $order_id);
            exit;
        }

        $_SESSION['success'] = 'Order placed successfully! Order number: ' . $order_number;
        header('Location: profile.php?tab=orders');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Order failed: ' . $e->getMessage();
    }
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>cart.php">Cart</a></li>
                <li class="breadcrumb-item active">Checkout</li>
            </ol>
        </nav>
        <h1>Checkout</h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <form method="POST">
            <input type="hidden" name="place_order" value="1">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Shipping Information</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="shipping_name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="shipping_phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address</label>
                                    <textarea name="shipping_address" class="form-control" rows="2" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">City</label>
                                    <input type="text" name="shipping_city" class="form-control" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State</label>
                                    <input type="text" name="shipping_state" class="form-control" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Order Notes (Optional)</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="Special instructions..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card mt-4">
                        <div class="card-body">
                            <h5 class="card-title">Payment Method</h5>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                                <label class="form-check-label fw-bold" for="cod">
                                    <i class="bi bi-cash text-success me-2"></i>Cash on Delivery
                                    <span class="d-block text-muted small fw-normal">Pay when you receive</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="esewa" value="esewa">
                                <label class="form-check-label fw-bold" for="esewa">
                                    <i class="bi bi-credit-card text-primary me-2"></i>eSewa
                                    <span class="d-block text-muted small fw-normal">Pay via eSewa wallet</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Order Summary</h5>
                            <hr>
                            <?php foreach ($cart_items as $item):
                                $price = $item['sale_price'] ?: $item['price'];
                            ?>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                                <span><?php echo formatPrice($price * $item['quantity']); ?></span>
                            </div>
                            <?php endforeach; ?>
                            <hr>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal</span>
                                <span><?php echo formatPrice($subtotal); ?></span>
                            </div>
                            <?php if ($coupon_discount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Discount</span>
                                <span>-<?php echo formatPrice($coupon_discount); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping</span>
                                <span><?php echo $shipping_fee > 0 ? formatPrice($shipping_fee) : 'Free'; ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>Total</strong>
                                <strong class="text-primary fs-5"><?php echo formatPrice($total); ?></strong>
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg">Place Order</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
