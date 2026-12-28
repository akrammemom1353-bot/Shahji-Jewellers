<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail_service.php';

$admin = require_admin(true);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid method'], 405);
}
require_csrf(true);

$orderId = (int)($_POST['order_id'] ?? 0);
$newStatus = strtolower(trim((string)($_POST['status'] ?? '')));
$note = trim((string)($_POST['note'] ?? 'Updated by admin'));
$allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

if ($orderId <= 0 || !in_array($newStatus, $allowed, true)) {
    json_response(['ok' => false, 'error' => 'Invalid order ID or status'], 422);
}

$conn = get_db();
$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT id, order_code, order_status, customer_name, customer_email FROM orders WHERE id = ? LIMIT 1 FOR UPDATE');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        throw new RuntimeException('Order not found');
    }

    $oldStatus = (string)$order['order_status'];
    $legacyLabel = ucfirst($newStatus);

    $up = $conn->prepare('UPDATE orders SET order_status = ?, status = ? WHERE id = ?');
    $up->bind_param('ssi', $newStatus, $legacyLabel, $orderId);
    $up->execute();
    $up->close();

    // Restore stock once when transitioning INTO cancelled from a non-cancelled state
    if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
        $is = $conn->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
        $is->bind_param('i', $orderId);
        $is->execute();
        $ir = $is->get_result();
        $invUp = $conn->prepare('UPDATE inventory SET stock_quantity = stock_quantity + ? WHERE product_id = ?');
        $log = $conn->prepare('INSERT INTO inventory_logs (product_id, change_qty, reason, reference_type, reference_id, created_by_admin_id) VALUES (?, ?, ?, ?, ?, ?)');
        $adminId = (int)$admin['id'];
        $rt = 'order_cancel';
        $rsn = 'Order cancelled (' . $order['order_code'] . ')';
        while ($row = $ir->fetch_assoc()) {
            $pid = (int)$row['product_id'];
            $qty = (int)$row['quantity'];
            $invUp->bind_param('ii', $qty, $pid);
            $invUp->execute();
            $log->bind_param('iisiii', $pid, $qty, $rsn, $rt, $orderId, $adminId);
            $log->execute();
        }
        $is->close(); $invUp->close(); $log->close();
    }

    // Record history
    if ($oldStatus !== $newStatus) {
        $adminId = (int)$admin['id'];
        $sh = $conn->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, note, changed_by_admin_id) VALUES (?, ?, ?, ?, ?)');
        $sh->bind_param('isssi', $orderId, $oldStatus, $newStatus, $note, $adminId);
        $sh->execute();
        $sh->close();
    }

    $conn->commit();
    if ($oldStatus !== $newStatus && !empty($order['customer_email'])) {
        send_order_status_email($order, $newStatus, $note);
    }
    json_response(['ok' => true, 'status' => $newStatus, 'old_status' => $oldStatus]);
} catch (Throwable $e) {
    $conn->rollback();
    json_response(['ok' => false, 'error' => $e->getMessage()], 500);
}
