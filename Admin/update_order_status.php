<?php
header('Content-Type: application/json');

// Try to include the DB connect file from Admin or parent folder
$dbPath1 = __DIR__ . '/db_connect.php';
$dbPath2 = __DIR__ . '/../db_connect.php';
if (file_exists($dbPath1)) {
    include $dbPath1;
} elseif (file_exists($dbPath2)) {
    include $dbPath2;
} else {
    echo json_encode(['ok'=>false,'error'=>'db_connect_missing']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'invalid_method']); exit;
}

$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$status_val = isset($_POST['status_val']) ? $_POST['status_val'] : '';
if (!$order_id || ($status_val !== 'yes' && $status_val !== 'no')) {
    echo json_encode(['ok'=>false,'error'=>'invalid_params']); exit;
}

$status = $status_val === 'yes' ? 'Completed' : 'Pending';
// Use mysqli_real_escape_string after ensuring $conn exists
if (!isset($conn)) {
    echo json_encode(['ok'=>false,'error'=>'db_conn_missing']); exit;
}
$q = sprintf("UPDATE orders SET status='%s' WHERE id=%d", mysqli_real_escape_string($conn, $status), $order_id);
if (mysqli_query($conn, $q)) {
    echo json_encode(['ok'=>true,'status'=>$status]);
} else {
    echo json_encode(['ok'=>false,'error'=>mysqli_error($conn)]);
}

?>
