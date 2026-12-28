<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/cart_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('c.php');
}
require_csrf();

$action = (string)($_POST['action'] ?? 'apply');
$returnTo = (($_POST['return_to'] ?? '') === 'checkout') ? 'checkout.php' : 'c.php';

if ($action === 'remove') {
    unset($_SESSION['applied_coupon']);
    flash('cart', 'Coupon removed.', 'info');
    redirect($returnTo);
}

$code = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
$items = cart_get_items();
$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['line_total'];
}

$cv = validate_coupon($code, $subtotal);
if (!$cv['ok']) {
    unset($_SESSION['applied_coupon']);
    flash('cart', $cv['error'], 'error');
} else {
    $_SESSION['applied_coupon'] = $cv['code'];
    flash('cart', "Coupon {$cv['code']} applied! You saved " . format_inr($cv['discount']) . '.', 'ok');
}
redirect($returnTo);
