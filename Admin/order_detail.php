<?php
require_once __DIR__ . '/../includes/admin_layout.php';
require_once __DIR__ . '/../includes/mail_service.php';
$admin = require_admin();
$conn = get_db();

$id = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash('admin', 'Order not found.', 'error');
    redirect('order.php');
}

// Handle inline status update form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    require_csrf();
    $newStatus = strtolower(trim((string)$_POST['new_status']));
    $note = trim((string)($_POST['note'] ?? 'Updated from order detail view'));
    $allowed = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
    if (in_array($newStatus, $allowed, true)) {
        $oldStatus = (string)$order['order_status'];
        $legacy = ucfirst($newStatus);
        $conn->begin_transaction();
        try {
            $up = $conn->prepare('UPDATE orders SET order_status = ?, status = ? WHERE id = ?');
            $up->bind_param('ssi', $newStatus, $legacy, $id);
            $up->execute();
            $up->close();

            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                $is = $conn->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                $is->bind_param('i', $id);
                $is->execute();
                $ir = $is->get_result();
                $invUp = $conn->prepare('UPDATE inventory SET stock_quantity = stock_quantity + ? WHERE product_id = ?');
                while ($row = $ir->fetch_assoc()) {
                    $pid = (int)$row['product_id']; $qty = (int)$row['quantity'];
                    $invUp->bind_param('ii', $qty, $pid);
                    $invUp->execute();
                }
                $is->close(); $invUp->close();
            }

            $aid = (int)$admin['id'];
            $sh = $conn->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, note, changed_by_admin_id) VALUES (?, ?, ?, ?, ?)');
            $sh->bind_param('isssi', $id, $oldStatus, $newStatus, $note, $aid);
            $sh->execute();
            $sh->close();
            $conn->commit();
            if ($oldStatus !== $newStatus && !empty($order['customer_email'])) {
                send_order_status_email($order, $newStatus, $note);
            }
            flash('admin', "Order status updated to " . ucfirst($newStatus) . '.', 'ok');
        } catch (Throwable $e) {
            $conn->rollback();
            flash('admin', 'Update failed: ' . $e->getMessage(), 'error');
        }
    }
    redirect('order_detail.php?id=' . $id);
}

$items = $conn->query("SELECT * FROM order_items WHERE order_id = {$id} ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$payments = $conn->query("SELECT * FROM payments WHERE order_id = {$id} ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$history = $conn->query("SELECT h.*, a.username AS admin_user FROM order_status_history h LEFT JOIN admins a ON a.id = h.changed_by_admin_id WHERE h.order_id = {$id} ORDER BY h.created_at DESC")->fetch_all(MYSQLI_ASSOC);

admin_header('Order ' . $order['order_code'], 'Placed on ' . date('d M Y, h:i A', strtotime($order['order_date'])), 'orders', $admin);
?>

<div style="margin-bottom:16px; display:flex; gap:10px; flex-wrap:wrap;">
  <a href="order.php" class="btn btn-dark btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Orders</a>
  <button type="button" onclick="window.print()" class="btn btn-dark btn-sm"><i class="fa-solid fa-print"></i> Print Invoice</button>
</div>

<div class="grid-2" style="margin-bottom:18px;">
  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head"><h3>Customer &amp; Shipping</h3></div>
    <p><strong><?php echo e($order['customer_name']); ?></strong></p>
    <p style="color:var(--muted); margin-top:4px;"><?php echo e($order['customer_email']); ?> &middot; <?php echo e($order['customer_phone']); ?></p>
    <p style="margin-top:10px; line-height:1.6;"><?php echo nl2br(e($order['customer_address'])); ?></p>
    <?php if (!empty($order['notes'])): ?>
      <p style="margin-top:10px; font-size:12.5px; color:var(--gold-soft);"><strong>Note:</strong> <?php echo e($order['notes']); ?></p>
    <?php endif; ?>
  </section>

  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head"><h3>Update Order Status</h3></div>
    <form method="POST" action="order_detail.php?id=<?php echo $id; ?>">
      <?php echo csrf_field(); ?>
      <div class="form-group">
        <label>Current: <span class="pill pill-gold"><?php echo e($order['order_status']); ?></span></label>
        <select class="input" name="new_status">
          <?php foreach (['pending','confirmed','shipped','delivered','cancelled'] as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $order['order_status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-top:10px;">
        <label>Status Note</label>
        <input class="input" type="text" name="note" placeholder="Tracking number, dispatch note, etc.">
      </div>
      <button type="submit" class="btn btn-gold" style="margin-top:12px;">Update Status</button>
    </form>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h3>Ordered Item Snapshots</h3><span>Prices captured at checkout</span></div>
  <div class="table-wrap" style="border:none;">
    <table class="table">
      <thead><tr><th>Item</th><th>SKU</th><th>Variant</th><th>Unit Price</th><th>Qty</th><th>Line Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><strong><?php echo e($it['product_name']); ?></strong></td>
            <td style="color:var(--muted);"><?php echo e($it['product_sku'] ?: '—'); ?></td>
            <td style="color:var(--muted);"><?php echo e($it['variant_label'] ?: '—'); ?></td>
            <td><?php echo e(format_inr($it['product_price'])); ?></td>
            <td><?php echo (int)$it['quantity']; ?></td>
            <td class="price-gold"><?php echo e(format_inr($it['line_total'] ?: ($it['product_price'] * $it['quantity']))); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div style="max-width:340px; margin-left:auto; margin-top:16px; border-top:1px solid var(--line); padding-top:12px;">
    <div style="display:flex; justify-content:space-between; color:var(--muted); padding:4px 0;"><span>Subtotal</span><span><?php echo e(format_inr($order['subtotal_amount'] ?: $order['price'])); ?></span></div>
    <?php if ((float)$order['discount_amount'] > 0): ?><div style="display:flex; justify-content:space-between; color:var(--success); padding:4px 0;"><span>Discount (<?php echo e($order['coupon_code']); ?>)</span><span>&minus;<?php echo e(format_inr($order['discount_amount'])); ?></span></div><?php endif; ?>
    <div style="display:flex; justify-content:space-between; color:var(--muted); padding:4px 0;"><span>GST / Tax</span><span><?php echo e(format_inr($order['tax_amount'])); ?></span></div>
    <div style="display:flex; justify-content:space-between; color:var(--muted); padding:4px 0;"><span>Delivery</span><span><?php echo e(format_inr($order['shipping_amount'])); ?></span></div>
    <div style="display:flex; justify-content:space-between; font-size:17px; padding-top:8px; border-top:1px solid var(--line);"><strong>Total</strong><strong class="price-gold"><?php echo e(format_inr($order['total_amount'] ?: $order['price'])); ?></strong></div>
  </div>
</section>

<div class="grid-2">
  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head"><h3>Payment Records</h3></div>
    <?php if (empty($payments)): ?>
      <p style="color:var(--muted);">Legacy order (no separate payment log).</p>
    <?php else: foreach ($payments as $p): ?>
      <div style="padding:10px 0; border-bottom:1px solid var(--line); font-size:13px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
          <strong><?php echo e(strtoupper($p['provider'])); ?> &middot; <?php echo e($p['method']); ?></strong>
          <span><span class="pill <?php echo $p['status'] === 'paid' ? 'pill-ok' : 'pill-warn'; ?>"><?php echo e($p['status']); ?></span> <?php if ((int)$p['is_test'] === 1): ?><span class="pill pill-gold">TEST</span><?php endif; ?></span>
        </div>
        <div style="color:var(--muted); margin-top:4px;">Ref: <?php echo e($p['provider_payment_id'] ?: $p['provider_order_id'] ?: '—'); ?> &middot; <?php echo e(format_inr($p['amount'])); ?></div>
      </div>
    <?php endforeach; endif; ?>
  </section>

  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head"><h3>Status Timeline</h3></div>
    <?php if (empty($history)): ?>
      <p style="color:var(--muted);">No status transitions logged yet.</p>
    <?php else: foreach ($history as $h): ?>
      <div style="padding:9px 0; border-bottom:1px solid var(--line); font-size:13px;">
        <span class="pill pill-gold"><?php echo e($h['new_status']); ?></span>
        <span style="margin-left:6px;"><?php echo e($h['note']); ?></span>
        <div style="color:var(--muted); font-size:11.5px; margin-top:3px;"><?php echo e(date('d M Y, h:i A', strtotime($h['created_at']))); ?><?php if ($h['admin_user']) echo ' by ' . e($h['admin_user']); ?></div>
      </div>
    <?php endforeach; endif; ?>
  </section>
</div>

<?php admin_footer(); ?>
