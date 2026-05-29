<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/esewa.php';
requireLogin();

$order_id = (int)($_GET['order_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    header('Location: profile.php?tab=orders');
    exit;
}

$stmt = $pdo->prepare("SELECT oi.*, p.image FROM order_items oi LEFT JOIN (SELECT product_id, MIN(image) as image FROM product_images GROUP BY product_id) p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

$transaction_uuid = 'ESEWA-' . $order['id'] . '-' . bin2hex(random_bytes(8));
$product_code = ESEWA_MERCHANT_ID;

$payment_data = [
    'total_amount' => formatEsewaAmount($order['total']),
    'transaction_uuid' => $transaction_uuid,
    'product_code' => $product_code
];

$signature = generateEsewaSignature($payment_data);

$pdo->prepare("UPDATE orders SET esewa_txn_id = ?, esewa_status = 'initiated' WHERE id = ?")
    ->execute([$transaction_uuid, $order['id']]);

// Log pending transaction
logEsewaTransaction($order['id'], $_SESSION['user_id'], $payment_data, 'pending', $transaction_uuid);

$csrf_token = bin2hex(random_bytes(32));
$_SESSION['esewa_csrf'] = $csrf_token;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eSewa Payment - Ivy Apparel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: linear-gradient(135deg, #e8edf3 0%, #d5dce6 100%); font-family: 'Segoe UI', Tahoma, sans-serif; min-height: 100vh; display: flex; align-items: center; }

        .payment-wrap { max-width: 900px; margin: 30px auto; width: 100%; padding: 0 20px; }
        .payment-card { background: #fff; border-radius: 24px; box-shadow: 0 20px 60px rgba(0,0,0,0.12); overflow: hidden; display: flex; flex-wrap: wrap; }

        .payment-left { flex: 1; min-width: 320px; padding: 40px; }
        .payment-right { width: 300px; background: #f8fafc; padding: 40px 30px; border-left: 1px solid #e9edf2; }

        .merchant-header { display: flex; align-items: center; gap: 14px; margin-bottom: 30px; }
        .merchant-logo { width: 50px; height: 50px; background: linear-gradient(135deg, #60b246, #4a8f35); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 24px; font-weight: 800; }
        .merchant-info h5 { font-weight: 700; color: #1a1a2e; margin: 0; font-size: 16px; }
        .merchant-info small { color: #888; font-size: 12px; }

        .step-indicator { display: flex; gap: 8px; margin-bottom: 30px; }
        .step-dot { flex: 1; height: 4px; border-radius: 4px; background: #e0e0e0; transition: all 0.4s; }
        .step-dot.active { background: #60b246; }
        .step-dot.done { background: #60b246; }

        .step-content { display: none; animation: fadeIn 0.4s ease; }
        .step-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .step-content h4 { font-size: 20px; font-weight: 700; color: #1a1a2e; margin-bottom: 6px; }
        .step-content p.step-desc { color: #888; font-size: 14px; margin-bottom: 24px; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #444; margin-bottom: 6px; }
        .form-group .input-wrap { position: relative; }
        .form-group .input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #999; font-size: 16px; }
        .form-group input, .form-group select { width: 100%; padding: 12px 14px 12px 42px; border: 2px solid #e0e0e0; border-radius: 12px; font-size: 15px; transition: all 0.2s; background: #fff; }
        .form-group input:focus, .form-group select:focus { border-color: #60b246; outline: none; box-shadow: 0 0 0 3px rgba(96,178,70,0.12); }

        .btn-primary-custom { background: linear-gradient(135deg, #60b246, #4a8f35); color: #fff; border: none; padding: 14px 28px; border-radius: 12px; font-size: 16px; font-weight: 700; width: 100%; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(96,178,70,0.3); color: #fff; }
        .btn-primary-custom:disabled { opacity: 0.6; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-outline-custom { background: #fff; color: #444; border: 2px solid #e0e0e0; padding: 12px 28px; border-radius: 12px; font-size: 15px; font-weight: 600; cursor: pointer; transition: all 0.2s; width: 100%; }
        .btn-outline-custom:hover { border-color: #60b246; color: #60b246; }

        .spinner-overlay { display: none; position: fixed; inset: 0; background: rgba(255,255,255,0.85); z-index: 9999; justify-content: center; align-items: center; flex-direction: column; }
        .spinner-overlay.show { display: flex; }
        .spinner-box { text-align: center; }
        .spinner-ring { width: 60px; height: 60px; border: 4px solid #e0e0e0; border-top-color: #60b246; border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 20px; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner-box h5 { font-weight: 700; color: #1a1a2e; }
        .spinner-box p { color: #888; font-size: 14px; }

        .payment-right h5 { font-size: 15px; font-weight: 700; color: #1a1a2e; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 2px solid #e9edf2; }
        .summary-item { display: flex; gap: 12px; margin-bottom: 14px; align-items: flex-start; }
        .summary-item img { width: 48px; height: 48px; border-radius: 10px; object-fit: cover; background: #eee; }
        .summary-item .si-info { flex: 1; }
        .summary-item .si-info h6 { font-size: 13px; font-weight: 600; margin: 0; color: #333; }
        .summary-item .si-info small { color: #999; font-size: 11px; }
        .summary-total { border-top: 2px solid #e9edf2; padding-top: 16px; margin-top: 16px; }
        .summary-total .st-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #666; }
        .summary-total .st-row.grand { font-size: 18px; font-weight: 700; color: #1a1a2e; border-top: 1px solid #e0e0e0; padding-top: 12px; margin-top: 8px; }

        .secure-badge { display: flex; align-items: center; gap: 8px; justify-content: center; margin-top: 20px; color: #888; font-size: 12px; }
        .secure-badge i { font-size: 16px; }

        @media (max-width: 768px) {
            .payment-left, .payment-right { width: 100%; min-width: unset; }
            .payment-right { border-left: none; border-top: 1px solid #e9edf2; }
        }
    </style>
</head>
<body>

<div class="payment-wrap">
    <div class="payment-card">
        <!-- Left Side -->
        <div class="payment-left">
            <div class="merchant-header">
                <div class="merchant-logo">eS</div>
                <div class="merchant-info">
                    <h5>eSewa Payment Gateway</h5>
                    <small>Merchant: Ivy Apparel</small>
                </div>
            </div>

            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step-dot active" id="stepDot1"></div>
                <div class="step-dot" id="stepDot2"></div>
                <div class="step-dot" id="stepDot3"></div>
            </div>

            <!-- Step 1: Login -->
            <div class="step-content active" id="step1">
                <h4>Login to eSewa</h4>
                <p class="step-desc">Enter your eSewa ID to continue payment</p>
                <div class="form-group">
                    <label>eSewa ID / Mobile Number</label>
                    <div class="input-wrap">
                        <i class="bi bi-phone"></i>
                        <input type="text" id="esewaId" placeholder="98XXXXXXXX">
                    </div>
                </div>
                <button class="btn-primary-custom" onclick="goToStep(2)">
                    Continue <i class="bi bi-arrow-right"></i>
                </button>
            </div>

            <!-- Step 2: Confirm & Pay -->
            <div class="step-content" id="step2">
                <h4>Confirm Payment</h4>
                <p class="step-desc">Review details before making payment</p>
                <div style="background:#f8fafc;border-radius:14px;padding:18px;margin-bottom:20px;">
                    <div class="d-flex justify-content-between mb-2"><span style="color:#888;">eSewa ID</span><span class="fw-bold" id="confirmEsewaId">---</span></div>
                    <div class="d-flex justify-content-between mb-2"><span style="color:#888;">Order</span><span class="fw-bold"><?php echo htmlspecialchars($order['order_number']); ?></span></div>
                    <div class="d-flex justify-content-between mb-2"><span style="color:#888;">Amount</span><span class="fw-bold" style="color:#60b246;font-size:18px;">RS <?php echo number_format($order['total'], 2); ?></span></div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-outline-custom" onclick="goToStep(1)" style="flex:1;"><i class="bi bi-arrow-left"></i> Back</button>
                    <button class="btn-primary-custom" onclick="processPayment()" style="flex:2;">
                        Pay RS <?php echo number_format($order['total'], 2); ?> <i class="bi bi-lock-fill"></i>
                    </button>
                </div>
            </div>

            <div class="secure-badge">
                <i class="bi bi-shield-check"></i> Secured by eSewa <span style="color:#ddd;margin:0 8px;">|</span> <i class="bi bi-lock"></i> 256-bit SSL
            </div>
        </div>

        <!-- Right Side - Order Summary -->
        <div class="payment-right">
            <h5><i class="bi bi-receipt me-2"></i>Order Summary</h5>
            <?php foreach ($items as $item): ?>
            <div class="summary-item">
                <img src="<?php echo UPLOADS_URL; ?>products/<?php echo htmlspecialchars($item['image'] ?? 'placeholder.svg'); ?>" alt="">
                <div class="si-info">
                    <h6><?php echo htmlspecialchars($item['product_name']); ?></h6>
                    <small>x<?php echo $item['quantity']; ?> &middot; RS <?php echo number_format($item['price'], 2); ?></small>
                </div>
                <span style="font-weight:600;font-size:14px;">RS <?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
            <?php endforeach; ?>
            <div class="summary-total">
                <div class="st-row"><span>Subtotal</span><span>RS <?php echo number_format($order['subtotal'], 2); ?></span></div>
                <?php if ($order['discount'] > 0): ?>
                <div class="st-row text-success"><span>Discount</span><span>-RS <?php echo number_format($order['discount'], 2); ?></span></div>
                <?php endif; ?>
                <div class="st-row grand"><span>Total</span><span>RS <?php echo number_format($order['total'], 2); ?></span></div>
            </div>
        </div>
    </div>
</div>

<!-- Processing Overlay -->
<div class="spinner-overlay" id="processingOverlay">
    <div class="spinner-box" id="processingState">
        <div class="spinner-ring"></div>
        <h5>Redirecting to eSewa...</h5>
        <p>Please wait while we redirect you to eSewa payment gateway</p>
    </div>
</div>

<form id="esewaForm" action="<?php echo ESEWA_URL; ?>" method="POST" style="display:none;">
    <input type="hidden" name="amount" value="<?php echo $payment_data['total_amount']; ?>">
    <input type="hidden" name="tax_amount" value="0">
    <input type="hidden" name="total_amount" value="<?php echo $payment_data['total_amount']; ?>">
    <input type="hidden" name="transaction_uuid" value="<?php echo $payment_data['transaction_uuid']; ?>">
    <input type="hidden" name="product_code" value="<?php echo $product_code; ?>">
    <input type="hidden" name="product_service_charge" value="0">
    <input type="hidden" name="product_delivery_charge" value="0">
    <input type="hidden" name="success_url" value="<?php echo ESEWA_SUCCESS_URL; ?>">
    <input type="hidden" name="failure_url" value="<?php echo ESEWA_FAILURE_URL; ?>">
    <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
    <input type="hidden" name="signature" value="<?php echo $signature; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
</form>

<script>
let currentStep = 1;

function goToStep(step) {
    document.querySelectorAll('.step-content').forEach(el => el.classList.remove('active'));
    document.getElementById('step' + step).classList.add('active');
    document.querySelectorAll('.step-dot').forEach((dot, i) => {
        dot.classList.toggle('active', i < step);
        dot.classList.toggle('done', i < step);
    });
    currentStep = step;

    if (step === 2) {
        const id = document.getElementById('esewaId').value || 'Not provided';
        document.getElementById('confirmEsewaId').textContent = id;
    }
}

function processPayment() {
    const overlay = document.getElementById('processingOverlay');
    overlay.classList.add('show');
    document.getElementById('esewaForm').submit();
}
</script>
</body>
</html>
