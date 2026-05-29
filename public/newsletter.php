<?php
require_once __DIR__ . '/../app/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();

    $email = trim($_POST['email'] ?? '');

    if (isLoggedIn() && $email !== ($_SESSION['user_email'] ?? '')) {
        $_SESSION['error'] = 'You can only subscribe with your own email address.';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit;
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE email = ?");
        $stmt->execute([$email]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO subscribers (email) VALUES (?)")->execute([$email]);
            $_SESSION['success'] = 'Thank you for subscribing!';
        } else {
            $_SESSION['info'] = 'You are already subscribed!';
        }
    } else {
        $_SESSION['error'] = 'Invalid email address';
    }
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
