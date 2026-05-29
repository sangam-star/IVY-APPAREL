<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Subscribers';

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM subscribers WHERE id = ?")->execute([(int)$_GET['delete']]);
    $_SESSION['success'] = 'Subscriber removed';
    header('Location: subscribers.php');
    exit;
}

$subscribers = $pdo->query("SELECT * FROM subscribers ORDER BY created_at DESC")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Newsletter Subscribers (<?php echo count($subscribers); ?>)</h5>
        <a href="?export=csv" class="btn btn-sm btn-outline-dark"><i class="bi bi-download"></i> Export CSV</a>
    </div>
    <div class="card-body">
        <?php if (empty($subscribers)): ?>
        <p class="text-muted text-center py-4">No subscribers yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>ID</th><th>Email</th><th>Status</th><th>Subscribed</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($subscribers as $s): ?>
                    <tr>
                        <td>#<?php echo $s['id']; ?></td>
                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                        <td><?php echo getStatusBadge($s['status']); ?></td>
                        <td><small><?php echo date('M d, Y', strtotime($s['created_at'])); ?></small></td>
                        <td>
                            <a href="?delete=<?php echo $s['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this subscriber?')"><i class="bi bi-trash"></i></a>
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
