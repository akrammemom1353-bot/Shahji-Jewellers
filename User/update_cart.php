<?php
session_start();
include("../db_connect.php");

if (!isset($_GET['action']) || !isset($_GET['id'])) {
    header('Location: c.php');
    exit;
}

$action = $_GET['action'];
$id = (int)$_GET['id'];

if (!isset($_SESSION['cart'][$id])) {
    // try to find by string key
    foreach ($_SESSION['cart'] as $k => $v) {
        if ((int)$v['id'] === $id) { $id = $k; break; }
    }
}

if (!isset($_SESSION['cart'][$id])) {
    header('Location: c.php'); exit;
}

if ($action === 'inc') {
    $_SESSION['cart'][$id]['qty'] = isset($_SESSION['cart'][$id]['qty']) ? $_SESSION['cart'][$id]['qty'] + 1 : 2;
} elseif ($action === 'dec') {
    if (isset($_SESSION['cart'][$id]['qty']) && $_SESSION['cart'][$id]['qty'] > 1) {
        $_SESSION['cart'][$id]['qty']--;
    }
} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$id]);
}

header('Location: c.php');
exit;
?>
