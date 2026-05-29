<?php
require_once __DIR__ . '/../app/config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($product_id && $rating >= 1 && $rating <= 5) {
        $check = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
        $check->execute([$product_id, $_SESSION['user_id']]);
        if ($check->fetch()) {
            $_SESSION['error'] = 'You have already reviewed this product.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$product_id, $_SESSION['user_id'], $rating, $comment]);
            $pdo->prepare("INSERT INTO notifications (type, title, message, link) VALUES ('review', 'New Product Review', 'A new review needs your approval.', '" . ADMIN_URL . "pages/reviews.php')")->execute();
            $_SESSION['success'] = 'Review submitted! It will appear after approval.';
        }
    } else {
        $_SESSION['error'] = 'Please select a rating and try again.';
    }
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'shop.php'));
exit;
