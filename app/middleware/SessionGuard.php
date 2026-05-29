<?php

class SessionGuard {
    const INACTIVITY_TIMEOUT = 900;
    const REMEMBER_ME_LIFETIME = 2592000;

    public static function init() {
        if (!self::hasSessionMeta()) return;
        if (isset($_SESSION['_end_session'])) {
            unset($_SESSION['_end_session']);
        }
        self::validateIntegrity();
        if (self::isInactive()) {
            self::expire('Session expired due to inactivity. Please login again.');
        }
        self::touch();
    }

    public static function hasSessionMeta(): bool {
        return isset($_SESSION['session_meta']['login_time']);
    }

    public static function isInactive(): bool {
        if (!self::hasSessionMeta()) return false;
        $now = time();
        $last = $_SESSION['session_meta']['last_activity'] ?? $now;
        return ($now - $last) > self::INACTIVITY_TIMEOUT;
    }

    public static function touch() {
        $_SESSION['session_meta']['last_activity'] = time();
    }

    public static function validateIntegrity() {
        $storedId = $_SESSION['session_meta']['session_id'] ?? null;
        if ($storedId && $storedId !== session_id()) {
            self::expire('Session hijacking detected.');
        }
    }

    public static function setLoginSession($role, $remember = false) {
        session_regenerate_id(true);
        $_SESSION['session_meta'] = [
            'login_time' => time(),
            'last_activity' => time(),
            'session_id' => session_id(),
            'user_role' => $role,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ];
        if ($remember) {
            $p = session_get_cookie_params();
            setcookie(session_name(), session_id(), time() + self::REMEMBER_ME_LIFETIME, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
    }

    public static function expire($message = 'Session expired') {
        $isAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;
        $_SESSION = [];
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['error'] = $message;
        header('Location: ' . ($isAdmin ? 'login.php' : SITE_URL . 'login.php'));
        exit;
    }
}
