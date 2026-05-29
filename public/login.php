<?php
require_once __DIR__ . '/../app/config/database.php';
$page_title = 'Login';

if (isLoggedIn()) {
    $role = getUserRole();
    if (in_array($role, ['user', 'customer'])) {
        $stmt = $pdo->prepare("SELECT phone, address FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $u = $stmt->fetch();
        $profile_done = $u && $u['phone'] && $u['address'];
        header('Location: ' . ($profile_done ? 'index.php' : 'profile.php'));
    } else {
        header('Location: ' . ADMIN_URL . 'login.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['deleted_at']) {
                $error = 'Your account has been deleted. Contact support.';
            } elseif ($user['status'] === 'blocked' || !$user['is_active']) {
                $error = 'Your account has been blocked. Contact support.';
            } else {
                // Admin/super_admin must log in via admin login page
                if (in_array($user['role'], ['admin', 'super_admin'])) {
                    header('Location: ' . ADMIN_URL . 'login.php');
                    exit;
                }

                SessionGuard::setLoginSession($user['role'], !empty($_POST['remember_me']));

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?")
                    ->execute([getClientIP(), $user['id']]);

                logUserActivity('login', 'User logged in');

                $_SESSION['success'] = 'Welcome back, ' . $user['name'] . '!';

                $profile_done = $user['phone'] && $user['address'];
                header('Location: ' . ($profile_done ? 'index.php' : 'profile.php'));
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

include_once __DIR__ . '/../app/views/header.php';
?>

<div class="auth-section section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card auth-card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h3>Welcome Back</h3>
                            <p class="text-muted">Sign in to your Ivy Apparel account</p>
                        </div>

                        <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <?php echo csrfField(); ?>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-lg" placeholder="your@email.com" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control form-control-lg" required>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" name="remember_me" class="form-check-input" id="remember_me">
                                <label class="form-check-label" for="remember_me">Remember Me</label>
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg">Sign In</button>
                            <p class="text-center mt-3 mb-0">
                                <a href="forgot-password.php" class="text-decoration-none small">Forgot Password?</a>
                            </p>
                        </form>

                        <p class="text-center mt-4 mb-0">
                            Don't have an account? <a href="register.php" class="text-decoration-none">Register</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
