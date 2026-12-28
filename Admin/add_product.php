<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(true);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid method'], 405);
}
require_csrf(true);

$name = trim((string)($_POST['name'] ?? ''));
$price = (float)($_POST['price'] ?? 0);
$category = trim((string)($_POST['category'] ?? ''));

if ($name === '' || $price <= 0 || empty($_FILES['image']['name'])) {
    json_response(['ok' => false, 'error' => 'Name, price, and image are required.'], 422);
}

$up = validate_and_upload_image($_FILES['image']);
if (!$up['ok']) {
    json_response(['ok' => false, 'error' => $up['error']], 422);
}

$conn = get_db();
$slug = slugify($name) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
$sku = 'SHJ-' . strtoupper(bin2hex(random_bytes(3)));
$stmt = $conn->prepare('INSERT INTO products (sku, name, slug, category, price, image, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
$stmt->bind_param('ssssds', $sku, $name, $slug, $category, $price, $up['filename']);
if ($stmt->execute()) {
    $pid = (int)$conn->insert_id;
    $conn->query("INSERT IGNORE INTO inventory (product_id, stock_quantity) VALUES ({$pid}, 10)");
    $img = $conn->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary) VALUES (?, ?, ?, 1)');
    $img->bind_param('iss', $pid, $up['filename'], $name);
    $img->execute();
    $img->close();
    $stmt->close();
    json_response(['ok' => true, 'id' => $pid]);
}
$err = $stmt->error;
$stmt->close();
json_response(['ok' => false, 'error' => $err], 500);
