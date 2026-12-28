<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Provider-neutral payment gateway interface.
 */
interface PaymentGatewayInterface
{
    public function providerName(): string;
    public function isTestMode(): bool;
    public function isConfigured(): bool;
    public function createPaymentIntent(array $order): array;
}

/**
 * Safe mock / demo payment gateway used when no live provider credentials are configured.
 * Always flags payments with is_test = true so demo transactions are never misrepresented as real charges.
 */
class MockPaymentGateway implements PaymentGatewayInterface
{
    public function providerName(): string { return 'mock'; }
    public function isTestMode(): bool { return true; }
    public function isConfigured(): bool { return true; }

    public function createPaymentIntent(array $order): array
    {
        return [
            'ok'                => true,
            'provider'          => $this->providerName(),
            'is_test'           => true,
            'provider_order_id' => 'demo_ord_' . strtoupper(bin2hex(random_bytes(6))),
            'amount'            => (float)$order['total_amount'],
            'currency'          => (string)app_config('currency_code', 'INR'),
            'redirect_url'      => 'demo_pay.php?order_id=' . (int)$order['id'],
        ];
    }
}

/**
 * Razorpay live/test gateway adapter using native cURL + HMAC-SHA256 verification.
 * Activates when PAYMENT_PROVIDER=razorpay and RAZORPAY_KEY_ID + RAZORPAY_KEY_SECRET are set in .env.
 */
class RazorpayGateway implements PaymentGatewayInterface
{
    public function providerName(): string { return 'razorpay'; }

    public function isTestMode(): bool
    {
        return strpos((string)app_config('razorpay_key_id', ''), 'rzp_test_') === 0;
    }

    public function isConfigured(): bool
    {
        return app_config('razorpay_key_id', '') !== ''
            && app_config('razorpay_key_secret', '') !== '';
    }

    public function createPaymentIntent(array $order): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Razorpay credentials are missing in .env.'];
        }

        $keyId = (string)app_config('razorpay_key_id');
        $keySecret = (string)app_config('razorpay_key_secret');
        $amountPaise = (int)round(((float)$order['total_amount']) * 100);
        $currency = strtoupper((string)app_config('currency_code', 'INR'));

        $payload = json_encode([
            'amount'   => $amountPaise,
            'currency' => $currency,
            'receipt'  => (string)($order['order_code'] ?? ('SHJ-' . $order['id'])),
            'notes'    => ['order_id' => (string)$order['id']],
        ]);

        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
            error_log("Razorpay order create failed ({$httpCode}): {$curlErr} {$resp}");
            return ['ok' => false, 'error' => 'Could not initialize Razorpay checkout. Please try again.'];
        }

        $data = json_decode((string)$resp, true);
        if (empty($data['id'])) {
            return ['ok' => false, 'error' => 'Invalid response from Razorpay API.'];
        }

        return [
            'ok'                => true,
            'provider'          => 'razorpay',
            'is_test'           => $this->isTestMode(),
            'provider_order_id' => (string)$data['id'],
            'amount'            => (float)$order['total_amount'],
            'currency'          => $currency,
            'redirect_url'      => 'razorpay_checkout.php?order_id=' . (int)$order['id'],
        ];
    }

    public static function verifyPaymentSignature(string $rzpOrderId, string $rzpPaymentId, string $signature): bool
    {
        $secret = (string)app_config('razorpay_key_secret', '');
        if ($secret === '' || $rzpOrderId === '' || $rzpPaymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public static function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        $secret = (string)app_config('razorpay_webhook_secret', '');
        if ($secret === '' || $signatureHeader === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signatureHeader);
    }
}

/**
 * Stripe Checkout Sessions adapter using native cURL + HMAC-SHA256 webhook verification.
 * Activates when PAYMENT_PROVIDER=stripe and STRIPE_PUBLISHABLE_KEY + STRIPE_SECRET_KEY are set in .env.
 */
class StripeGateway implements PaymentGatewayInterface
{
    public function providerName(): string { return 'stripe'; }

    public function isTestMode(): bool
    {
        return strpos((string)app_config('stripe_secret_key', ''), 'sk_test_') === 0;
    }

    public function isConfigured(): bool
    {
        return app_config('stripe_publishable_key', '') !== ''
            && app_config('stripe_secret_key', '') !== '';
    }

    public function createPaymentIntent(array $order): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Stripe credentials are missing in .env.'];
        }

        $secretKey = (string)app_config('stripe_secret_key');
        $amountSmallest = (int)round(((float)$order['total_amount']) * 100);
        $currency = strtolower((string)app_config('currency_code', 'inr'));
        $appUrl = (string)app_config('app_url', 'http://localhost/Shahji-Jewellers-main');
        $orderId = (int)$order['id'];
        $orderCode = (string)($order['order_code'] ?? ('SHJ-' . $orderId));

        $fields = http_build_query([
            'mode'                                 => 'payment',
            'success_url'                          => $appUrl . '/User/order_success.php?order_id=' . $orderId . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'                           => $appUrl . '/User/order_detail.php?id=' . $orderId,
            'client_reference_id'                  => (string)$orderId,
            'customer_email'                       => (string)($order['customer_email'] ?? ''),
            'metadata[order_id]'                   => (string)$orderId,
            'metadata[order_code]'                 => $orderCode,
            'line_items[0][price_data][currency]'  => $currency,
            'line_items[0][price_data][unit_amount]' => $amountSmallest,
            'line_items[0][price_data][product_data][name]' => 'Shahji Jewellers Order ' . $orderCode,
            'line_items[0][quantity]'              => 1,
        ]);

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $fields,
            CURLOPT_USERPWD        => $secretKey . ':',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
            error_log("Stripe session create failed ({$httpCode}): {$curlErr} {$resp}");
            return ['ok' => false, 'error' => 'Could not initialize Stripe checkout. Please try again.'];
        }

        $data = json_decode((string)$resp, true);
        if (empty($data['id']) || empty($data['url'])) {
            return ['ok' => false, 'error' => 'Invalid response from Stripe API.'];
        }

        return [
            'ok'                => true,
            'provider'          => 'stripe',
            'is_test'           => $this->isTestMode(),
            'provider_order_id' => (string)$data['id'],
            'checkout_url'      => (string)$data['url'],
            'amount'            => (float)$order['total_amount'],
            'currency'          => strtoupper($currency),
            'redirect_url'      => (string)$data['url'],
        ];
    }

    public static function verifyWebhookSignature(string $rawBody, string $sigHeader, int $toleranceSec = 300): bool
    {
        $secret = (string)app_config('stripe_webhook_secret', '');
        if ($secret === '' || $sigHeader === '') {
            return false;
        }
        $parts = [];
        foreach (explode(',', $sigHeader) as $item) {
            $kv = explode('=', trim($item), 2);
            if (count($kv) === 2) {
                $parts[$kv[0]][] = $kv[1];
            }
        }
        $ts = $parts['t'][0] ?? '';
        $sigs = $parts['v1'] ?? [];
        if ($ts === '' || empty($sigs) || !ctype_digit($ts)) {
            return false;
        }
        if (abs(time() - (int)$ts) > $toleranceSec) {
            return false;
        }
        $expected = hash_hmac('sha256', $ts . '.' . $rawBody, $secret);
        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }
        return false;
    }
}

/**
 * Mark an order as paid idempotently (safe to call from both redirect verify & webhook).
 */
function mark_order_paid(int $orderId, string $provider, string $providerPaymentId, string $method, bool $isTest, array $meta = []): bool
{
    $conn = get_db();
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT id, order_code, order_status, payment_status, customer_name, customer_email, customer_address, subtotal_amount, discount_amount, coupon_code, shipping_amount, tax_amount, total_amount, price FROM orders WHERE id = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            $conn->rollback();
            return false;
        }
        if ($order['payment_status'] === 'paid') {
            $conn->commit();
            return true; // Idempotent: already marked paid
        }

        $metaJson = json_encode($meta);
        $isTestInt = $isTest ? 1 : 0;
        $pUp = $conn->prepare("UPDATE payments SET provider = ?, provider_payment_id = ?, method = ?, status = 'paid', is_test = ?, meta_json = ?, paid_at = NOW() WHERE order_id = ?");
        $pUp->bind_param('sssisi', $provider, $providerPaymentId, $method, $isTestInt, $metaJson, $orderId);
        $pUp->execute();
        $pUp->close();

        $oldStatus = (string)$order['order_status'];
        $newStatus = ($oldStatus === 'pending') ? 'confirmed' : $oldStatus;
        $methodLabel = strtoupper($provider) . ($isTest ? ' (TEST)' : '');
        $legacyStatus = ucfirst($newStatus);

        $oUp = $conn->prepare("UPDATE orders SET payment_status = 'paid', order_status = ?, status = ?, payment_method = ? WHERE id = ?");
        $oUp->bind_param('sssi', $newStatus, $legacyStatus, $methodLabel, $orderId);
        $oUp->execute();
        $oUp->close();

        $note = strtoupper($provider) . " payment verified (ref: {$providerPaymentId})" . ($isTest ? ' [test mode]' : '');
        $sh = $conn->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, note) VALUES (?, ?, ?, ?)');
        $sh->bind_param('isss', $orderId, $oldStatus, $newStatus, $note);
        $sh->execute();
        $sh->close();

        $conn->commit();

        // Send confirmation email (best-effort, never rolls back payment)
        if (function_exists('send_order_confirmation_email')) {
            $items = $conn->query("SELECT * FROM order_items WHERE order_id = {$orderId}")->fetch_all(MYSQLI_ASSOC);
            send_order_confirmation_email($order, $items, $isTest);
        }
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('mark_order_paid failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Resolve active payment gateway from .env PAYMENT_PROVIDER.
 * Falls back safely to MockPaymentGateway if live credentials are missing.
 */
function get_payment_gateway(): PaymentGatewayInterface
{
    $provider = app_config('payment_provider', 'mock');
    if ($provider === 'razorpay') {
        $gw = new RazorpayGateway();
        if ($gw->isConfigured()) return $gw;
    } elseif ($provider === 'stripe') {
        $gw = new StripeGateway();
        if ($gw->isConfigured()) return $gw;
    }
    return new MockPaymentGateway();
}

function payment_provider_status(): array
{
    $requested = app_config('payment_provider', 'mock');
    $gw = get_payment_gateway();
    return [
        'requested'  => $requested,
        'active'     => $gw->providerName(),
        'is_test'    => $gw->isTestMode(),
        'configured' => $gw->isConfigured(),
        'label'      => $gw->providerName() === 'mock'
            ? 'Test / Demo Payment Mode (no real money charged)'
            : strtoupper($gw->providerName()) . ($gw->isTestMode() ? ' Test Mode' : ' Live Gateway'),
    ];
}
