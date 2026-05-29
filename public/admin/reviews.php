<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Reviews';

if (isset($_GET['approve'])) {
    $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?")->execute([(int)$_GET['approve']]);
    $_SESSION['success'] = 'Review approved';
    header('Location: reviews.php');
    exit;
}

if (isset($_GET['reject'])) {
    $pdo->prepare("UPDATE reviews SET status = 'rejected' WHERE id = ?")->execute([(int)$_GET['reject']]);
    $_SESSION['success'] = 'Review rejected';
    header('Location: reviews.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([(int)$_GET['delete']]);
    $_SESSION['success'] = 'Review deleted';
    header('Location: reviews.php');
    exit;
}

$status_filter = $_GET['status'] ?? 'pending';
$where = $status_filter === 'all' ? '' : "WHERE r.status = ?";
$params = $status_filter === 'all' ? [] : [$status_filter];

$reviews = $pdo->prepare("SELECT r.*, p.name as product_name, p.slug as product_slug, u.name as user_name, u.email as user_email FROM reviews r JOIN products p ON r.product_id = p.id JOIN users u ON r.user_id = u.id $where ORDER BY r.created_at DESC");
$reviews->execute($params);
$reviews = $reviews->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Product Reviews</h5>
        <div class="d-flex gap-1">
            <a href="?status=all" class="btn btn-sm <?php echo $status_filter === 'all' ? 'btn-dark' : 'btn-outline-dark'; ?>">All</a>
            <a href="?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">Pending</a>
            <a href="?status=approved" class="btn btn-sm <?php echo $status_filter === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">Approved</a>
            <a href="?status=rejected" class="btn btn-sm <?php echo $status_filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">Rejected</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($reviews)): ?>
        <p class="text-muted text-center py-4">No reviews found.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Product</th><th>User</th><th>Rating</th><th>Comment</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td><a href="<?php echo SITE_URL; ?>product.php?slug=<?php echo $r['product_slug']; ?>" target="_blank"><?php echo htmlspecialchars($r['product_name']); ?></a></td>
                        <td><?php echo htmlspecialchars($r['user_name']); ?><br><small class="text-muted"><?php echo htmlspecialchars($r['user_email']); ?></small></td>
                        <td>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?php echo $i <= $r['rating'] ? '-fill' : ''; ?> text-warning small"></i>
                            <?php endfor; ?>
                        </td>
                        <td><?php echo htmlspecialchars(truncateText($r['comment'] ?? '', 80)); ?></td>
                        <td><?php echo getStatusBadge($r['status']); ?></td>
                        <td><small><?php echo date('M d, Y', strtotime($r['created_at'])); ?></small></td>
                        <td>
                            <div class="d-flex gap-1">
                                <?php if ($r['status'] !== 'approved'): ?>
                                <a href="?approve=<?php echo $r['id']; ?>" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></a>
                                <?php endif; ?>
                                <?php if ($r['status'] !== 'rejected'): ?>
                                <a href="?reject=<?php echo $r['id']; ?>" class="btn btn-sm btn-warning" title="Reject"><i class="bi bi-x-lg"></i></a>
                                <?php endif; ?>
                                <a href="?delete=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this review?')" title="Delete"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
