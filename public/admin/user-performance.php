<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'User Performance';

$sort = $_GET['sort'] ?? 'spent';
$order = $_GET['order'] ?? 'DESC';

$order_by = match($sort) {
    'orders' => 'order_count',
    'spent' => 'total_spent',
    'name' => 'u.name',
    'date' => 'last_order',
    default => 'total_spent'
};

$users_data = $pdo->query("SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at as joined,
    COUNT(o.id) as order_count,
    COALESCE(SUM(o.total), 0) as total_spent,
    COALESCE(AVG(o.total), 0) as avg_order,
    MAX(o.created_at) as last_order,
    (SELECT COUNT(*) FROM wishlist w WHERE w.user_id = u.id) as wishlist_count
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id AND o.order_status != 'cancelled'
    GROUP BY u.id
    ORDER BY $order_by $order")->fetchAll();

$total_all_spent = array_sum(array_column($users_data, 'total_spent'));

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0">User Performance</h5>
    <div class="d-flex gap-2 align-items-center">
        <small class="text-muted">Total Spent: <?php echo formatPrice($total_all_spent); ?></small>
        <select class="form-select form-select-sm" style="width:auto;" onchange="window.location='?sort='+this.value">
            <option value="spent" <?php echo $sort === 'spent' ? 'selected' : ''; ?>>By Total Spent</option>
            <option value="orders" <?php echo $sort === 'orders' ? 'selected' : ''; ?>>By Orders Count</option>
            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>By Name</option>
            <option value="date" <?php echo $sort === 'date' ? 'selected' : ''; ?>>By Last Order</option>
        </select>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Avg Order</th>
                        <th>Wishlist</th>
                        <th>Last Order</th>
                        <th>Joined</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; foreach ($users_data as $u): ?>
                    <tr>
                        <td><span class="badge bg-dark"><?php echo $rank++; ?></span></td>
                        <td>
                            <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($u['email']); ?></small>
                        </td>
                        <td><small><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></small></td>
                        <td><span class="badge bg-info"><?php echo $u['order_count']; ?></span></td>
                        <td class="fw-bold"><?php echo formatPrice($u['total_spent']); ?></td>
                        <td><small><?php echo $u['order_count'] > 0 ? formatPrice($u['avg_order']) : '-'; ?></small></td>
                        <td><span class="badge bg-secondary"><?php echo $u['wishlist_count']; ?></span></td>
                        <td><small class="text-muted"><?php echo $u['last_order'] ? date('M d, Y', strtotime($u['last_order'])) : 'Never'; ?></small></td>
                        <td><small class="text-muted"><?php echo date('M d, Y', strtotime($u['joined'])); ?></small></td>
                        <td><?php echo getStatusBadge($u['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
