<?php
// ============================================
// OTP SYSTEM - Generate, Store, Verify
// ============================================

require_once __DIR__ . '/../config/mail.php';

const OTP_LENGTH = 6;
const OTP_EXPIRY_MINUTES = 5;
const OTP_MAX_ATTEMPTS = 5;
const OTP_RESEND_COOLDOWN = 30; // seconds

function generateOTP() {
    $otp = '';
    for ($i = 0; $i < OTP_LENGTH; $i++) {
        $otp .= random_int(0, 9);
    }
    return $otp;
}

function hashOTP($otp) {
    return hash('sha256', $otp);
}

function storeOTP($email, $otp, $purpose = 'login', $userId = null) {
    global $pdo;
    
    $otpHash = hashOTP($otp);
    $expiresAt = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));
    
    // Expire old unverified OTPs for this email+purpose
    $pdo->prepare("UPDATE otp_verifications SET is_verified = 1 WHERE email = ? AND purpose = ? AND is_verified = 0")
        ->execute([$email, $purpose]);
    
    $stmt = $pdo->prepare("INSERT INTO otp_verifications (user_id, email, otp_hash, purpose, max_attempts, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $email, $otpHash, $purpose, OTP_MAX_ATTEMPTS, $expiresAt]);
    
    return $pdo->lastInsertId();
}

function verifyOTP($email, $otp, $purpose = 'login') {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE email = ? AND purpose = ? AND is_verified = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$email, $purpose]);
    $record = $stmt->fetch();
    
    if (!$record) {
        return ['success' => false, 'message' => 'No valid OTP found. Request a new one.'];
    }
    
    // Increment attempts
    $newAttempts = $record['attempts'] + 1;
    $pdo->prepare("UPDATE otp_verifications SET attempts = ? WHERE id = ?")
        ->execute([$newAttempts, $record['id']]);
    
    if ($newAttempts > OTP_MAX_ATTEMPTS) {
        $pdo->prepare("UPDATE otp_verifications SET is_verified = 1 WHERE id = ?")->execute([$record['id']]);
        return ['success' => false, 'message' => 'Too many failed attempts. Request a new OTP.'];
    }
    
    // Verify hash
    if (!hash_equals($record['otp_hash'], hashOTP($otp))) {
        return ['success' => false, 'message' => 'Invalid OTP code.'];
    }
    
    // Mark as verified
    $pdo->prepare("UPDATE otp_verifications SET is_verified = 1, verified_at = NOW() WHERE id = ?")
        ->execute([$record['id']]);
    
    return ['success' => true, 'message' => 'OTP verified successfully.', 'user_id' => $record['user_id']];
}

function sendLoginOTP($email) {
    global $pdo;
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, name, status FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'message' => 'No account found with this email.'];
    }
    if ($user['status'] === 'blocked') {
        return ['success' => false, 'message' => 'Your account has been blocked. Contact support.'];
    }
    
    // Check rate limit (1 OTP per 30 seconds)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM otp_verifications WHERE email = ? AND purpose = 'login' AND is_verified = 0 AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->execute([$email, OTP_RESEND_COOLDOWN]);
    if ($stmt->fetchColumn() > 0) {
        return ['success' => false, 'message' => 'Please wait ' . OTP_RESEND_COOLDOWN . ' seconds before requesting a new OTP.'];
    }
    
    $otp = generateOTP();
    storeOTP($email, $otp, 'login', $user['id']);
    
    // Send OTP via email
    $emailSent = sendOTPEmail($email, $otp, 'login');
    
    if (!$emailSent && MAIL_USERNAME === 'your-email@gmail.com') {
        // In development/test mode, log OTP instead
        error_log("DEVELOPMENT MODE - OTP for $email: $otp");
    }
    
    return ['success' => true, 'message' => 'OTP sent to your email.', 'email' => maskEmail($email)];
}

function maskEmail($email) {
    $parts = explode('@', $email);
    $name = $parts[0];
    $masked = substr($name, 0, 2) . str_repeat('*', max(0, strlen($name) - 2));
    return $masked . '@' . $parts[1];
}
