<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(true);

$conn = get_db();
$res = $conn->query("
    SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.id
    ORDER BY p.id DESC
");
$products = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
json_response($products);
