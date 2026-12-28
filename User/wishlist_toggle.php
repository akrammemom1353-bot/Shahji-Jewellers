<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid method'], 405);
}
require_csrf(true);

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'redirect' => 'Login_singup.php', 'error' => 'Please log in first.'], 401);
}

$pid = (int)($_POST['product_id'] ?? 0);
if ($pid <= 0) {
    json_response(['ok' => false, 'error' => 'Invalid product.'], 422);
}

$conn = get_db();
$uid = (int)$user['id'];

$chk = $conn->prepare('SELECT id FROM wishlists WHERE user_id = ? AND product_id = ? LIMIT 1');
$chk->bind_param('ii', $uid, $pid);
$chk->execute();
$exists = $chk->get_result()->fetch_assoc();
$chk->close();

if ($exists) {
    $del = $conn->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?');
    $del->bind_param('ii', $uid, $pid);
    $del->execute();
    $del->close();
    $wishlisted = false;
} else {
    $ins = $conn->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)');
    $ins->bind_param('ii', $uid, $pid);
    $ins->execute();
    $ins->close();
    $wishlisted = true;
}

json_response(['ok' => true, 'wishlisted' => $wishlisted, 'count' => wishlist_count()]);
