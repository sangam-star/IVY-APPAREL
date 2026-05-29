<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Coupons';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(trim($_POST['code']));
    $type = $_POST['type'];
    $value = (float)$_POST['value'];
    $min_order = (float)($_POST['min_order'] ?? 0);
    $max_uses = (int)($_POST['max_uses'] ?? 0) ?: null;
    $expiry_date = $_POST['expiry_date'] ?: null;
    $status = $_POST['status'] ?? 'active';

    if ($id) {
        $pdo->prepare("UPDATE coupons SET code=?, type=?, value=?, min_order=?, max_uses=?, expiry_date=?, status=? WHERE id=?")->execute([$code, $type, $value, $min_order, $max_uses, $expiry_date, $status, $id]);
        $_SESSION['success'] = 'Coupon updated';
    } else {
        $pdo->prepare("INSERT INTO coupons (code, type, value, min_order, max_uses, expiry_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)")->execute([$code, $type, $value, $min_order, $max_uses, $expiry_date, $status]);
        $_SESSION['success'] = 'Coupon added';
    }
    header('Location: coupons.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([(int)$_GET['delete']]);
    $_SESSION['success'] = 'Coupon deleted';
    header('Location: coupons.php');
    exit;
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
$edit_coupon = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_coupon = $stmt->fetch();
}

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0"><?php echo $edit_coupon ? 'Edit Coupon' : 'Add Coupon'; ?></h5></div>
            <div class="card-body">
                <form method="POST">
                    <?php if ($edit_coupon): ?><input type="hidden" name="id" value="<?php echo $edit_coupon['id']; ?>"><?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Coupon Code</label>
                        <input type="text" name="code" class="form-control text-uppercase" value="<?php echo $edit_coupon['code'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="percentage" <?php echo ($edit_coupon['type'] ?? '') === 'percentage' ? 'selected' : ''; ?>>Percentage (%)</option>
                            <option value="fixed" <?php echo ($edit_coupon['type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>Fixed Amount ($)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Value</label>
                        <input type="number" step="0.01" name="value" class="form-control" value="<?php echo $edit_coupon['value'] ?? ''; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Minimum Order ($)</label>
                        <input type="number" step="0.01" name="min_order" class="form-control" value="<?php echo $edit_coupon['min_order'] ?? '0'; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Uses (0 = unlimited)</label>
                        <input type="number" name="max_uses" class="form-control" value="<?php echo $edit_coupon['max_uses'] ?? '0'; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="<?php echo $edit_coupon['expiry_date'] ?? ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo ($edit_coupon['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($edit_coupon['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><?php echo $edit_coupon ? 'Update' : 'Add'; ?> Coupon</button>
                    <?php if ($edit_coupon): ?><a href="coupons.php" class="btn btn-secondary w-100 mt-2">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">All Coupons</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Used</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($coupons as $c): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($c['code']); ?></td>
                                <td><?php echo $c['type'] === 'percentage' ? '%' : '$'; ?></td>
                                <td><?php echo $c['type'] === 'percentage' ? $c['value'] . '%' : formatPrice($c['value']); ?></td>
                                <td><?php echo formatPrice($c['min_order']); ?></td>
                                <td><?php echo $c['used_count'] . ($c['max_uses'] ? '/' . $c['max_uses'] : ''); ?></td>
                                <td><?php echo $c['expiry_date'] ? date('M d, Y', strtotime($c['expiry_date'])) : 'Never'; ?></td>
                                <td><?php echo getStatusBadge($c['status']); ?></td>
                                <td>
                                    <a href="coupons.php?edit=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="coupons.php?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
