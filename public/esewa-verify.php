<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/esewa.php';
require_once __DIR__ . '/../app/config/mail.php';

// eSewa v2 sends callback data as base64-encoded JSON in a 'data' field
// Data can arrive via POST (server callback) or GET (browser redirect)
$data_raw = $_REQUEST['data'] ?? $_POST['data'] ?? $_GET['data'] ?? '';
if (!$data_raw) {
    $oid_raw = $_GET['oid'] ?? '';
    if (preg_match('/\?data=(.+)$/', $oid_raw, $m)) {
        $data_raw = $m[1];
    }
}

$callbackData = [];
if ($data_raw) {
    $decoded = base64_decode($data_raw, true);
    if ($decoded !== false) {
        $callbackData = json_decode($decoded, true) ?: [];
    }
}

// Extract order_id from the transaction_uuid (format: ESEWA-<order_id>-<random>)
$order_id = 0;
if (!empty($callbackData['transaction_uuid'])) {
    $parts = explode('-', $callbackData['transaction_uuid']);
    $order_id = (int)($parts[1] ?? 0);
}

if (!$order_id) {
    $_SESSION['error'] = 'Invalid order reference.';
    header('Location: ' . SITE_URL . 'profile.php?tab=orders');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error'] = 'Order not found.';
    header('Location: ' . SITE_URL . 'profile.php?tab=orders');
    exit;
}

$status = $callbackData['status'] ?? '';

if ($status === 'COMPLETE') {
    $fields = explode(',', $callbackData['signed_field_names'] ?? '');
    $message_parts = [];
    foreach ($fields as $field) {
        $field = trim($field);
        $message_parts[] = $field . '=' . ($callbackData[$field] ?? '');
    }
    $message = implode(',', $message_parts);
    $expected_signature = base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
    $signatureValid = !empty($callbackData['signature']) && hash_equals($expected_signature, $callbackData['signature']);
    
    $txn_code = $callbackData['transaction_code'] ?? '';
    
    logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'callback_received', $txn_code ?: 'no_txn_code');
    
    if (!$signatureValid) {
        $pdo->prepare("UPDATE orders SET esewa_status = 'failed' WHERE id = ?")->execute([$order_id]);
        logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'signature_failed');
        $_SESSION['error'] = 'Invalid payment signature. Please contact support.';
    } elseif (!$txn_code) {
        $pdo->prepare("UPDATE orders SET esewa_status = 'failed' WHERE id = ?")->execute([$order_id]);
        logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'no_txn_code');
        $_SESSION['error'] = 'Missing transaction code from eSewa. Please contact support.';
    } else {
        $verified = ESEWA_TEST_MODE || verifyEsewaTransaction($txn_code, $callbackData['total_amount'] ?? 0);
        
        if ($verified || ESEWA_TEST_MODE) {
            $pdo->prepare("UPDATE orders SET payment_status = 'paid', esewa_status = 'completed', esewa_txn_id = COALESCE(?, esewa_txn_id), order_status = 'confirmed' WHERE id = ? AND payment_status != 'paid' AND payment_status != 'completed'")
                ->execute([$txn_code, $order_id]);
            
            logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'completed', $txn_code);
            
            $pdo->prepare("UPDATE payments SET payment_status = 'completed', transaction_id = ?, paid_at = NOW() WHERE order_id = ?")
                ->execute([$txn_code, $order_id]);
            
            $userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $userStmt->execute([$order['user_id']]);
            $user = $userStmt->fetch();
            if ($user) {
                sendPaymentConfirmationEmail($order, $user, $txn_code);
            }
            
            createNotification('payment', 'Payment Completed', 'Payment for order #' . $order['order_number'] . ' completed via eSewa.', ADMIN_URL . 'orders.php');
            
            $_SESSION['success'] = 'Payment successful! Order #' . $order['order_number'] . ' has been confirmed.';
        } else {
            $pdo->prepare("UPDATE orders SET esewa_status = 'failed' WHERE id = ?")->execute([$order_id]);
            logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'verify_failed');
            $_SESSION['error'] = 'Payment verification with eSewa failed. Please contact support.';
        }
    }
} else {
    // Payment failed or cancelled
    $pdo->prepare("UPDATE orders SET esewa_status = 'failed' WHERE id = ? AND esewa_status != 'completed'")->execute([$order_id]);
    logEsewaTransaction($order_id, $order['user_id'], $callbackData, 'cancelled');
    $_SESSION['error'] = 'Payment was cancelled or failed. Please try again.';
}

header('Location: ' . SITE_URL . 'profile.php?tab=orders');
exit;
