<?php
require_once __DIR__ . '/../../app/config/database.php';
requireSuperadmin();
$page_title = 'Admins';

$my_admin_id = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
$my_admin_id->execute([$_SESSION['admin_email']]);
$my_admin_id = $my_admin_id->fetchColumn();

$i_am_main = false;
if ($my_admin_id) {
    $check = $pdo->prepare("SELECT promoted_by FROM admins WHERE id = ?");
    $check->execute([$my_admin_id]);
    $i_am_main = $check->fetchColumn() === null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (strlen($name) < 2) {
            $_SESSION['error'] = 'Name must be at least 2 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Invalid email address.';
        } elseif (strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters.';
        } else {
            $check = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND deleted_at IS NULL");
            $check->execute([$email]);
            if ($check->fetch()) {
                $_SESSION['error'] = 'An admin with this email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role_id, is_superadmin, status) VALUES (?, ?, ?, 2, 0, 'active')");
                $stmt->execute([$name, $email, $hash]);
                $admin_id = $pdo->lastInsertId();
                // Also create/update users table record so they can log in
                $userCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $userCheck->execute([$email]);
                if ($userCheck->fetch()) {
                    $pdo->prepare("UPDATE users SET role = 'admin', is_active = 1, status = 'active' WHERE email = ?")->execute([$email]);
                } else {
                    $pdo->prepare("INSERT INTO users (name, email, password, role, is_active, status) VALUES (?, ?, ?, 'admin', 1, 'active')")->execute([$name, $email, $hash]);
                }
                logAdminActivity('Created admin: ' . $name, 'admin', $admin_id);
                $_SESSION['success'] = 'Admin "' . $name . '" created successfully.';
            }
        }
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 8) {
            $_SESSION['error'] = 'Password must be at least 8 characters.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$hash, $id]);
            logAdminActivity('Reset password for admin ID: ' . $id, 'admin', $id);
            $_SESSION['success'] = 'Password reset successfully.';
        }
    }

    header('Location: admins.php');
    exit;
}

if (isset($_GET['action'])) {
    requireCSRF();
    $id = (int)$_GET['id'];

    if ($my_admin_id && (int)$my_admin_id === $id) {
        $_SESSION['error'] = 'Super Admin cannot modify their own account.';
        header('Location: admins.php');
        exit;
    }

    $target = $pdo->prepare("SELECT is_superadmin, promoted_by, status FROM admins WHERE id = ?");
    $target->execute([$id]);
    $target = $target->fetch();

    if ($_GET['action'] === 'block') {
        if ($target && $target['is_superadmin']) {
            $_SESSION['error'] = 'Super Admin accounts cannot be deactivated.';
            header('Location: admins.php');
            exit;
        }
        $pdo->prepare("UPDATE admins SET status = 'blocked' WHERE id = ?")->execute([$id]);
        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$id]);
        $email = $adminEmail->fetchColumn();
        if ($email) {
            $pdo->prepare("UPDATE users SET status = 'blocked' WHERE email = ?")->execute([$email]);
        }
        logAdminActivity('Blocked admin ID: ' . $id, 'admin', $id);
        $_SESSION['success'] = 'Admin blocked.';
    } elseif ($_GET['action'] === 'unblock') {
        $pdo->prepare("UPDATE admins SET status = 'active', locked_until = NULL, failed_login_attempts = 0 WHERE id = ?")->execute([$id]);
        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$id]);
        $email = $adminEmail->fetchColumn();
        if ($email) {
            $pdo->prepare("UPDATE users SET status = 'active', is_active = 1 WHERE email = ?")->execute([$email]);
        }
        logAdminActivity('Unblocked admin ID: ' . $id, 'admin', $id);
        $_SESSION['success'] = 'Admin unblocked.';
    } elseif ($_GET['action'] === 'demote') {
        if ($target && $target['is_superadmin'] && !$i_am_main) {
            $_SESSION['error'] = 'Only the main Super Admin can demote Super Admins.';
            header('Location: admins.php');
            exit;
        }
        $pdo->prepare("UPDATE admins SET is_superadmin = 0, promoted_by = NULL WHERE id = ?")->execute([$id]);
        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$id]);
        $email = $adminEmail->fetchColumn();
        if ($email) {
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ? AND role = 'super_admin'")->execute([$email]);
        }
        logAdminActivity('Demoted admin ID: ' . $id, 'admin', $id);
        $_SESSION['success'] = 'Admin role set to admin.';
    } elseif ($_GET['action'] === 'promote') {
        $pdo->prepare("UPDATE admins SET is_superadmin = 1, promoted_by = ? WHERE id = ?")->execute([$my_admin_id, $id]);
        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$id]);
        $email = $adminEmail->fetchColumn();
        if ($email) {
            $pdo->prepare("UPDATE users SET role = 'super_admin' WHERE email = ?")->execute([$email]);
        }
        logAdminActivity('Promoted admin ID: ' . $id, 'admin', $id);
        $_SESSION['success'] = 'Admin promoted to superadmin.';
    } elseif ($_GET['action'] === 'delete') {
        if ($target && $target['is_superadmin']) {
            $_SESSION['error'] = 'Super Admin accounts cannot be deleted.';
            header('Location: admins.php');
            exit;
        }
        $pdo->prepare("UPDATE admins SET deleted_at = NOW(), status = 'inactive' WHERE id = ?")->execute([$id]);
        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$id]);
        $email = $adminEmail->fetchColumn();
        if ($email) {
            $pdo->prepare("UPDATE users SET is_active = 0, deleted_at = NOW() WHERE email = ?")->execute([$email]);
        }
        logAdminActivity('Soft-deleted admin ID: ' . $id, 'admin', $id);
        $_SESSION['success'] = 'Admin deleted.';
    }
    header('Location: admins.php');
    exit;
}

$admins = $pdo->query("SELECT *, (SELECT COUNT(*) FROM admin_activity_log WHERE admin_id = admins.id AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as recent_actions FROM admins WHERE deleted_at IS NULL ORDER BY is_superadmin DESC, created_at ASC")->fetchAll();

include_once __DIR__ . '/../../app/views/admin/header.php';
?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Admins (<?php echo count($admins); ?>)</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createAdminModal">
            <i class="bi bi-plus-lg"></i> Add Admin
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions (24h)</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $a):
                        $is_self = $my_admin_id && (int)$a['id'] === (int)$my_admin_id;
                    ?>
                    <tr class="<?php echo $is_self ? 'table-primary' : ''; ?>">
                        <td>#<?php echo $a['id']; ?></td>
                        <td><?php echo htmlspecialchars($a['name']); ?><?php if ($is_self): ?> <span class="badge bg-info">You</span><?php endif; ?></td>
                        <td><?php echo htmlspecialchars($a['email']); ?></td>
                        <td>
                            <?php if ($a['is_superadmin']): ?>
                            <span class="badge bg-dark">Super Admin</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Admin</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($a['status'] === 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php elseif ($a['status'] === 'blocked'): ?>
                            <span class="badge bg-warning text-dark">Blocked</span>
                            <?php elseif ($a['status'] === 'inactive'): ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $a['last_login_at'] ? date('M d, h:i A', strtotime($a['last_login_at'])) : '-'; ?></td>
                        <td><?php echo $a['recent_actions']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($a['created_at'])); ?></td>
                        <td>
                            <?php if ($is_self): ?>
                                <span class="badge bg-info">You</span>
                            <?php elseif ($a['is_superadmin']): ?>
                                <?php if ($i_am_main && $a['promoted_by']): ?>
                                <a href="admins.php?action=demote&id=<?php echo $a['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn btn-sm btn-outline-danger" title="Demote to Admin" onclick="return confirm('Demote this Super Admin to admin?')"><i class="bi bi-arrow-down-circle"></i> Demote</a>
                                <?php else: ?>
                                <span class="text-muted small"><i class="bi bi-shield-lock me-1"></i>Protected</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($a['status'] === 'active'): ?>
                                <a href="admins.php?action=block&id=<?php echo $a['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn btn-sm btn-outline-warning" title="Block"><i class="bi bi-lock"></i></a>
                                <?php else: ?>
                                <a href="admins.php?action=unblock&id=<?php echo $a['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn btn-sm btn-outline-success" title="Unblock"><i class="bi bi-unlock"></i></a>
                                <?php endif; ?>
                                <a href="admins.php?action=promote&id=<?php echo $a['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn btn-sm btn-outline-dark" title="Promote to Superadmin" onclick="return confirm('Promote this admin to superadmin?')"><i class="bi bi-arrow-up-circle"></i></a>
                                <button class="btn btn-sm btn-outline-info" title="Reset Password" data-bs-toggle="modal" data-bs-target="#resetPasswordModal" data-admin-id="<?php echo $a['id']; ?>" data-admin-name="<?php echo htmlspecialchars($a['name']); ?>"><i class="bi bi-key"></i></button>
                                <a href="admins.php?action=delete&id=<?php echo $a['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Soft-delete this admin? They can be restored.')"><i class="bi bi-trash"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Admin Modal -->
<div class="modal fade" id="createAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="create">
            <?php echo csrfField(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Create New Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" required minlength="2">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <div class="form-text">Minimum 8 characters. They will use this to log in at admin/login.php.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Admin</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="id" id="resetAdminId" value="">
            <?php echo csrfField(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Reset Password for <span id="resetAdminName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <div class="form-text">Minimum 8 characters. The admin will use this on next login.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var resetModal = document.getElementById('resetPasswordModal');
    resetModal.addEventListener('show.bs.modal', function(e) {
        var btn = e.relatedTarget;
        document.getElementById('resetAdminId').value = btn.getAttribute('data-admin-id');
        document.getElementById('resetAdminName').textContent = btn.getAttribute('data-admin-name');
    });
});
</script>

<?php include_once __DIR__ . '/../../app/views/admin/footer.php'; ?>
