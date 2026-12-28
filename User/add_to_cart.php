<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$isJson = is_ajax() || (($_POST['format'] ?? $_GET['format'] ?? '') === 'json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isJson) {
        require_csrf(true);
    } else {
        require_csrf(false);
    }
    $id      = (int)($_POST['product_id'] ?? $_POST['id'] ?? 0);
    $qty     = max(1, (int)($_POST['qty'] ?? 1));
    $variant = trim((string)($_POST['variant'] ?? ''));
    $buy     = !empty($_POST['buy']);
} else {
    // Legacy GET link support
    $id      = (int)($_GET['id'] ?? 0);
    $qty     = max(1, (int)($_GET['qty'] ?? 1));
    $variant = trim((string)($_GET['variant'] ?? ''));
    $buy     = !empty($_GET['buy']);
}

if ($id <= 0) {
    if ($isJson) json_response(['ok' => false, 'error' => 'Invalid product ID.'], 422);
    redirect('collection.php');
}

$res = cart_add_item($id, $qty, $variant);

if ($isJson) {
    json_response($res, $res['ok'] ? 200 : 422);
}

if (!$res['ok']) {
    flash('cart', $res['error'], 'error');
    redirect(safe_back_url('collection.php'));
}

if ($buy) {
    redirect('c.php');
}
flash('cart', 'Product added to your cart.', 'ok');
redirect(safe_back_url('collection.php'));
