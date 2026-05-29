<?php
session_name('ADMINSESSID');
session_set_cookie_params(0);
ini_set('session.gc_maxlifetime', 900);
session_start();
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/otp.php';

// Redirect if a superadmin already exists
$check = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND is_active = 1 AND deleted_at IS NULL")->fetchColumn();
if ($check > 0) {
    header('Location: login.php');
    exit;
}

$step = 'register';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        requireCSRF();
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'A user with this email already exists.';
            } elseif (!checkRateLimit('setup_otp_' . $email, 3, 60)) {
                $error = 'Too many requests. Please wait.';
            } else {
                $otp = generateOTP();
                storeOTP($email, $otp, 'register');
                $emailSent = sendOTPEmail($email, $otp, 'register');

                if (!$emailSent && MAIL_USERNAME === 'your-email@gmail.com') {
                    error_log("DEVELOPMENT MODE - OTP for $email: $otp");
                }

                $_SESSION['setup_name'] = $name;
                $_SESSION['setup_email'] = $email;
                $_SESSION['setup_password'] = password_hash($password, PASSWORD_BCRYPT);
                $step = 'verify';
            }
        }
    } elseif ($action === 'verify_otp') {
        requireCSRF();
        $email = $_SESSION['setup_email'] ?? '';
        $otp = trim($_POST['otp'] ?? '');
        $name = $_SESSION['setup_name'] ?? '';
        $password_hash = $_SESSION['setup_password'] ?? '';

        if (empty($email) || empty($name) || empty($password_hash)) {
            $error = 'Session expired. Please start again.';
            unset($_SESSION['setup_name'], $_SESSION['setup_email'], $_SESSION['setup_password']);
        } elseif (!preg_match('/^\d{6}$/', $otp)) {
            $error = 'Please enter a valid 6-digit OTP.';
            $step = 'verify';
        } else {
            $result = verifyOTP($email, $otp, 'register');
            if ($result['success']) {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_active, email_verified, role_id) VALUES (?, ?, ?, 'super_admin', 1, 1, 1)");
                $stmt->execute([$name, $email, $password_hash]);

                unset($_SESSION['setup_name'], $_SESSION['setup_email'], $_SESSION['setup_password']);
                $_SESSION['success'] = 'Super Admin account created. Please log in.';
                header('Location: login.php');
                exit;
            } else {
                $error = $result['message'];
                $step = 'verify';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Super Admin - Ivy Apparel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/admin.css">
</head>
<body class="admin-login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="text-center mb-4">
                <h2 class="fw-bold"><span class="text-dark">Ivy</span> <span class="text-primary">Apparel</span></h2>
                <p class="text-muted">Initial Setup — Create Super Admin</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($step === 'register'): ?>
            <form method="POST" id="setupForm">
                <input type="hidden" name="action" value="register">
                <?php echo csrfField(); ?>
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control form-control-lg" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control form-control-lg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control form-control-lg" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control form-control-lg" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg" id="setupBtn">
                    <span id="setupBtnText">Send Verification Code</span>
                    <span id="setupBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </form>

            <?php elseif ($step === 'verify'): ?>
            <form method="POST" id="otpForm">
                <input type="hidden" name="action" value="verify_otp">
                <?php echo csrfField(); ?>
                <div class="text-center mb-4">
                    <p class="text-muted mb-1">We sent a verification code to</p>
                    <strong><?php echo htmlspecialchars(maskEmail($_SESSION['setup_email'] ?? '')); ?></strong>
                </div>
                <div class="mb-4">
                    <label class="form-label">OTP Code</label>
                    <input type="text" name="otp" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required autocomplete="off" style="font-size: 2rem; letter-spacing: 8px;">
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg" id="verifyBtn">
                    <span id="verifyBtnText">Verify & Create Super Admin</span>
                    <span id="verifyBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </form>
            <?php endif; ?>

            <p class="text-center mt-3"><a href="<?php echo SITE_URL; ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Website</a></p>
        </div>
    </div>

    <script>
    document.getElementById('setupForm')?.addEventListener('submit', function() {
        document.getElementById('setupBtn').disabled = true;
        document.getElementById('setupBtnText').textContent = 'Sending...';
        document.getElementById('setupBtnSpinner').classList.remove('d-none');
    });
    document.getElementById('otpForm')?.addEventListener('submit', function() {
        document.getElementById('verifyBtn').disabled = true;
        document.getElementById('verifyBtnText').textContent = 'Verifying...';
        document.getElementById('verifyBtnSpinner').classList.remove('d-none');
    });
    </script>
</body>
</html>
