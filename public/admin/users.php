<?php
require_once __DIR__ . '/../../app/config/database.php';
requireAdmin();
$page_title = 'Users';

if (isset($_GET['action'])) {
    requireCSRF();
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'block') {
        if (!isSuperadmin()) {
            $_SESSION['error'] = 'Only superadmin can block users.';
            header('Location: users.php');
            exit;
        }
        if ($id === (int)$_SESSION['user_id']) {
            $_SESSION['error'] = 'You cannot block your own account.';
            header('Location: users.php');
            exit;
        }
        $target_role = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $target_role->execute([$id]);
        if ($target_role->fetchColumn() === 'super_admin') {
            $_SESSION['error'] = 'Super Admin accounts cannot be deactivated.';
            header('Location: users.php');
            exit;
        }
        $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$id]);
        logAdminActivity('Blocked user', 'user', $id);
        $_SESSION['success'] = 'User blocked';
    } elseif ($_GET['action'] === 'unblock') {
        if (!isSuperadmin()) {
            $_SESSION['error'] = 'Only superadmin can unblock users.';
            header('Location: users.php');
            exit;
        }
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
        logAdminActivity('Unblocked user', 'user', $id);
        $_SESSION['success'] = 'User unblocked';
    } elseif ($_GET['action'] === 'make_admin') {
        if (!isSuperadmin()) {
            $_SESSION['error'] = 'Only superadmin can promote users to admin.';
            header('Location: users.php');
            exit;
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user) {
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$id]);
            $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
            $check->execute([$user['email']]);
            if (!$check->fetch()) {
                $pdo->prepare("INSERT INTO admins (name, email, password, role_id) VALUES (?, ?, ?, 2)")->execute([$user['name'], $user['email'], $user['password']]);
            } else {
                $pdo->prepare("UPDATE admins SET password = ? WHERE email = ?")->execute([$user['password'], $user['email']]);
            }
            logAdminActivity('Promoted user to admin', 'user', $id, 'Name: ' . $user['name']);
            $_SESSION['success'] = '"' . $user['name'] . '" promoted to Admin. They can now log in at admin/login.php using their existing password.';
        }
    } elseif ($_GET['action'] === 'remove_admin') {
        if (!isSuperadmin()) {
            $_SESSION['error'] = 'Only superadmin can remove admin access.';
            header('Location: users.php');
            exit;
        }
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user) {
            $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM admins WHERE email = ?")->execute([$user['email']]);
            $_SESSION['success'] = '"' . $user['name'] . '" admin access removed';
        }
    } elseif ($_GET['action'] === 'delete') {
        if (!isSuperadmin()) {
            $_SESSION['error'] = 'Only superadmin can delete users.';
            header('Location: users.php');
            exit;
        }
        if ($id === (int)$_SESSION['user_id']) {
            $_SESSION['error'] = 'You cannot delete your own account.';
            header('Location: users.php');
            exit;
        }
        $target_role = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $target_role->execute([$id]);
        if ($target_role->fetchColumn() === 'super_admin') {
            $_SESSION['error'] = 'Super Admin accounts cannot be deleted.';
            header('Location: users.php');
            exit;
        }
        $pdo->prepare("UPDATE users SET deleted_at = NOW(), status = 'inactive', is_active = 0 WHERE id = ?")->execute([$id]);
        $_SESSION['success'] = 'User soft-deleted';
    }
    header('Location: users.php');
    exit;
}

$users = $pdo->query("SELECT * FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">All Users (<?php echo count($users); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $order_count = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                        $order_count->execute([$u['id']]);
                        $is_admin = $u['role'] === 'admin';
                        $is_super_admin = $u['role'] === 'super_admin';
                        $is_self = (int)$u['id'] === (int)$_SESSION['user_id'];
                    ?>
                    <tr>
                        <td>#<?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                        <td><?php echo $order_count->fetchColumn(); ?></td>
                        <td>
                            <?php if ($is_super_admin): ?>
                            <span class="badge bg-dark">Super Admin</span>
                            <?php elseif ($is_admin): ?>
                            <span class="badge bg-secondary">Admin</span>
                            <?php else: ?>
                            <span class="badge bg-light text-dark border">User</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo getStatusBadge($u['status']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                        <td>
                            <?php if ($is_self): ?>
                                <span class="badge bg-info">You</span>
                            <?php elseif ($is_super_admin): ?>
                                <span class="text-muted small"><i class="bi bi-shield-lock me-1"></i>Protected</span>
                            <?php elseif (isSuperadmin()): ?>
                                <?php $csrf = '&csrf_token=' . generateCSRFToken(); ?>
                                <?php if ($u['status'] === 'active'): ?>
                                <a href="users.php?action=block&id=<?php echo $u['id'] . $csrf; ?>" class="btn btn-sm btn-outline-warning" title="Block"><i class="bi bi-lock"></i></a>
                                <?php else: ?>
                                <a href="users.php?action=unblock&id=<?php echo $u['id'] . $csrf; ?>" class="btn btn-sm btn-outline-success" title="Unblock"><i class="bi bi-unlock"></i></a>
                                <?php endif; ?>
                                <?php if ($is_admin): ?>
                                <a href="users.php?action=remove_admin&id=<?php echo $u['id'] . $csrf; ?>" class="btn btn-sm btn-outline-danger" title="Remove Admin" onclick="return confirm('Remove admin access from <?php echo addslashes($u['name']); ?>?')"><i class="bi bi-shield-exclamation"></i></a>
                                <?php else: ?>
                                <a href="users.php?action=make_admin&id=<?php echo $u['id'] . $csrf; ?>" class="btn btn-sm btn-outline-dark" title="Make Admin" onclick="return confirm('Promote <?php echo addslashes($u['name']); ?> to Admin?\n\nThey can log in at admin/login.php using their current password.\nTheir buyer account will be disabled.')"><i class="bi bi-shield-check"></i></a>
                                <?php endif; ?>
                                <a href="users.php?action=delete&id=<?php echo $u['id'] . $csrf; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete user? This will also delete their orders.')"><i class="bi bi-trash"></i></a>
                            <?php else: ?>
                                <span class="text-muted small">View only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
