<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(true);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid method'], 405);
}
require_csrf(true);

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    json_response(['ok' => false, 'error' => 'Invalid product ID'], 422);
}

$conn = get_db();
$res = $conn->query("SELECT image_path FROM product_images WHERE product_id = {$id}");
if ($res) {
    while ($r = $res->fetch_assoc()) safe_delete_upload($r['image_path']);
}
$stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
$stmt->close();

json_response(['ok' => $ok]);
