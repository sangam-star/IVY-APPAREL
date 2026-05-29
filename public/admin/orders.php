<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Orders';

$ORDER_TRANSITIONS = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['processing', 'cancelled'],
    'processing' => ['shipped', 'cancelled'],
    'shipped' => ['delivered', 'cancelled'],
    'delivered' => ['cancelled'],
    'cancelled' => [],
];

$PAYMENT_STATUSES = ['pending', 'paid', 'failed'];

if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    $field = $_GET['field'] ?? '';
    $value = $_GET['value'] ?? '';
    $allowed_fields = ['order_status', 'payment_status'];

    if (in_array($field, $allowed_fields) && $value) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if (!$order) {
            $_SESSION['error'] = 'Order not found';
            header('Location: orders.php');
            exit;
        }

        $valid = false;

        if ($field === 'order_status') {
            $allowed = $ORDER_TRANSITIONS[$order['order_status']] ?? [];
            if (in_array($value, $allowed)) {
                $valid = true;
            }
        } elseif ($field === 'payment_status') {
            $allowed = $order['payment_method'] === 'cod' ? ['pending'] : $PAYMENT_STATUSES;
            if (in_array($value, $allowed)) {
                $valid = true;
            }
        }

        if ($valid) {
            $pdo->prepare("UPDATE orders SET $field = ? WHERE id = ?")->execute([$value, $order_id]);
            logAdminActivity("Updated order $field to $value", 'order', $order_id);

            if ($field === 'payment_status' && $value === 'paid') {
                $pdo->prepare("UPDATE orders SET order_status = 'confirmed' WHERE id = ? AND order_status = 'pending'")->execute([$order_id]);
            }

            if ($field === 'payment_status' && $value === 'failed') {
                $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ? AND order_status != 'cancelled'")->execute([$order_id]);
            }

            if ($field === 'order_status' && $value === 'delivered' && $order['payment_method'] === 'cod') {
                $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_status IN ('pending', '')")->execute([$order_id]);
            }

            if ($field === 'order_status') {
                createNotification('order', "Order #$order_id status: $value", "Order status updated to $value", "orders.php?view=$order_id");
            }

            $_SESSION['success'] = 'Order status updated';
        } else {
            $_SESSION['error'] = 'Invalid status transition';
        }
    }
    header('Location: orders.php?view=' . $order_id);
    exit;
}

if (isset($_GET['delete'])) {
    $del = $pdo->prepare("SELECT order_number FROM orders WHERE id = ?");
    $del->execute([(int)$_GET['delete']]);
    $del_order = $del->fetchColumn();
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([(int)$_GET['delete']]);
    logAdminActivity("Deleted order", 'order', (int)$_GET['delete'], "Order #$del_order");
    $_SESSION['success'] = 'Order deleted';
    header('Location: orders.php');
    exit;
}

$status_filter = $_GET['status'] ?? '';
$payment_filter = $_GET['payment'] ?? '';

$where = '';
$params = [];
if ($status_filter) {
    $where .= " AND o.order_status = ?";
    $params[] = $status_filter;
}
if ($payment_filter) {
    $where .= " AND o.payment_status = ?";
    $params[] = $payment_filter;
}

$orders = $pdo->prepare("SELECT o.*, u.name as user_name, u.email FROM orders o JOIN users u ON o.user_id = u.id $where ORDER BY o.created_at DESC");
$orders->execute($params);
$orders = $orders->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<?php if (isset($_GET['view'])): 
    $stmt = $pdo->prepare("SELECT o.*, u.name as user_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([(int)$_GET['view']]);
    $order = $stmt->fetch();
    if (!$order) { header('Location: orders.php'); exit; }
    $items = $pdo->prepare("SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $items->execute([$order['id']]);
    $order_items = $items->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0">Order #<?php echo htmlspecialchars($order['order_number']); ?></h5>
    <div>
        <a href="orders.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        <a href="orders.php?delete=<?php echo $order['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this order?')"><i class="bi bi-trash"></i> Delete</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Ordered Products (<?php echo count($order_items); ?>)</h5>
                <span class="badge bg-<?php echo $order['payment_method'] === 'esewa' ? 'success' : 'secondary'; ?>">
                    <?php echo strtoupper($order['payment_method']); ?>
                    <?php if ($order['esewa_txn_id']): ?> | TXN: <?php echo htmlspecialchars($order['esewa_txn_id']); ?><?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th style="width:60px;">#</th>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Size</th>
                                <th>Color</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                    <?php if ($item['slug']): ?>
                                    <br><small><a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $item['slug']; ?>" target="_blank" class="text-decoration-none">View Product →</a></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatPrice($item['price']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo $item['size'] ?: '-'; ?></td>
                                <td><?php echo $item['color'] ?: '-'; ?></td>
                                <td class="text-end fw-bold"><?php echo formatPrice($item['subtotal']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="6" class="text-end">Subtotal:</td>
                                <td class="text-end"><?php echo formatPrice($order['subtotal']); ?></td>
                            </tr>
                            <?php if ($order['discount'] > 0): ?>
                            <tr>
                                <td colspan="6" class="text-end text-success">Discount (<?php echo htmlspecialchars($order['coupon_code'] ?? ''); ?>):</td>
                                <td class="text-end text-success">-<?php echo formatPrice($order['discount']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-dark">
                                <td colspan="6" class="text-end fw-bold">Total:</td>
                                <td class="text-end fw-bold"><?php echo formatPrice($order['total']); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Order Management</h5></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Order Status</label>
                    <div class="d-flex gap-1 flex-wrap">
                        <?php
                        $next_states = $ORDER_TRANSITIONS[$order['order_status']] ?? [];
                        $all_states = ['pending','confirmed','processing','shipped','delivered','cancelled'];
                        ?>
                        <?php foreach ($all_states as $s):
                            $is_current = $order['order_status'] === $s;
                            $is_valid = in_array($s, $next_states);
                        ?>
                            <?php if ($is_current || $is_valid): ?>
                            <a href="orders.php?action=update_status&id=<?php echo $order['id']; ?>&field=order_status&value=<?php echo $s; ?>" class="btn btn-sm <?php echo $is_current ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                                <?php echo ucfirst($s); ?>
                            </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Payment Status</label>
                    <div class="d-flex gap-1 flex-wrap">
                        <?php
                        $pay_statuses = $order['payment_method'] === 'cod' ? ['pending'] : $PAYMENT_STATUSES;
                        ?>
                        <?php foreach ($pay_statuses as $s): ?>
                        <a href="orders.php?action=update_status&id=<?php echo $order['id']; ?>&field=payment_status&value=<?php echo $s; ?>" class="btn btn-sm <?php echo $order['payment_status'] === $s ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                            <?php echo ucfirst($s); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <hr>

                <h6>Payment Info</h6>
                <table class="table table-sm small">
                    <tr><td>Method</td><td><strong><?php echo strtoupper($order['payment_method']); ?></strong></td></tr>
                    <?php if ($order['esewa_txn_id']): ?>
                    <tr><td>eSewa TXN</td><td><code><?php echo htmlspecialchars($order['esewa_txn_id']); ?></code></td></tr>
                    <tr><td>eSewa Status</td><td><?php echo getStatusBadge($order['esewa_status'] ?? 'pending'); ?></td></tr>
                    <?php endif; ?>
                </table>

                <hr>

                <h6>Shipping Address</h6>
                <p class="small mb-1"><?php echo htmlspecialchars($order['shipping_name']); ?><br>
                <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                <?php echo htmlspecialchars($order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip']); ?><br>
                Phone: <?php echo htmlspecialchars($order['shipping_phone'] ?? 'N/A'); ?></p>

                <hr>

                <h6>Customer</h6>
                <p class="small mb-0"><?php echo htmlspecialchars($order['user_name']); ?><br>
                <?php echo htmlspecialchars($order['email']); ?></p>

                <hr>

                <h6>Order Timeline</h6>
                <ul class="timeline">
                    <li class="timeline-item <?php echo $order['order_status'] !== 'cancelled' ? 'completed' : ''; ?>">
                        <span>Placed</span><small><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></small>
                    </li>
                    <li class="timeline-item <?php echo in_array($order['order_status'], ['confirmed','processing','shipped','delivered']) ? 'completed' : ''; ?>">
                        <span>Confirmed</span>
                    </li>
                    <li class="timeline-item <?php echo in_array($order['order_status'], ['processing','shipped','delivered']) ? 'completed' : ''; ?>">
                        <span>Processing</span>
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

<style>
.timeline { list-style: none; padding: 0; position: relative; }
.timeline::before { content: ''; position: absolute; left: 8px; top: 0; bottom: 0; width: 2px; background: #eee; }
.timeline-item { padding-left: 30px; position: relative; margin-bottom: 16px; }
.timeline-item::before { content: ''; position: absolute; left: 2px; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #eee; border: 2px solid #fff; }
.timeline-item.completed::before { background: #198754; }
.timeline-item span { display: block; font-weight: 600; font-size: 0.9rem; }
.timeline-item small { color: #999; font-size: 0.75rem; }
</style>

<?php else: ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0">All Orders</h5>
    <div class="d-flex gap-2">
        <a href="orders.php" class="btn btn-sm <?php echo !$status_filter && !$payment_filter ? 'btn-dark' : 'btn-outline-secondary'; ?>">All</a>
        <a href="orders.php?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">Pending</a>
        <a href="orders.php?status=shipped" class="btn btn-sm <?php echo $status_filter === 'shipped' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">Shipped</a>
        <a href="orders.php?status=delivered" class="btn btn-sm <?php echo $status_filter === 'delivered' ? 'btn-success' : 'btn-outline-success'; ?>">Delivered</a>
        <a href="orders.php?payment=paid" class="btn btn-sm <?php echo $payment_filter === 'paid' ? 'btn-success' : 'btn-outline-success'; ?>">Paid</a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No orders found</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orders as $o):
                        $item_count = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ?");
                        $item_count->execute([$o['id']]);
                    ?>
                    <tr>
                        <td class="fw-bold">#<?php echo htmlspecialchars($o['order_number']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($o['user_name']); ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($o['email']); ?></small>
                        </td>
                        <td><?php echo $item_count->fetchColumn(); ?> item(s)</td>
                        <td class="fw-bold"><?php echo formatPrice($o['total']); ?></td>
                        <td>
                            <?php echo getStatusBadge($o['payment_status']); ?>
                            <br><small class="text-muted"><?php echo strtoupper($o['payment_method']); ?></small>
                        </td>
                        <td><?php echo getStatusBadge($o['order_status']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="orders.php?view=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-primary" title="View Details"><i class="bi bi-eye"></i></a>
                                <?php if (in_array('confirmed', $ORDER_TRANSITIONS[$o['order_status']] ?? [])): ?>
                                <a href="orders.php?action=update_status&id=<?php echo $o['id']; ?>&field=order_status&value=confirmed" class="btn btn-sm btn-outline-info" title="Confirm"><i class="bi bi-check-lg"></i></a>
                                <?php endif; ?>
                                <?php if (in_array('delivered', $ORDER_TRANSITIONS[$o['order_status']] ?? [])): ?>
                                <a href="orders.php?action=update_status&id=<?php echo $o['id']; ?>&field=order_status&value=delivered" class="btn btn-sm btn-outline-success" title="Mark Delivered"><i class="bi bi-truck"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
