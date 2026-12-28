<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mail_service.php';
require_once __DIR__ . '/../includes/payment_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}
require_csrf();

$orderId = (int)($_POST['order_id'] ?? 0);
$rzpOrderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
$rzpPaymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
$rzpSignature = trim((string)($_POST['razorpay_signature'] ?? ''));

if ($orderId <= 0 || !RazorpayGateway::verifyPaymentSignature($rzpOrderId, $rzpPaymentId, $rzpSignature)) {
    flash('cart', 'Payment signature verification failed. Please contact support if money was debited.', 'error');
    redirect('order_detail.php?id=' . $orderId);
}

$gw = new RazorpayGateway();
mark_order_paid($orderId, 'razorpay', $rzpPaymentId, 'razorpay', $gw->isTestMode(), [
    'razorpay_order_id' => $rzpOrderId,
    'verified_via'      => 'checkout_callback',
]);

redirect('order_success.php?order_id=' . $orderId);
