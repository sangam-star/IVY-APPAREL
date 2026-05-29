<?php
// ============================================
// EMAIL CONFIGURATION - PHPMailer
// ============================================

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
define('MAIL_PORT', getenv('MAIL_PORT') ?: 587);
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: 'your-email@gmail.com');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: 'your-app-password');
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'noreply@ivyapparel.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'Ivy Apparel');
define('MAIL_ENCRYPTION', getenv('MAIL_ENCRYPTION') ?: 'tls');

function sendEmail($to, $subject, $htmlBody, $textBody = '') {
    try {
        return sendViaPHPMailer($to, $subject, $htmlBody, $textBody);
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage());

        return sendViaNativeMail($to, $subject, $htmlBody, $textBody);
    }
}

function sendViaPHPMailer($to, $subject, $htmlBody, $textBody = '') {
    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 0;
    $mail->Debugoutput = 'html';

    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USERNAME;
    $mail->Password = MAIL_PASSWORD;
    $mail->SMTPSecure = MAIL_ENCRYPTION;
    $mail->Port = MAIL_PORT;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($to);
    $mail->addReplyTo(MAIL_FROM, MAIL_FROM_NAME);

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $htmlBody;
    $mail->AltBody = $textBody ?: strip_tags($htmlBody);

    return $mail->send();
}

 
function sendOTPEmail($email, $otp, $purpose = 'login') {
    $purposeLabels = [
        'login' => 'Login to your account',
        'register' => 'Verify your email',
        'forgot_password' => 'Reset your password',
        'payment' => 'Confirm your payment',
        'admin_login' => 'Admin login verification',
    ];
    $label = $purposeLabels[$purpose] ?? 'Verify your identity';

    $html = '
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px;">
        <div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
            <div style="background: #2c3e50; padding: 30px; text-align: center;">
                <h1 style="color: #fff; margin: 0; font-size: 24px;">Ivy Apparel</h1>
                <p style="color: #aaa; margin: 5px 0 0; font-size: 14px;">Premium Fashion Store</p>
            </div>
            <div style="padding: 40px 30px;">
                <h2 style="color: #333; margin-top: 0; font-size: 20px;">Your One-Time Password</h2>
                <p style="color: #666; font-size: 15px; line-height: 1.6;">
                    Use the following OTP to <strong>' . $label . '</strong>. This code expires in <strong>5 minutes</strong>.
                </p>
                <div style="text-align: center; margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; border: 2px dashed #2c3e50;">
                    <span style="font-size: 42px; font-weight: bold; color: #2c3e50; letter-spacing: 10px;">' . $otp . '</span>
                </div>
                <p style="color: #999; font-size: 13px; line-height: 1.5;">
                    If you did not request this code, please ignore this email. Never share your OTP with anyone.
                </p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 25px 0;">
                <p style="color: #bbb; font-size: 12px; text-align: center;">
                    &copy; ' . date('Y') . ' Ivy Apparel. All rights reserved.<br>
                    This is an automated message, please do not reply.
                </p>
            </div>
        </div>
    </body>
    </html>';

    return sendEmail($email, $label . ' - Ivy Apparel OTP', $html, "Your OTP is: $otp. It expires in 5 minutes.");
}

function sendOrderConfirmationEmail($order, $user) {
    $html = '
    <div style="font-family: Arial; max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 30px;">
        <h2>Order Confirmed!</h2>
        <p>Dear ' . htmlspecialchars($user['name']) . ',</p>
        <p>Your order <strong>#' . htmlspecialchars($order['order_number']) . '</strong> has been placed successfully.</p>
        <p>Total: RS ' . number_format($order['total'], 2) . '</p>
        <p>We will notify you when your order ships.</p>
    </div>';
    return sendEmail($user['email'], 'Order Confirmed - Ivy Apparel', $html);
}

function sendPaymentConfirmationEmail($order, $user, $txnId) {
    $html = '
    <div style="font-family: Arial; max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 30px;">
        <h2>Payment Successful!</h2>
        <p>Dear ' . htmlspecialchars($user['name']) . ',</p>
        <p>Your payment of <strong>RS ' . number_format($order['total'], 2) . '</strong> for order <strong>#' . htmlspecialchars($order['order_number']) . '</strong> has been confirmed.</p>
        <p>Transaction ID: ' . htmlspecialchars($txnId) . '</p>
        <p>Thank you for shopping with Ivy Apparel!</p>
    </div>';
    return sendEmail($user['email'], 'Payment Confirmed - Ivy Apparel', $html);
}
