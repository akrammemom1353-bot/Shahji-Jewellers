<?php
/**
 * Stripe Webhook Endpoint
 * Configure in Stripe Dashboard -> Developers -> Webhooks:
 *   URL: https://your-domain/User/webhooks/stripe.php
 *   Events: checkout.session.completed, checkout.session.expired
 *   Secret: STRIPE_WEBHOOK_SECRET in .env
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/mail_service.php';
require_once __DIR__ . '/../../includes/payment_service.php';

header('Content-Type: application/json');

$rawBody = file_get_contents('php://input') ?: '';
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (!StripeGateway::verifyWebhookSignature($rawBody, $sigHeader)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = json_decode($rawBody, true);
$type = (string)($event['type'] ?? '');
$obj = $event['data']['object'] ?? [];
$sessionId = (string)($obj['id'] ?? '');
$orderId = (int)($obj['metadata']['order_id'] ?? $obj['client_reference_id'] ?? 0);
$paymentIntent = (string)($obj['payment_intent'] ?? $sessionId);

if ($orderId > 0) {
    if ($type === 'checkout.session.completed' && ($obj['payment_status'] ?? '') === 'paid') {
        $gw = new StripeGateway();
        mark_order_paid($orderId, 'stripe', $paymentIntent, 'stripe', $gw->isTestMode(), [
            'stripe_session_id' => $sessionId,
            'verified_via'      => 'webhook',
        ]);
    } elseif ($type === 'checkout.session.expired') {
        $conn = get_db();
        $up = $conn->prepare("UPDATE payments SET status = 'failed' WHERE order_id = ? AND status = 'pending'");
        $up->bind_param('i', $orderId);
        $up->execute();
        $up->close();
    }
}

echo json_encode(['ok' => true]);
