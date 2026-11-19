<?php
include "db_connect.php";

header('Content-Type: application/json; charset=utf-8');

$sql = "SELECT * FROM products ORDER BY id DESC";
$result = $conn->query($sql);

if ($result === false) {
    http_response_code(500);
    echo json_encode(["error" => "Query failed", "details" => $conn->error]);
    exit;
}

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

echo json_encode($products);
?>
