<?php
session_start();
include("db_connect.php");

if (!isset($_GET['id'])) {
    die("Product ID not received");
}

$id = intval($_GET['id']);

// Fetch product from database
$sql = "SELECT * FROM products WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    die("Product not found");
}

$product = $result->fetch_assoc();

// Start cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// If product already exists → increase qty
if (isset($_SESSION['cart'][$id])) {
    $_SESSION['cart'][$id]['qty'] += 1;
} else {
    $_SESSION['cart'][$id] = [
        "id" => $product['id'],
        "name" => $product['name'],
        "price" => $product['price'],
        "image" => $product['image'],
        "qty" => 1
    ];
}

// Redirect to cart page
// Redirect: if 'buy' param is present, go to server cart page `c.php`, otherwise back to collection
$buy = isset($_GET['buy']) ? (int)$_GET['buy'] : 0;
if ($buy) {
    header("Location: c.php");
} else {
    // send back to collection or wherever the request originated
    $back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'collection.php';
    header("Location: " . $back);
}
exit;
?>
