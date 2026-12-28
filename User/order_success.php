<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$conn = get_db();
$user = current_user();
$orderId = (int)($_GET['order_id'] ?? 0);
$order = null;
$items = [];
$payment = null;

if ($orderId > 0) {
    $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $owned = $_SESSION['owned_order_ids'] ?? [];
    $allowed = $row && (
        ($user && !empty($row['user_id']) && (int)$row['user_id'] === (int)$user['id'])
        || (is_array($owned) && in_array($orderId, $owned, true))
        || (isset($_SESSION['last_order_id']) && (int)$_SESSION['last_order_id'] === $orderId)
    );

    if ($allowed) {
        $order = $row;
        $is = $conn->prepare('SELECT product_name, product_sku, variant_label, product_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $is->bind_param('i', $orderId);
        $is->execute();
        $ir = $is->get_result();
        while ($r = $ir->fetch_assoc()) $items[] = $r;
        $is->close();

        $ps = $conn->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $ps->bind_param('i', $orderId);
        $ps->execute();
        $payment = $ps->get_result()->fetch_assoc();
        $ps->close();
    }
}

$pageTitle = 'Order Confirmation - Shahji Jewellers';
$activeNav = 'account';
$extraHead = <<<'CSS'
<style>
  .confirm-wrap { max-width:720px; margin:0 auto; padding:52px 24px 80px; }
  .tick {
    width:72px; height:72px; margin:0 auto 16px; display:grid; place-items:center;
    border-radius:50%; background:var(--ink); color:var(--gold); font-size:1.8rem;
    border:1px solid var(--gold); box-shadow:0 0 0 7px var(--gold-soft);
  }
  .kv-row { display:flex; justify-content:space-between; gap:18px; padding:10px 0; border-bottom:1px solid #f1e8cf; }
  .kv-row span:first-child { color:#8a7c60; }
  .kv-row span:last-child { font-weight:500; text-align:right; }
  @media print { header, footer, .no-print { display:none !important; } body { background:#fff; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="confirm-wrap">
  <?php if (!$order): ?>
    <div class="empty-state">
      <i class="fa-regular fa-gem"></i>
      <h3>Order Not Found</h3>
      <p>Please sign in to view your orders or contact our store with your order reference.</p>
      <a href="orders.php" class="btn btn-dark">My Orders</a>
    </div>
  <?php else: ?>
    <div class="card-surface">
      <div style="text-align:center; margin-bottom:22px;">
        <div class="tick"><i class="fa-solid fa-check"></i></div>
        <h1 style="font-size:1.9rem; color:var(--ink);">Order Confirmed!</h1>
        <p style="color:#6d604a; margin-top:4px;">Thank you, <?php echo e($order['customer_name']); ?>. Your order has been recorded.</p>
      </div>

      <?php if ($payment && (int)$payment['is_test'] === 1): ?>
        <div class="alert alert-warning">
          <i class="fa-solid fa-flask"></i>
          <span><strong>Test / Demo Payment:</strong> This payment was simulated for demonstration purposes. No real money was charged.</span>
        </div>
      <?php endif; ?>

      <div style="border-top:1px solid var(--border); margin-bottom:20px;">
        <div class="kv-row"><span>Order Reference</span><span><strong><?php echo e($order['order_code']); ?></strong></span></div>
        <div class="kv-row"><span>Order Status</span><span><span class="status-pill status-<?php echo e($order['order_status']); ?>"><?php echo e($order['order_status']); ?></span></span></div>
        <div class="kv-row"><span>Payment Status</span><span><span class="status-pill status-<?php echo e($order['payment_status']); ?>"><?php echo e(str_replace('_', ' ', $order['payment_status'])); ?></span> <?php if ($payment && (int)$payment['is_test'] === 1): ?><span class="status-pill status-test">TEST</span><?php endif; ?></span></div>
        <div class="kv-row"><span>Payment Method</span><span><?php echo e($order['payment_method']); ?></span></div>
        <?php if ($payment && !empty($payment['provider_payment_id'])): ?>
          <div class="kv-row"><span>Payment Reference</span><span><?php echo e($payment['provider_payment_id']); ?></span></div>
        <?php endif; ?>
        <div class="kv-row"><span>Delivery Address</span><span><?php echo nl2br(e($order['customer_address'])); ?></span></div>
        <div class="kv-row"><span>Order Date</span><span><?php echo e($order['order_date']); ?></span></div>
      </div>

      <h3 style="margin-bottom:10px; color:var(--ink);">Ordered Items</h3>
      <?php foreach ($items as $it): ?>
        <div class="kv-row">
          <span><?php echo e($it['product_name']); ?><?php if ($it['variant_label']) echo ' (' . e($it['variant_label']) . ')'; ?> &times; <?php echo (int)$it['quantity']; ?></span>
          <span><?php echo e(format_inr($it['line_total'] ?: ($it['product_price'] * $it['quantity']))); ?></span>
        </div>
      <?php endforeach; ?>

      <div style="margin-top:14px;">
        <div class="kv-row"><span>Subtotal</span><span><?php echo e(format_inr($order['subtotal_amount'] ?: $order['price'])); ?></span></div>
        <?php if ((float)$order['discount_amount'] > 0): ?>
          <div class="kv-row"><span>Discount (<?php echo e($order['coupon_code']); ?>)</span><span style="color:var(--ok);">&minus;<?php echo e(format_inr($order['discount_amount'])); ?></span></div>
        <?php endif; ?>
        <div class="kv-row"><span>GST / Tax</span><span><?php echo e(format_inr($order['tax_amount'])); ?></span></div>
        <div class="kv-row"><span>Delivery</span><span><?php echo (float)$order['shipping_amount'] == 0 ? 'FREE' : e(format_inr($order['shipping_amount'])); ?></span></div>
        <div style="display:flex; justify-content:space-between; align-items:baseline; padding-top:14px; margin-top:6px;">
          <strong style="font-size:1.1rem;">Grand Total</strong>
          <strong style="font-family:'Playfair Display', serif; font-size:1.75rem; color:var(--gold-deep);"><?php echo e(format_inr($order['total_amount'] ?: $order['price'])); ?></strong>
        </div>
      </div>

      <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-top:26px;">
        <a href="orders.php" class="btn btn-gold"><i class="fa-solid fa-box"></i> Track Orders</a>
        <button type="button" onclick="window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> Print Receipt</button>
        <a href="collection.php" class="btn btn-dark">Continue Shopping</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
