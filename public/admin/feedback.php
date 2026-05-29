<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Feedback';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $id = (int)$_POST['id'];
    $reply = trim($_POST['admin_reply']);
    if ($reply) {
        $pdo->prepare("UPDATE feedback SET admin_reply = ?, replied_at = NOW(), reply_read = 0, status = 'replied' WHERE id = ?")
            ->execute([$reply, $id]);
        $_SESSION['success'] = 'Reply sent to customer.';
    }
    header('Location: feedback.php');
    exit;
}

if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE feedback SET status = 'read' WHERE id = ?")->execute([(int)$_GET['read']]);
    header('Location: feedback.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM feedback WHERE id = ?")->execute([(int)$_GET['delete']]);
    $_SESSION['success'] = 'Feedback deleted';
    header('Location: feedback.php');
    exit;
}

$status_filter = $_GET['status'] ?? 'pending';
$where = $status_filter === 'all' ? '' : "WHERE f.status = ?";
$params = $status_filter === 'all' ? [] : [$status_filter];

$feedback = $pdo->prepare("SELECT f.*, u.name as user_name, u.email as user_email FROM feedback f LEFT JOIN users u ON f.user_id = u.id $where ORDER BY f.created_at DESC");
$feedback->execute($params);
$feedback = $feedback->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Customer Feedback</h5>
        <div class="d-flex gap-1">
            <a href="?status=all" class="btn btn-sm <?php echo $status_filter === 'all' ? 'btn-dark' : 'btn-outline-dark'; ?>">All</a>
            <a href="?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">Pending</a>
            <a href="?status=read" class="btn btn-sm <?php echo $status_filter === 'read' ? 'btn-info' : 'btn-outline-info'; ?>">Read</a>
            <a href="?status=replied" class="btn btn-sm <?php echo $status_filter === 'replied' ? 'btn-success' : 'btn-outline-success'; ?>">Replied</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($feedback)): ?>
        <p class="text-muted text-center py-4">No feedback messages.</p>
        <?php else: ?>
        <?php foreach ($feedback as $f): ?>
        <div class="border rounded p-3 mb-3 <?php echo $f['status'] === 'pending' ? 'border-warning' : ($f['status'] === 'replied' ? 'border-success' : ''); ?>">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <strong><?php echo htmlspecialchars($f['name'] ?: $f['user_name']); ?></strong>
                    <span class="text-muted mx-2">&lt;<?php echo htmlspecialchars($f['email'] ?: $f['user_email']); ?>&gt;</span>
                    <?php if ($f['rating']): ?>
                    <span class="ms-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?php echo $i <= $f['rating'] ? '-fill' : ''; ?>" style="color: #f5c518; font-size: 0.85rem;"></i>
                        <?php endfor; ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($f['subject']): ?>
                    <span class="badge bg-secondary ms-1"><?php echo htmlspecialchars($f['subject']); ?></span>
                    <?php endif; ?>
                    <span class="text-muted small ms-2"><?php echo date('M d, Y h:i A', strtotime($f['created_at'])); ?></span>
                </div>
                <div class="d-flex gap-1">
                    <?php if ($f['status'] !== 'replied'): ?>
                    <button class="btn btn-sm btn-outline-success" onclick="openReply(<?php echo $f['id']; ?>, '<?php echo htmlspecialchars(addslashes($f['name'] ?: $f['user_name'])); ?>')" title="Reply"><i class="bi bi-reply"></i></button>
                    <?php endif; ?>
                    <?php if ($f['status'] === 'pending'): ?>
                    <a href="?read=<?php echo $f['id']; ?>" class="btn btn-sm btn-outline-info" title="Mark read"><i class="bi bi-check2"></i></a>
                    <?php endif; ?>
                    <a href="?delete=<?php echo $f['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this feedback?')"><i class="bi bi-trash"></i></a>
                </div>
            </div>
            <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($f['message'])); ?></p>
            <div class="d-flex align-items-center gap-2 mt-2">
                <small class="text-muted">Status: <?php echo getStatusBadge($f['status']); ?></small>
            </div>

            <?php if ($f['admin_reply']): ?>
            <div class="mt-3 p-3 bg-success bg-opacity-10 rounded border-start border-success border-4">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-shield-check text-success"></i>
                    <strong class="small text-success">Admin Reply</strong>
                    <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($f['replied_at'])); ?></small>
                </div>
                <p class="mb-0 small"><?php echo nl2br(htmlspecialchars($f['admin_reply'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Reply Modal -->
<div class="modal fade" id="replyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reply to <span id="replyName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="replyId">
                <input type="hidden" name="reply" value="1">
                <div class="mb-3">
                    <label class="form-label">Your Reply</label>
                    <textarea name="admin_reply" class="form-control" rows="5" required placeholder="Write your response..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-send me-1"></i>Send Reply</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReply(id, name) {
    document.getElementById('replyId').value = id;
    document.getElementById('replyName').textContent = name;
    new bootstrap.Modal(document.getElementById('replyModal')).show();
}
</script>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
