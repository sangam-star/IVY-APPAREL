<?php
session_name('PHPSESSID');
session_start();
require_once __DIR__ . '/../app/config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['active' => false, 'redirect' => SITE_URL . 'login.php']);
    exit;
}

if (!empty($_SESSION['_end_session'])) {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => SITE_URL . 'login.php', 'reason' => 'tab_close']);
    exit;
}

if (SessionGuard::hasSessionMeta()) {
    $storedId = $_SESSION['session_meta']['session_id'] ?? null;
    if ($storedId && $storedId !== session_id()) {
        session_destroy();
        echo json_encode(['active' => false, 'redirect' => SITE_URL . 'login.php', 'reason' => 'hijack']);
        exit;
    }
}

if (SessionGuard::isInactive()) {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => SITE_URL . 'login.php', 'reason' => 'inactivity']);
    exit;
}

SessionGuard::touch();

global $pdo;
$stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['status'] === 'blocked') {
    session_destroy();
    echo json_encode(['active' => false, 'redirect' => SITE_URL . 'login.php', 'reason' => 'Account blocked']);
    exit;
}

echo json_encode(['active' => true]);
