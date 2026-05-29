<?php
// ============================================
// eSewa Payment Gateway Configuration (v2)
// ============================================

define('ESEWA_MERCHANT_ID', getenv('ESEWA_MERCHANT_ID') ?: 'MERCHANT_ID');
define('ESEWA_SECRET_KEY', getenv('ESEWA_SECRET_KEY') ?: '8gBm/:&EnhH.1/q');
define('ESEWA_ENVIRONMENT', getenv('ESEWA_ENVIRONMENT') ?: 'test');

if (ESEWA_ENVIRONMENT === 'test') {
    define('ESEWA_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
    define('ESEWA_STATUS_URL', 'https://rc-epay.esewa.com.np/api/epay/transaction/status/');
    define('ESEWA_TEST_MODE', true);
} else {
    define('ESEWA_URL', 'https://esewa.com.np/epay/main');
    define('ESEWA_STATUS_URL', 'https://esewa.com.np/epay/transaction/status/');
    define('ESEWA_TEST_MODE', false);
}

define('ESEWA_SUCCESS_URL', SITE_URL . 'esewa-verify.php');
define('ESEWA_FAILURE_URL', SITE_URL . 'esewa-verify.php');

function formatEsewaAmount($amount) {
    return rtrim(rtrim(number_format((float)$amount, 2, '.', ''), '0'), '.');
}

function generateEsewaSignature($data) {
    $amount = formatEsewaAmount($data['total_amount']);
    $message = "total_amount={$amount},transaction_uuid={$data['transaction_uuid']},product_code={$data['product_code']}";
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));
}

function verifyEsewaCallback($data) {
    $signature = $data['signature'] ?? '';
    $expected = generateEsewaSignature([
        'total_amount' => $data['total_amount'] ?? 0,
        'transaction_uuid' => $data['transaction_uuid'] ?? '',
        'product_code' => $data['product_code'] ?? '',
    ]);
    return hash_equals($expected, $signature);
}

function verifyEsewaTransaction($transactionCode, $totalAmount) {
    $url = ESEWA_STATUS_URL . '?product_code=' . ESEWA_MERCHANT_ID . '&total_amount=' . formatEsewaAmount($totalAmount) . '&transaction_code=' . $transactionCode;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) return false;
    
    $result = json_decode($response, true);
    return $result && ($result['status'] === 'COMPLETE' || $result['status'] === 'completed');
}

function logEsewaTransaction($orderId, $userId, $data, $status, $txnCode = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO esewa_transactions (order_id, user_id, amount, transaction_code, status, signature, request_data, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $orderId,
        $userId,
        $data['total_amount'] ?? 0,
        $txnCode,
        $status,
        $data['signature'] ?? '',
        json_encode($data),
        $_SERVER['REMOTE_ADDR'] ?? '',
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
    return $pdo->lastInsertId();
}
