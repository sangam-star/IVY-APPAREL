<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Sales Reports';

$date_from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['to'] ?? date('Y-m-d');
$report_type = $_GET['report'] ?? 'sales';

$stmt = $pdo->prepare("SELECT o.*, u.name as user_name FROM orders o JOIN users u ON o.user_id = u.id WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.order_status != 'cancelled' ORDER BY o.created_at DESC");
$stmt->execute([$date_from, $date_to]);
$orders = $stmt->fetchAll();

$total_revenue = array_sum(array_column($orders, 'total'));
$total_orders = count($orders);
$cod_orders = count(array_filter($orders, fn($o) => $o['payment_method'] === 'cod'));
$esewa_orders = count(array_filter($orders, fn($o) => $o['payment_method'] === 'esewa'));

$top_products = $pdo->prepare("SELECT p.name, SUM(oi.quantity) as qty, SUM(oi.subtotal) as rev FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN orders o ON oi.order_id = o.id WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.order_status != 'cancelled' GROUP BY p.id ORDER BY rev DESC LIMIT 10");
$top_products->execute([$date_from, $date_to]);
$top_products = $top_products->fetchAll();

$daily_data = $pdo->prepare("SELECT DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as orders FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status != 'cancelled' GROUP BY DATE(created_at) ORDER BY date");
$daily_data->execute([$date_from, $date_to]);
$daily_data = $daily_data->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $headers = ['Date', 'Order #', 'Customer', 'Total', 'Payment', 'Status'];
    $data = [];
    foreach ($orders as $o) {
        $data[] = [date('Y-m-d', strtotime($o['created_at'])), $o['order_number'], $o['user_name'], $o['total'], $o['payment_method'], $o['order_status']];
    }
    exportToCSV('sales-report-' . $date_from . '-to-' . $date_to . '.csv', $headers, $data);
}

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h5 class="mb-0">Sales Reports</h5>
    <div>
        <a href="reports.php?from=<?php echo $date_from; ?>&to=<?php echo $date_to; ?>&export=csv" class="btn btn-success btn-sm"><i class="bi bi-download"></i> Export CSV</a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Print</button>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small">Report</label>
                <select name="report" class="form-select form-select-sm">
                    <option value="sales" <?php echo $report_type === 'sales' ? 'selected' : ''; ?>>Sales Report</option>
                    <option value="products" <?php echo $report_type === 'products' ? 'selected' : ''; ?>>Product Report</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-dark btn-sm">Generate</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="bg-white p-3 rounded-3 border">
            <small class="text-muted">Total Revenue</small>
            <h4 class="fw-bold mt-1"><?php echo formatPrice($total_revenue); ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="bg-white p-3 rounded-3 border">
            <small class="text-muted">Total Orders</small>
            <h4 class="fw-bold mt-1"><?php echo $total_orders; ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="bg-white p-3 rounded-3 border">
            <small class="text-muted">COD Orders</small>
            <h4 class="fw-bold mt-1"><?php echo $cod_orders; ?></h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="bg-white p-3 rounded-3 border">
            <small class="text-muted">eSewa Orders</small>
            <h4 class="fw-bold mt-1"><?php echo $esewa_orders; ?></h4>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Daily Sales Trend</h5></div>
            <div class="card-body">
                <canvas id="reportChart" height="280"></canvas>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header"><h5 class="mb-0">Transactions</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:400px;overflow-y:auto;">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th>Order #</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($orders)): ?><tr><td colspan="6" class="text-center text-muted py-4">No orders in this period</td></tr><?php endif; ?>
                            <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><small><?php echo date('M d', strtotime($o['created_at'])); ?></small></td>
                                <td><small>#<?php echo htmlspecialchars($o['order_number']); ?></small></td>
                                <td><small><?php echo htmlspecialchars($o['user_name']); ?></small></td>
                                <td><small><?php echo formatPrice($o['total']); ?></small></td>
                                <td><small><?php echo strtoupper($o['payment_method']); ?></small></td>
                                <td><?php echo getStatusBadge($o['order_status']); ?></td>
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
            <div class="card-header"><h5 class="mb-0">Top Products</h5></div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($top_products)): ?><div class="text-center text-muted small py-4">No product data</div><?php endif; ?>
                    <?php foreach ($top_products as $i => $p): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <small class="fw-bold"><?php echo $i + 1; ?>. <?php echo htmlspecialchars(truncateText($p['name'], 25)); ?></small>
                            <br><small class="text-muted"><?php echo $p['qty']; ?> sold</small>
                        </div>
                        <span class="fw-bold small"><?php echo formatPrice($p['rev']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header"><h5 class="mb-0">Summary</h5></div>
            <div class="card-body">
                <p class="mb-1"><strong>Period:</strong> <?php echo $date_from; ?> to <?php echo $date_to; ?></p>
                <p class="mb-1"><strong>Avg Order Value:</strong> <?php echo $total_orders > 0 ? formatPrice($total_revenue / $total_orders) : 'RS 0.00'; ?></p>
                <p class="mb-1"><strong>COD / eSewa Ratio:</strong> <?php echo $total_orders > 0 ? round(($cod_orders / $total_orders) * 100) : 0; ?>% / <?php echo $total_orders > 0 ? round(($esewa_orders / $total_orders) * 100) : 0; ?>%</p>
                <p class="mb-0"><strong>Daily Average:</strong> <?php echo formatPrice($total_revenue / max(count($daily_data), 1)); ?></p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('reportChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($daily_data, 'date') ?: ['No data']); ?>,
        datasets: [
            { label: 'Revenue', data: <?php echo json_encode(array_map(fn($d) => (float)$d['revenue'], $daily_data) ?: [0]); ?>, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,0.1)', fill: true, tension: 0.4, yAxisID: 'y' },
            { label: 'Orders', data: <?php echo json_encode(array_map(fn($d) => (int)$d['orders'], $daily_data) ?: [0]); ?>, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,0.1)', fill: true, tension: 0.4, yAxisID: 'y1' }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Revenue ($)' } },
            y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Orders' }, grid: { drawOnChartArea: false } }
        }
    }
});
</script>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
