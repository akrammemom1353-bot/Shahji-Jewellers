<?php
$oid = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
header('Location: order_success.php' . ($oid > 0 ? '?order_id=' . $oid : ''));
exit;
