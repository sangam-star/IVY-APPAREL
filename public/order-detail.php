<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Order Details';
requireLogin();

$order_id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();
if (!$order) { header('Location: profile.php?tab=orders'); exit; }

$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="page-banner">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="profile.php?tab=orders">My Orders</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($order['order_number']); ?></li>
            </ol>
        </nav>
        <h1>Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
    </div>
</div>

<section class="section-padding">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Items</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr></thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?>
                                            <?php if ($item['size']): ?><br><small>Size: <?php echo $item['size']; ?></small><?php endif; ?>
                                            <?php if ($item['color']): ?><br><small>Color: <?php echo $item['color']; ?></small><?php endif; ?>
                                        </td>
                                        <td><?php echo formatPrice($item['price']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo formatPrice($item['subtotal']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <hr>
                        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span><?php echo formatPrice($order['subtotal']); ?></span></div>
                        <?php if ($order['discount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success"><span>Discount</span><span>-<?php echo formatPrice($order['discount']); ?></span></div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between mb-2"><span>Total</span><strong><?php echo formatPrice($order['total']); ?></strong></div>
                        <hr>
                        <p class="mb-1"><strong>Payment:</strong> <?php echo getStatusBadge($order['payment_status']); ?></p>
                        <p class="mb-1"><strong>Status:</strong> <?php echo getStatusBadge($order['order_status']); ?></p>
                        <p class="mb-1"><strong>Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                        <hr>
                        <h6>Shipping Address</h6>
                        <p class="small mb-0"><?php echo htmlspecialchars($order['shipping_name']); ?><br>
                        <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                        <?php echo htmlspecialchars($order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip']); ?></p>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body">
                        <h6>Order Timeline</h6>
                        <ul class="timeline">
                            <li class="timeline-item <?php echo $order['order_status'] !== 'cancelled' ? 'completed' : ''; ?>">
                                <span>Placed</span><small><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></small>
                            </li>
                            <li class="timeline-item <?php echo in_array($order['order_status'], ['confirmed','processing','shipped','delivered']) ? 'completed' : ''; ?>">
                                <span>Confirmed</span>
                            </li>
                            <li class="timeline-item <?php echo in_array($order['order_status'], ['shipped','delivered']) ? 'completed' : ''; ?>">
                                <span>Shipped</span>
                            </li>
                            <li class="timeline-item <?php echo $order['order_status'] === 'delivered' ? 'completed' : ''; ?>">
                                <span>Delivered</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
include_once __DIR__ . '/../app/views/footer.php';
?>
