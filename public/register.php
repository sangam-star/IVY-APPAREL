<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/otp.php';
$page_title = 'Register';

if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

$step = 'register';
$error = '';

if (!($_POST['action'] ?? '') && !($_SESSION['reg_email'] ?? '')) {
    unset($_SESSION['reg_name'], $_SESSION['reg_email'], $_SESSION['reg_password']);
}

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
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = 'Password must contain uppercase, lowercase, and a number.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $pdo->prepare("SELECT id, deleted_at FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $existing = $stmt->fetch();
            if ($existing && !$existing['deleted_at']) {
                $error = 'Email already registered.';
            } elseif (!checkRateLimit('register_otp_' . $email, 3, 60)) {
                $error = 'Too many requests. Please wait.';
            } else {
                if ($existing && $existing['deleted_at']) {
                    $_SESSION['reg_reactivate'] = $existing['id'];
                }
                $otp = generateOTP();
                storeOTP($email, $otp, 'register');
                $emailSent = sendOTPEmail($email, $otp, 'register');

                if (!$emailSent && MAIL_USERNAME === 'your-email@gmail.com') {
                    error_log("DEVELOPMENT MODE - OTP for $email: $otp");
                }

                $_SESSION['reg_name'] = $name;
                $_SESSION['reg_email'] = $email;
                $_SESSION['reg_password'] = password_hash($password, PASSWORD_DEFAULT);
                $step = 'verify';
            }
        }
    } elseif ($action === 'verify_otp') {
        requireCSRF();
        $email = $_SESSION['reg_email'] ?? '';
        $otp = trim($_POST['otp'] ?? '');
        $name = $_SESSION['reg_name'] ?? '';
        $password_hash = $_SESSION['reg_password'] ?? '';

        if (empty($email) || empty($name) || empty($password_hash)) {
            $error = 'Session expired. Please register again.';
unset($_SESSION['reg_name'], $_SESSION['reg_email'], $_SESSION['reg_password'], $_SESSION['reg_reactivate']);
        } elseif (!preg_match('/^\d{6}$/', $otp)) {
            $error = 'Please enter a valid 6-digit OTP.';
            $step = 'verify';
        } else {
            $result = verifyOTP($email, $otp, 'register');
            if ($result['success']) {
                $reactivate_id = $_SESSION['reg_reactivate'] ?? null;
                if ($reactivate_id) {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ?, role = 'user', deleted_at = NULL, status = 'active', is_active = 1 WHERE id = ? AND email = ?");
                    $stmt->execute([$name, $password_hash, $reactivate_id, $email]);
                    $user_id = $reactivate_id;
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
                    $stmt->execute([$name, $email, $password_hash]);
                    $user_id = $pdo->lastInsertId();
                }

                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user';

                unset($_SESSION['reg_name'], $_SESSION['reg_email'], $_SESSION['reg_password'], $_SESSION['reg_reactivate']);
                $_SESSION['success'] = 'Account created successfully!';
                header('Location: profile.php');
                exit;
            } else {
                $error = $result['message'];
                $step = 'verify';
            }
        }
    }
}

if (($_SESSION['reg_email'] ?? '') && $step !== 'verify') {
    $step = 'verify';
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
                            <h3>Create Account</h3>
                            <p class="text-muted">Join Ivy Apparel today</p>
                        </div>

                        <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <?php if ($step === 'register'): ?>
                        <form method="POST" id="registerForm">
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
                                <input type="password" name="password" class="form-control form-control-lg" id="regPassword" required>
                                <div class="mt-2" id="passwordStrength">
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar" id="strengthBar" role="progressbar" style="width: 0%;"></div>
                                    </div>
                                    <small class="text-muted" id="strengthText"></small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control form-control-lg" required>
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg" id="registerBtn">
                                <span id="regBtnText">Send Verification Code</span>
                                <span id="regBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </form>

                        <?php elseif ($step === 'verify'): ?>
                        <form method="POST" id="otpForm">
                            <input type="hidden" name="action" value="verify_otp">
                            <?php echo csrfField(); ?>
                            <div class="text-center mb-4">
                                <p class="text-muted mb-1">We sent a verification code to</p>
                                <strong><?php echo htmlspecialchars(maskEmail($_SESSION['reg_email'] ?? '')); ?></strong>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">OTP Code</label>
                                <input type="text" name="otp" class="form-control form-control-lg text-center" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required autocomplete="off" style="font-size: 2rem; letter-spacing: 8px;">
                            </div>
                            <button type="submit" class="btn btn-dark w-100 btn-lg" id="verifyBtn">
                                <span id="verifyBtnText">Verify Email & Create Account</span>
                                <span id="verifyBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>
                        </form>
                        <?php endif; ?>

                        <p class="text-center mt-4 mb-0">
                            Already have an account? <a href="<?php echo SITE_URL; ?>login.php" class="text-decoration-none">Sign In</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('regPassword')?.addEventListener('input', function() {
    const val = this.value;
    const bar = document.getElementById('strengthBar');
    const text = document.getElementById('strengthText');
    let score = 0;

    if (val.length >= 6) score += 25;
    if (val.length >= 10) score += 25;
    if (/[A-Z]/.test(val)) score += 20;
    if (/[a-z]/.test(val)) score += 15;
    if (/[0-9]/.test(val)) score += 15;
    if (/[^A-Za-z0-9]/.test(val)) score += 10;

    score = Math.min(100, score);

    bar.style.width = score + '%';
    if (score < 40) {
        bar.className = 'progress-bar bg-danger';
        text.textContent = 'Weak';
    } else if (score < 70) {
        bar.className = 'progress-bar bg-warning';
        text.textContent = 'Medium';
    } else {
        bar.className = 'progress-bar bg-success';
        text.textContent = 'Strong';
    }
});

document.getElementById('registerForm')?.addEventListener('submit', function() {
    document.getElementById('registerBtn').disabled = true;
    document.getElementById('regBtnText').textContent = 'Sending...';
    document.getElementById('regBtnSpinner').classList.remove('d-none');
});

document.getElementById('otpForm')?.addEventListener('submit', function() {
    document.getElementById('verifyBtn').disabled = true;
    document.getElementById('verifyBtnText').textContent = 'Verifying...';
    document.getElementById('verifyBtnSpinner').classList.remove('d-none');
});
</script>

<?php include_once __DIR__ . '/../app/views/footer.php'; ?>
