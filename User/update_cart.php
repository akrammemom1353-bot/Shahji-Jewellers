<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/cart_service.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(is_ajax());
    $action = (string)($_POST['action'] ?? '');
    $key    = (string)($_POST['key'] ?? $_POST['id'] ?? '');
    $qty    = isset($_POST['qty']) ? (int)$_POST['qty'] : null;
} else {
    $action = (string)($_GET['action'] ?? '');
    $key    = (string)($_GET['key'] ?? $_GET['id'] ?? '');
    $qty    = null;
}

if ($key === '') {
    redirect('c.php');
}

$items = cart_get_items();
$currentItem = null;
foreach ($items as $it) {
    if ($it['key'] === $key || (string)$it['product_id'] === $key) {
        $currentItem = $it;
        $key = $it['key'];
        break;
    }
}

if (!$currentItem) {
    redirect('c.php');
}

if ($action === 'inc') {
    $res = cart_update_quantity($key, $currentItem['quantity'] + 1);
} elseif ($action === 'dec') {
    $res = cart_update_quantity($key, $currentItem['quantity'] - 1);
} elseif ($action === 'set' && $qty !== null) {
    $res = cart_update_quantity($key, $qty);
} elseif ($action === 'remove') {
    $res = cart_remove_item($key);
} else {
    $res = ['ok' => false, 'error' => 'Invalid cart action.'];
}

if (!$res['ok']) {
    flash('cart', $res['error'], 'error');
}
redirect('c.php');
