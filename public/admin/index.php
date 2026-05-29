<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Dashboard';

$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status IN ('paid', 'completed')")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();

$recent_orders = $pdo->query("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <h5 class="text-muted mb-1">Products</h5>
            <h2 class="fw-bold mb-0"><?php echo $total_products; ?></h2>
            <small class="text-danger"><?php echo $low_stock; ?> low stock</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <h5 class="text-muted mb-1">Orders</h5>
            <h2 class="fw-bold mb-0"><?php echo $total_orders; ?></h2>
            <small class="text-warning"><?php echo $pending_orders; ?> pending</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <h5 class="text-muted mb-1">Users</h5>
            <h2 class="fw-bold mb-0"><?php echo $total_users; ?></h2>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <h5 class="text-muted mb-1">Revenue</h5>
            <h2 class="fw-bold mb-0"><?php echo formatPrice($total_revenue); ?></h2>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Orders</h5>
        <a href="pages/orders.php" class="btn btn-sm btn-dark">View All</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr><th>Order #</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $o): ?>
                    <tr>
                        <td class="fw-bold small">#<?php echo htmlspecialchars($o['order_number']); ?></td>
                        <td><?php echo htmlspecialchars($o['user_name']); ?></td>
                        <td><?php echo formatPrice($o['total']); ?></td>
                        <td><?php echo getStatusBadge($o['payment_status']); ?><br><small class="text-muted"><?php echo strtoupper($o['payment_method']); ?></small></td>
                        <td><?php echo getStatusBadge($o['order_status']); ?></td>
                        <td><small class="text-muted"><?php echo date('M d, h:i A', strtotime($o['created_at'])); ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recent_orders)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No orders yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
