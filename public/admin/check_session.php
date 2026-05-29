<?php
session_name('ADMINSESSID');
session_set_cookie_params(0);
ini_set('session.gc_maxlifetime', 900);
session_start();
require_once __DIR__ . '/../../app/config/database.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['active' => false, 'redirect' => ADMIN_URL . 'login.php']);
    exit;
}

if (!empty($_SESSION['_end_session'])) {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => ADMIN_URL . 'login.php', 'reason' => 'tab_close']);
    exit;
}

if (SessionGuard::hasSessionMeta()) {
    $storedId = $_SESSION['session_meta']['session_id'] ?? null;
    if ($storedId && $storedId !== session_id()) {
        session_destroy();
        echo json_encode(['active' => false, 'redirect' => ADMIN_URL . 'login.php', 'reason' => 'hijack']);
        exit;
    }
}

if (SessionGuard::isInactive()) {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => ADMIN_URL . 'login.php', 'reason' => 'inactivity']);
    exit;
}

SessionGuard::touch();

global $pdo;
$stmt = $pdo->prepare("SELECT status, deleted_at, is_active FROM users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin || $admin['deleted_at'] !== null || !$admin['is_active'] || in_array($admin['status'], ['blocked', 'inactive'])) {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => ADMIN_URL . 'login.php', 'reason' => 'Account ' . ($admin ? $admin['status'] : 'deleted')]);
    exit;
}

echo json_encode(['active' => true]);
