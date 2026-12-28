<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';
require_once __DIR__ . '/../includes/mail_service.php';
require_once __DIR__ . '/../includes/payment_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}
require_csrf();

$conn = get_db();
$user = current_user();
$uid  = $user ? (int)$user['id'] : null;

// Duplicate submission protection via idempotency key
$idempotencyKey = trim((string)($_POST['idempotency_key'] ?? ''));
if ($idempotencyKey !== '') {
    $dup = $conn->prepare('SELECT id, payment_method, payment_status FROM orders WHERE idempotency_key = ? LIMIT 1');
    $dup->bind_param('s', $idempotencyKey);
    $dup->execute();
    $existing = $dup->get_result()->fetch_assoc();
    $dup->close();

    if ($existing) {
        $eid = (int)$existing['id'];
        $_SESSION['last_order_id'] = $eid;
        if ($existing['payment_method'] === 'TEST' && $existing['payment_status'] === 'pending') {
            redirect('demo_pay.php?order_id=' . $eid);
        }
        redirect('order_success.php?order_id=' . $eid);
    }
}

$items = cart_get_items();
if (empty($items)) {
    flash('cart', 'Your cart is empty.', 'error');
    redirect('c.php');
}

// Server-side input validation
$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$city    = trim((string)($_POST['city'] ?? ''));
$state   = trim((string)($_POST['state'] ?? ''));
$postal  = trim((string)($_POST['postal_code'] ?? ''));
$notes   = trim((string)($_POST['notes'] ?? ''));
$payment = strtoupper(trim((string)($_POST['payment'] ?? 'COD')));

if ($payment !== 'TEST' && $payment !== 'COD') {
    $payment = 'COD';
}

if (strlen($name) < 2 || $address === '' || $city === '' || $state === '' || $postal === '') {
    flash('cart', 'Please fill in all required shipping address fields.', 'error');
    redirect('checkout.php');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('cart', 'Please enter a valid email address.', 'error');
    redirect('checkout.php');
}
if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
    flash('cart', 'Please enter a valid phone number.', 'error');
    redirect('checkout.php');
}

$fullAddress = trim($address . ', ' . $city . ', ' . $state . ' - ' . $postal);
$couponCode = $_SESSION['applied_coupon'] ?? null;

$conn->begin_transaction();

try {
    // 1. Lock and verify stock & authoritative prices inside transaction
    $subtotal = 0.0;
    $lockedItems = [];
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $stmt = $conn->prepare('
            SELECT p.id, p.sku, p.name, p.price, p.image, p.is_active,
                   COALESCE(i.stock_quantity, 0) AS stock_quantity
            FROM products p
            LEFT JOIN inventory i ON i.product_id = p.id
            WHERE p.id = ?
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || (int)$row['is_active'] !== 1) {
            throw new RuntimeException("Product '{$it['name']}' is no longer available.");
        }
        $stock = (int)$row['stock_quantity'];
        if ($stock < $qty) {
            throw new RuntimeException("Insufficient stock for '{$row['name']}'. Only {$stock} left.");
        }

        $unitPrice = round((float)$row['price'], 2);
        $lineTotal = round($unitPrice * $qty, 2);
        $subtotal += $lineTotal;

        $lockedItems[] = [
            'product_id'     => $pid,
            'product_sku'    => (string)($row['sku'] ?? ''),
            'product_name'   => (string)$row['name'],
            'variant_label'  => (string)($it['variant'] ?? ''),
            'image_snapshot' => (string)($row['image'] ?? ''),
            'product_price'  => $unitPrice,
            'quantity'       => $qty,
            'line_total'     => $lineTotal,
        ];
    }

    // 2. Re-validate coupon & totals server-side inside transaction
    $subtotal = round($subtotal, 2);
    $discount = 0.0;
    $appliedCouponCode = null;
    $appliedCouponId = null;

    if (!empty($couponCode)) {
        $cv = validate_coupon((string)$couponCode, $subtotal);
        if ($cv['ok']) {
            $discount = (float)$cv['discount'];
            $appliedCouponCode = (string)$cv['code'];
            $appliedCouponId = (int)$cv['coupon']['id'];
        }
    }

    $taxable = max(0.0, round($subtotal - $discount, 2));
    $gstRate = (float)app_config('gst_rate', 3);
    $tax = round($taxable * ($gstRate / 100.0), 2);
    $flatShip = (float)app_config('shipping_flat_fee', 199);
    $freeThreshold = (float)app_config('free_shipping_threshold', 25000);
    $shipping = ($taxable >= $freeThreshold) ? 0.0 : $flatShip;
    $grandTotal = round($taxable + $tax + $shipping, 2);

    $paymentStatus = ($payment === 'COD') ? 'cod_pending' : 'pending';
    $orderStatus = 'pending';
    $legacyStatus = 'Pending';
    $idemOrNull = $idempotencyKey !== '' ? $idempotencyKey : null;
    $firstName = $lockedItems[0]['product_name'] ?? null;

    // 3. Insert order
    $ordStmt = $conn->prepare('
        INSERT INTO orders (
            user_id, idempotency_key, customer_name, customer_email, customer_phone,
            customer_address, shipping_city, shipping_state, shipping_postal_code,
            payment_method, payment_status, order_status, product_name,
            subtotal_amount, discount_amount, coupon_code, shipping_amount, tax_amount, total_amount,
            price, status, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ordStmt->bind_param(
        'issssssssssssddsddddss',
        $uid, $idemOrNull, $name, $email, $phone,
        $fullAddress, $city, $state, $postal,
        $payment, $paymentStatus, $orderStatus, $firstName,
        $subtotal, $discount, $appliedCouponCode, $shipping, $tax, $grandTotal,
        $grandTotal, $legacyStatus, $notes
    );
    if (!$ordStmt->execute()) {
        throw new RuntimeException('Could not create order record.');
    }
    $orderId = (int)$conn->insert_id;
    $ordStmt->close();

    $orderCode = generate_order_code($orderId);
    $upCode = $conn->prepare('UPDATE orders SET order_code = ? WHERE id = ?');
    $upCode->bind_param('si', $orderCode, $orderId);
    $upCode->execute();
    $upCode->close();

    // 4. Insert order_items snapshots & deduct stock
    $oiStmt = $conn->prepare('
        INSERT INTO order_items (order_id, product_id, product_sku, product_name, variant_label, image_snapshot, product_price, quantity, line_total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $invStmt = $conn->prepare('UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE product_id = ? AND stock_quantity >= ?');
    $logStmt = $conn->prepare('INSERT INTO inventory_logs (product_id, change_qty, reason, reference_type, reference_id) VALUES (?, ?, ?, ?, ?)');

    foreach ($lockedItems as $li) {
        $oiStmt->bind_param(
            'iissssdid',
            $orderId, $li['product_id'], $li['product_sku'], $li['product_name'],
            $li['variant_label'], $li['image_snapshot'], $li['product_price'],
            $li['quantity'], $li['line_total']
        );
        if (!$oiStmt->execute()) {
            throw new RuntimeException('Could not save order items.');
        }

        $q = (int)$li['quantity'];
        $pid = (int)$li['product_id'];
        $invStmt->bind_param('iii', $q, $pid, $q);
        $invStmt->execute();
        if ($invStmt->affected_rows === 0) {
            throw new RuntimeException("Stock changed while ordering '{$li['product_name']}'. Please retry.");
        }

        $neg = -$q;
        $reason = 'Order placed (' . $orderCode . ')';
        $refType = 'order';
        $logStmt->bind_param('iissi', $pid, $neg, $reason, $refType, $orderId);
        $logStmt->execute();
    }
    $oiStmt->close();
    $invStmt->close();
    $logStmt->close();

    // 5. Increment coupon usage count if applied
    if ($appliedCouponId !== null) {
        $cpUp = $conn->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?');
        $cpUp->bind_param('i', $appliedCouponId);
        $cpUp->execute();
        $cpUp->close();
    }

    // 6. Status history entry
    $note = ($payment === 'TEST') ? 'Order created; awaiting demo/test payment.' : 'Order placed with Cash on Delivery.';
    $sh = $conn->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, note) VALUES (?, NULL, ?, ?)');
    $sh->bind_param('iss', $orderId, $orderStatus, $note);
    $sh->execute();
    $sh->close();

    // 7. Create payment record via provider-neutral gateway
    $gw = get_payment_gateway();
    $provider = ($payment === 'COD') ? 'cod' : $gw->providerName();
    $isTest = ($payment === 'COD') ? 0 : ($gw->isTestMode() ? 1 : 0);
    $providerOrdId = null;
    $payStatus = ($payment === 'COD') ? 'cod_pending' : 'pending';
    $currency = (string)app_config('currency_code', 'INR');
    $method = ($payment === 'COD') ? 'COD' : 'pending_selection';

    $redirectTarget = 'order_success.php?order_id=' . $orderId;
    if ($payment === 'TEST') {
        $intent = $gw->createPaymentIntent([
            'id'             => $orderId,
            'order_code'     => $orderCode,
            'customer_email' => $email,
            'total_amount'   => $grandTotal,
        ]);
        if (!$intent['ok']) {
            throw new RuntimeException($intent['error'] ?? 'Could not initialize payment gateway.');
        }
        $providerOrdId = $intent['provider_order_id'] ?? null;
        $redirectTarget = (string)($intent['redirect_url'] ?? ('demo_pay.php?order_id=' . $orderId));
    }

    $payStmt = $conn->prepare('
        INSERT INTO payments (order_id, provider, provider_order_id, method, amount, currency, status, is_test)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $payStmt->bind_param('isssdssi', $orderId, $provider, $providerOrdId, $method, $grandTotal, $currency, $payStatus, $isTest);
    $payStmt->execute();
    $payStmt->close();

    $conn->commit();

    // Send confirmation email immediately for COD orders (online orders send after payment verification)
    if ($payment === 'COD') {
        send_order_confirmation_email([
            'order_code'       => $orderCode,
            'customer_name'    => $name,
            'customer_email'   => $email,
            'customer_address' => $fullAddress,
            'subtotal_amount'  => $subtotal,
            'discount_amount'  => $discount,
            'coupon_code'      => $appliedCouponCode,
            'shipping_amount'  => $shipping,
            'tax_amount'       => $tax,
            'total_amount'     => $grandTotal,
        ], $lockedItems, false);
    }

    // Clear cart & rotate idempotency key after successful commit
    cart_clear();
    rotate_idempotency_key('checkout');

    // Allow session access to confirmation / payment page for guest & logged-in user
    $_SESSION['last_order_id'] = $orderId;
    if (!isset($_SESSION['owned_order_ids']) || !is_array($_SESSION['owned_order_ids'])) {
        $_SESSION['owned_order_ids'] = [];
    }
    $_SESSION['owned_order_ids'][] = $orderId;

    redirect($redirectTarget);

} catch (Throwable $e) {
    $conn->rollback();
    error_log('save_order.php failed: ' . $e->getMessage());
    flash('cart', $e->getMessage() ?: 'Could not place your order. Please try again.', 'error');
    redirect('checkout.php');
}
