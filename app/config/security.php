<?php
// ============================================
// SECURITY HELPERS - CSRF, Rate Limiting, XSS
// ============================================

// --- CSRF Protection ---
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    // Regenerate token after 2 hours
    if (time() - $_SESSION['csrf_token_time'] > 7200) {
        generateCSRFToken();
    }
    return true;
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

function requireCSRF() {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!validateCSRFToken($token)) {
        $_SESSION['error'] = 'Security token expired. Please try again.';
        $redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: ' . $redirect);
        exit;
    }
}

// --- Rate Limiting ---
function checkRateLimit($key, $maxAttempts = 5, $windowSeconds = 300) {
    $storageKey = 'rate_limit_' . $key;
    $attempts = $_SESSION[$storageKey]['attempts'] ?? 0;
    $firstAttempt = $_SESSION[$storageKey]['first_attempt'] ?? 0;
    
    // Reset if window expired
    if (time() - $firstAttempt > $windowSeconds) {
        $_SESSION[$storageKey] = ['attempts' => 1, 'first_attempt' => time()];
        return true;
    }
    
    if ($attempts >= $maxAttempts) {
        $retryAfter = $windowSeconds - (time() - $firstAttempt);
        $_SESSION['error'] = "Too many attempts. Please try again in {$retryAfter} seconds.";
        return false;
    }
    
    $_SESSION[$storageKey]['attempts'] = $attempts + 1;
    return true;
}

function resetRateLimit($key) {
    unset($_SESSION['rate_limit_' . $key]);
}

// --- Input Sanitization ---
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return strtolower($filename);
}

function stripXSS($input) {
    if (is_array($input)) {
        return array_map('stripXSS', $input);
    }
    // Remove script tags and event handlers
    $input = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $input);
    $input = preg_replace('/\bon\w+\s*=\s*["\'][^"\']*["\']/i', '', $input);
    $input = preg_replace('/javascript\s*:/i', '', $input);
    return $input;
}

// --- SQL Injection Prevention (additional layer) ---
function detectSQLInjection($input) {
    if (is_array($input)) {
        foreach ($input as $val) {
            if (detectSQLInjection($val)) return true;
        }
        return false;
    }
    $patterns = [
        '/\bUNION\b/i', '/\bSELECT\b.*\bFROM\b/i',
        '/\bDROP\b/i', '/\bDELETE\b.*\bFROM\b/i',
        '/\bINSERT\b.*\bINTO\b/i', '/\bOR\s+1\s*=\s*1/i',
        '/\bADMIN\b/i', '/--\s*$/', '/\bSLEEP\b/i',
        '/\bLOAD_FILE\b/i', '/\bINTO\s+OUTFILE\b/i'
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $input)) return true;
    }
    return false;
}

// --- IP/Device Tracking ---
function getClientIP() {
    $headers = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ips = explode(',', $_SERVER[$header]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '127.0.0.1';
}

function getDeviceInfo() {
    return [
        'ip' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'device' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? '',
        'browser' => $_SERVER['HTTP_SEC_CH_UA'] ?? '',
    ];
}

// --- Secure Cookie helper ---
function setSecureCookie($name, $value, $expiry = 0) {
    setcookie($name, $value, [
        'expires' => $expiry,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}
