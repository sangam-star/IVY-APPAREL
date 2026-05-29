<?php
require_once __DIR__ . '/../app/config/database.php';

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    || ($_POST['action'] ?? '') === 'ajax_add'
    || ($_POST['ajax'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    if (!isLoggedIn()) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        header('Location: login.php');
        exit;
    }

    if ($is_ajax) {
        $token = $_POST['csrf_token'] ?? '';
        if (!validateCSRFToken($token)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh the page.']);
            exit;
        }
    } else {
        requireCSRF();
    }

    $product_id = (int)$_POST['product_id'];
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    $size = $_POST['size'] ?? '';
    $color = $_POST['color'] ?? '';

    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
        $_SESSION['error'] = 'Product not found';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size = ? AND color = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id, $size, $color]);
    $existing = $stmt->fetch();

    if ($quantity > $product['stock']) {
        $msg = 'Not enough stock. Only ' . $product['stock'] . ' available.';
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }
        $_SESSION['error'] = $msg;
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
        exit;
    }

    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$quantity, $existing['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $quantity, $size, $color]);
    }

    if ($is_ajax) {
        $count_stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
        $count_stmt->execute([$_SESSION['user_id']]);
        $cart_count = (int)$count_stmt->fetchColumn();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'cart_count' => $cart_count]);
        exit;
    }

    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
    exit;
}

if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['coupon']);
    header('Location: cart.php');
    exit;
}

if (isset($_GET['remove'])) {
    requireBuyer();
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['remove'], $_SESSION['user_id']]);
    header('Location: cart.php');
    exit;
}

if (isset($_GET['update']) && isset($_GET['qty'])) {
    requireBuyer();
    $qty = max(1, (int)$_GET['qty']);
    $stmt = $pdo->prepare("SELECT c.quantity, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?");
    $stmt->execute([(int)$_GET['update'], $_SESSION['user_id']]);
    $cart_item = $stmt->fetch();
    if ($cart_item) {
        $qty = min($qty, $cart_item['stock']);
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$qty, (int)$_GET['update'], $_SESSION['user_id']]);
    }
    header('Location: cart.php');
    exit;
}

$page_title = 'Cart';

requireBuyer();

$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.sale_price, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

$subtotal = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}

$coupon_discount = 0;
$applied_coupon = '';
if (isset($_SESSION['coupon'])) {
    $applied_coupon = $_SESSION['coupon']['code'];
    $coupon_discount = $_SESSION['coupon']['discount'];
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item active">Cart</li>
            </ol>
        </nav>
        <h1>Shopping Cart</h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <?php if (empty($cart_items)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart" style="font-size: 4rem;"></i>
            <h4 class="mt-3">Your cart is empty</h4>
            <p>Looks like you haven't added anything yet</p>
            <a href="<?php echo SITE_URL; ?>shop.php" class="btn btn-dark">Continue Shopping</a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item):
                                $price = $item['sale_price'] ?: $item['price'];
                                $item_subtotal = $price * $item['quantity'];
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?php echo UPLOADS_URL; ?>products/<?php echo getProductImage($item['product_id']); ?>" alt="" style="width: 80px; height: 80px; object-fit: cover;" class="rounded">
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            <?php if ($item['size']): ?><small class="text-muted">Size: <?php echo $item['size']; ?></small><br><?php endif; ?>
                                            <?php if ($item['color']): ?><small class="text-muted">Color: <?php echo $item['color']; ?></small><?php endif; ?>
                                            <?php if ($item['quantity'] > $item['stock']): ?>
                                            <br><small class="text-danger">Only <?php echo $item['stock']; ?> in stock</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo formatPrice($price); ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <a href="?update=<?php echo $item['id']; ?>&qty=<?php echo max(1, $item['quantity'] - 1); ?>" class="btn btn-sm btn-outline-secondary">-</a>
                                        <span class="fw-bold"><?php echo $item['quantity']; ?></span>
                                        <a href="?update=<?php echo $item['id']; ?>&qty=<?php echo min($item['stock'], $item['quantity'] + 1); ?>" class="btn btn-sm btn-outline-secondary">+</a>
                                    </div>
                                </td>
                                <td class="fw-bold"><?php echo formatPrice($item_subtotal); ?></td>
                                <td><a href="?remove=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="cart-summary card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span><?php echo formatPrice($subtotal); ?></span>
                        </div>
                        <?php if ($coupon_discount > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Discount (<?php echo $applied_coupon; ?>)</span>
                            <span>-<?php echo formatPrice($coupon_discount); ?></span>
                        </div>
                        <div class="mb-3">
                            <a href="?remove_coupon=1" class="text-danger small">Remove coupon</a>
                        </div>
                        <?php endif; ?>
                        <?php
                        $shipping = $subtotal - $coupon_discount >= ($settings['free_shipping_min'] ?? 50) ? 0 : ($settings['shipping_fee'] ?? 5);
                        ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span><?php echo $shipping > 0 ? formatPrice($shipping) : 'Free'; ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total</strong>
                            <strong class="text-primary"><?php echo formatPrice($subtotal - $coupon_discount + $shipping); ?></strong>
                        </div>
                        <a href="<?php echo SITE_URL; ?>checkout.php" class="btn btn-dark w-100 mb-3">Proceed to Checkout</a>
                        <form method="POST" action="<?php echo SITE_URL; ?>apply-coupon.php" class="d-flex gap-2">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="subtotal" value="<?php echo $subtotal; ?>">
                            <input type="text" name="coupon_code" class="form-control form-control-sm" placeholder="Coupon code">
                            <button type="submit" class="btn btn-outline-dark btn-sm">Apply</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
