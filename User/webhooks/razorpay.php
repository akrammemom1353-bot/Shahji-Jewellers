<?php
/**
 * Razorpay Webhook Endpoint
 * Configure in Razorpay Dashboard -> Webhooks:
 *   URL: https://your-domain/User/webhooks/razorpay.php
 *   Events: payment.captured, payment.failed
 *   Secret: RAZORPAY_WEBHOOK_SECRET in .env
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/mail_service.php';
require_once __DIR__ . '/../../includes/payment_service.php';

header('Content-Type: application/json');

$rawBody = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!RazorpayGateway::verifyWebhookSignature($rawBody, $signature)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = json_decode($rawBody, true);
$eventType = (string)($event['event'] ?? '');
$payment = $event['payload']['payment']['entity'] ?? [];
$rzpOrderId = (string)($payment['order_id'] ?? '');
$rzpPaymentId = (string)($payment['id'] ?? '');
$method = (string)($payment['method'] ?? 'razorpay');

if ($rzpOrderId !== '') {
    $conn = get_db();
    $stmt = $conn->prepare("SELECT order_id FROM payments WHERE provider = 'razorpay' AND provider_order_id = ? LIMIT 1");
    $stmt->bind_param('s', $rzpOrderId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $orderId = (int)$row['order_id'];
        if ($eventType === 'payment.captured') {
            $gw = new RazorpayGateway();
            mark_order_paid($orderId, 'razorpay', $rzpPaymentId, $method, $gw->isTestMode(), [
                'razorpay_order_id' => $rzpOrderId,
                'verified_via'      => 'webhook',
            ]);
        } elseif ($eventType === 'payment.failed') {
            $up = $conn->prepare("UPDATE payments SET status = 'failed', provider_payment_id = ? WHERE order_id = ? AND status = 'pending'");
            $up->bind_param('si', $rzpPaymentId, $orderId);
            $up->execute();
            $up->close();
        }
    }
}

echo json_encode(['ok' => true]);
