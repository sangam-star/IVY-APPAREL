<?php
session_name('ADMINSESSID');
session_set_cookie_params(0);
ini_set('session.gc_maxlifetime', 900);
session_start();
require_once __DIR__ . '/../../app/config/database.php';

if (isAdmin()) {
    checkAdminSession();
    header('Location: index.php');
    exit;
}

// No superadmin exists — redirect to one-time setup
$superadmin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND is_active = 1 AND deleted_at IS NULL")->fetchColumn();
if ($superadmin_count == 0) {
    header('Location: setup.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } elseif (checkRateLimit('admin_login_' . $email, 5, 300)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role IN ('admin', 'super_admin')");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active'] || $user['status'] !== 'active') {
                $error = 'Account is ' . ($user['status'] !== 'active' ? $user['status'] : 'inactive') . '. Contact superadmin.';
            } elseif ($user['deleted_at']) {
                $error = 'Account not found.';
            } elseif ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $error = 'Account locked. Try again later.';
            } else {
                SessionGuard::setLoginSession($user['role'], !empty($_POST['remember_me']));

                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ?, failed_login_attempts = 0 WHERE id = ?")
                    ->execute([getClientIP(), $user['id']]);

                logAdminActivity('Admin login', 'admin', $user['id']);

                $_SESSION['success'] = 'Welcome back, ' . $user['name'] . '!';
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
            if ($user) {
                $pdo->prepare("UPDATE users SET failed_login_attempts = failed_login_attempts + 1 WHERE id = ?")->execute([$user['id']]);
            }
        }
    } else {
        $error = 'Too many login attempts. Please wait 5 minutes.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Ivy Apparel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/admin.css">
</head>
<body class="admin-login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <h2 class="fw-bold"><span class="text-dark">Ivy</span> <span class="text-primary">Apparel</span></h2>
                <p class="text-muted">Admin Panel</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <?php echo csrfField(); ?>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control form-control-lg" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control form-control-lg" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" name="remember_me" class="form-check-input" id="remember_me">
                    <label class="form-check-label" for="remember_me">Remember Me</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">Sign In</button>
            </form>

            <p class="text-center mt-3"><a href="<?php echo SITE_URL; ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Website</a></p>
        </div>
    </div>
</body>
</html>
