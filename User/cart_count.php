<?php
session_start();
header('Content-Type: application/json');
$count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $ci) {
        $count += isset($ci['qty']) ? (int)$ci['qty'] : (isset($ci['quantity']) ? (int)$ci['quantity'] : 1);
    }
}
echo json_encode(['count' => $count]);
exit;

?>
