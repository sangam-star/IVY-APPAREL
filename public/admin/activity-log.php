<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Activity Log';

if (isset($_GET['clear'])) {
    $pdo->exec("UPDATE notifications SET is_read = 1");
    $_SESSION['success'] = 'All notifications marked as read';
    header('Location: activity-log.php');
    exit;
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 30;
$offset = ($page - 1) * $limit;

$total = $pdo->query("SELECT COUNT(*) FROM admin_activity_log")->fetchColumn();
$total_pages = ceil($total / $limit);

$logs = $pdo->prepare("SELECT * FROM admin_activity_log ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$logs->execute();
$logs = $logs->fetchAll();

$notifications = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 20")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Admin Activity Log</h5>
            <small class="text-muted"><?php echo $total; ?> total entries</small>
        </div>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Time</th><th>Admin</th><th>Action</th><th>Entity</th><th>IP</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No activity recorded yet</td></tr>
                            <?php endif; ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><small class="text-muted"><?php echo date('M d, h:i A', strtotime($log['created_at'])); ?></small></td>
                                <td><small><?php echo htmlspecialchars($log['admin_name']); ?></small></td>
                                <td><small><?php echo htmlspecialchars($log['action']); ?></small></td>
                                <td>
                                    <small>
                                        <?php if ($log['entity_type']): ?>
                                        <?php echo ucfirst($log['entity_type']); ?> #<?php echo $log['entity_id']; ?>
                                        <?php if ($log['details']): ?><br><span class="text-muted"><?php echo htmlspecialchars($log['details']); ?></span><?php endif; ?>
                                        <?php else: ?>
                                        -
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php if ($total_pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination pagination-sm justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Notifications</h5>
            <a href="activity-log.php?clear=1" class="btn btn-sm btn-outline-dark">Mark All Read</a>
        </div>
        <div class="card">
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height: 600px; overflow-y: auto;">
                    <?php if (empty($notifications)): ?>
                    <div class="text-center text-muted small py-4">No notifications</div>
                    <?php endif; ?>
                    <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item list-group-item-action <?php echo !$n['is_read'] ? 'fw-bold bg-light' : ''; ?>">
                        <div class="d-flex justify-content-between">
                            <small><?php echo htmlspecialchars($n['title']); ?></small>
                            <span class="badge bg-<?php echo $n['type'] === 'order' ? 'primary' : ($n['type'] === 'stock' ? 'danger' : 'secondary'); ?> badge-xs"><?php echo $n['type']; ?></span>
                        </div>
                        <?php if ($n['message']): ?><small class="text-muted d-block"><?php echo htmlspecialchars($n['message']); ?></small><?php endif; ?>
                        <small class="text-muted"><?php echo date('M d, h:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
