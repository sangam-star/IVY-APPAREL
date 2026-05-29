<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/otp.php';
$page_title = 'Forgot Password';

if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$step = 'email';
$maskedEmail = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'send_otp') {
        $email = trim($_POST['email'] ?? '');
        $v = Validator::make(['email' => $email])->email('email');

        if ($v->passes() && checkRateLimit('forgot_' . $email, 3, 60)) {
            global $pdo;
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if (!$stmt->fetch()) {
                $error = 'No account found with this email.';
            } else {
                $otp = generateOTP();
                storeOTP($email, $otp, 'forgot_password');
                $emailSent = sendOTPEmail($email, $otp, 'forgot_password');

                if (!$emailSent && MAIL_USERNAME === 'your-email@gmail.com') {
                    error_log("DEVELOPMENT MODE - OTP for $email: $otp");
                }

                $step = 'reset';
                $maskedEmail = maskEmail($email);
                $_SESSION['reset_email'] = $email;
            }
        } elseif ($v->passes()) {
            $error = 'Too many requests. Please wait.';
        } else {
            $error = 'Please enter a valid email address.';
        }
    } elseif ($action === 'reset_password') {
        requireCSRF();
        $email = $_SESSION['reset_email'] ?? '';
        $otp = trim($_POST['otp'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($email)) {
            $error = 'Session expired. Please start again.';
            $step = 'email';
        } elseif (!preg_match('/^\d{6}$/', $otp)) {
            $error = 'Please enter a valid 6-digit OTP.';
            $step = 'reset';
            $maskedEmail = maskEmail($email);
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
            $step = 'reset';
            $maskedEmail = maskEmail($email);
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
            $step = 'reset';
            $maskedEmail = maskEmail($email);
        } else {
            $result = verifyOTP($email, $otp, 'forgot_password');
            if ($result['success']) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $email]);

                $pdo->prepare("UPDATE otp_verifications SET is_verified = 1 WHERE email = ? AND purpose = 'forgot_password'")
                    ->execute([$email]);

                unset($_SESSION['reset_email']);
                $_SESSION['success'] = 'Password reset successfully. Please login.';
                header('Location: login.php');
                exit;
            } else {
                $error = $result['message'];
                $step = 'reset';
                $maskedEmail = maskEmail($email);
            }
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
                            <i class="bi bi-lock" style="font-size: 3rem;"></i>
                            <h3 class="mt-3">Forgot Password?</h3>
                            <p class="text-muted">Reset your password securely</p>
                        </div>

                        <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <?php if ($step === 'email'): ?>
                        <form method="POST" id="emailForm">
                            <input type="hidden" name="action" value="send_otp">
                            <?php echo csrfField(); ?>
                            <div class="mb-4">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-lg" placeholder="your@email.com" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg" id="sendOtpBtn">
                                <span id="btnText">Send OTP</span>
                                <span id="btnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </form>

                        <?php elseif ($step === 'reset'): ?>
                        <form method="POST" id="resetForm">
                            <input type="hidden" name="action" value="reset_password">
                            <?php echo csrfField(); ?>
                            <div class="text-center mb-4">
                                <p class="text-muted mb-1">Enter the code sent to</p>
                                <strong><?php echo htmlspecialchars($maskedEmail); ?></strong>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">OTP Code</label>
                                <input type="text" name="otp" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required autocomplete="off" style="font-size: 2rem; letter-spacing: 8px;">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control form-control-lg" required minlength="6">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control form-control-lg" required>
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg" id="resetBtn">
                                <span id="resetBtnText">Reset Password</span>
                                <span id="resetBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                            <p class="text-center mt-3">
                                <a href="forgot-password.php" class="text-decoration-none small">Use a different email</a>
                            </p>
                        </form>
                        <?php endif; ?>

                        <p class="text-center mt-4 mb-0">
                            <a href="<?php echo SITE_URL; ?>login.php" class="text-decoration-none">Back to Login</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('emailForm')?.addEventListener('submit', function() {
    document.getElementById('sendOtpBtn').disabled = true;
    document.getElementById('btnText').textContent = 'Sending...';
    document.getElementById('btnSpinner').classList.remove('d-none');
});

document.getElementById('resetForm')?.addEventListener('submit', function() {
    document.getElementById('resetBtn').disabled = true;
    document.getElementById('resetBtnText').textContent = 'Resetting...';
    document.getElementById('resetBtnSpinner').classList.remove('d-none');
});
</script>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
