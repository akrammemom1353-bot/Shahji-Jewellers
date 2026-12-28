<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$user = require_user();
$conn = get_db();
$uid = (int)$user['id'];
$orderId = (int)($_GET['id'] ?? 0);

// Strictly enforce ownership: customer can ONLY view their own order
$stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

$items = [];
$history = [];
$payment = null;
if ($order) {
    $is = $conn->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
    $is->bind_param('i', $orderId);
    $is->execute();
    $ir = $is->get_result();
    while ($r = $ir->fetch_assoc()) $items[] = $r;
    $is->close();

    $hs = $conn->prepare('SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at ASC');
    $hs->bind_param('i', $orderId);
    $hs->execute();
    $hr = $hs->get_result();
    while ($r = $hr->fetch_assoc()) $history[] = $r;
    $hs->close();

    $ps = $conn->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
    $ps->bind_param('i', $orderId);
    $ps->execute();
    $payment = $ps->get_result()->fetch_assoc();
    $ps->close();
}

$pageTitle = 'Order Details - Shahji Jewellers';
$activeNav = 'account';
$extraHead = <<<'CSS'
<style>
  .track-steps { display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin:20px 0; }
  .track-step { text-align:center; padding:12px 8px; border-radius:12px; border:1px solid var(--border); background:#fdfaf2; color:#9c917b; font-size:0.86rem; font-weight:600; }
  .track-step.done { border-color:var(--gold); background:var(--gold-soft); color:var(--ink); }
  .track-step i { display:block; font-size:1.1rem; margin-bottom:4px; }
  .kv { display:flex; justify-content:space-between; padding:9px 0; border-bottom:1px solid #f1e8cf; gap:12px; }
  .item-row { display:flex; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid #f1e8cf; }
  .item-row img { width:64px; height:64px; border-radius:10px; object-fit:cover; }
  @media (max-width: 640px) { .track-steps { grid-template-columns:1fr 1fr; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>Order Tracking</h1>
  <p><?php echo $order ? 'Reference ' . e($order['order_code']) : 'Order details'; ?></p>
</section>

<section class="container-md">
  <div style="margin-bottom:18px;"><a href="orders.php" style="color:var(--gold-deep); font-weight:600;"><i class="fa-solid fa-arrow-left"></i> Back to My Orders</a></div>

  <?php if (!$order): ?>
    <div class="empty-state">
      <i class="fa-solid fa-lock"></i>
      <h3>Order not found</h3>
      <p>You can only view orders placed under your account.</p>
      <a href="orders.php" class="btn btn-dark">My Orders</a>
    </div>
  <?php else:
    $steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $orderKeys = array_keys($steps);
    $curIdx = array_search($order['order_status'], $orderKeys, true);
  ?>
    <div class="card-surface" style="margin-bottom:22px;">
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <h2 style="font-size:1.5rem;"><?php echo e($order['order_code']); ?></h2>
        <span class="status-pill status-<?php echo e($order['order_status']); ?>"><?php echo e($order['order_status']); ?></span>
      </div>

      <?php if ($order['order_status'] === 'cancelled'): ?>
        <div class="alert alert-error" style="margin-top:16px;"><i class="fa-solid fa-ban"></i> This order has been cancelled.</div>
      <?php else: ?>
        <div class="track-steps">
          <?php $icons = ['pending' => 'fa-receipt', 'confirmed' => 'fa-circle-check', 'shipped' => 'fa-truck-fast', 'delivered' => 'fa-box-open']; ?>
          <?php foreach ($orderKeys as $i => $key): ?>
            <div class="track-step <?php echo ($curIdx !== false && $i <= $curIdx) ? 'done' : ''; ?>">
              <i class="fa-solid <?php echo $icons[$key]; ?>"></i>
              <?php echo e($steps[$key]); ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="kv"><span>Payment</span><span><?php echo e($order['payment_method']); ?> &middot; <span class="status-pill status-<?php echo e($order['payment_status']); ?>"><?php echo e(str_replace('_', ' ', $order['payment_status'])); ?></span> <?php if ($payment && (int)$payment['is_test'] === 1): ?><span class="status-pill status-test">TEST</span><?php endif; ?></span></div>
      <div class="kv"><span>Shipping Address</span><span style="text-align:right;"><?php echo e($order['customer_address']); ?></span></div>
      <div class="kv"><span>Order Date</span><span><?php echo e($order['order_date']); ?></span></div>

      <?php if ($order['payment_method'] === 'TEST' && $order['payment_status'] === 'pending'): ?>
        <div style="margin-top:16px;">
          <a href="demo_pay.php?order_id=<?php echo (int)$order['id']; ?>" class="btn btn-gold"><i class="fa-solid fa-flask"></i> Complete Test Payment</a>
        </div>
      <?php endif; ?>
    </div>

    <div class="card-surface" style="margin-bottom:22px;">
      <h3 style="margin-bottom:10px; color:var(--ink);">Items Ordered</h3>
      <?php foreach ($items as $it): ?>
        <div class="item-row">
          <img src="<?php echo e(resolve_image_url($it['image_snapshot'] ?: 'image.png')); ?>" alt="<?php echo e($it['product_name']); ?>">
          <div style="flex:1;">
            <strong><?php echo e($it['product_name']); ?></strong>
            <?php if (!empty($it['variant_label'])): ?><div style="font-size:0.85rem; color:#8a7c60;">Variant: <?php echo e($it['variant_label']); ?></div><?php endif; ?>
            <div style="font-size:0.88rem; color:#6d604a;"><?php echo e(format_inr($it['product_price'])); ?> &times; <?php echo (int)$it['quantity']; ?></div>
          </div>
          <strong><?php echo e(format_inr($it['line_total'] ?: ($it['product_price'] * $it['quantity']))); ?></strong>
        </div>
      <?php endforeach; ?>
      <div style="margin-top:14px;">
        <div class="kv"><span>Subtotal</span><span><?php echo e(format_inr($order['subtotal_amount'] ?: $order['price'])); ?></span></div>
        <?php if ((float)$order['discount_amount'] > 0): ?><div class="kv"><span>Discount (<?php echo e($order['coupon_code']); ?>)</span><span style="color:var(--ok);">&minus;<?php echo e(format_inr($order['discount_amount'])); ?></span></div><?php endif; ?>
        <div class="kv"><span>GST / Tax</span><span><?php echo e(format_inr($order['tax_amount'])); ?></span></div>
        <div class="kv"><span>Delivery</span><span><?php echo (float)$order['shipping_amount'] == 0 ? 'FREE' : e(format_inr($order['shipping_amount'])); ?></span></div>
        <div style="display:flex; justify-content:space-between; padding-top:12px;">
          <strong>Grand Total</strong>
          <strong style="font-family:'Playfair Display', serif; font-size:1.55rem; color:var(--gold-deep);"><?php echo e(format_inr($order['total_amount'] ?: $order['price'])); ?></strong>
        </div>
      </div>
    </div>

    <?php if (!empty($history)): ?>
      <div class="card-surface">
        <h3 style="margin-bottom:10px; color:var(--ink);">Status Timeline</h3>
        <?php foreach ($history as $h): ?>
          <div class="kv">
            <span><span class="status-pill status-<?php echo e($h['new_status']); ?>"><?php echo e($h['new_status']); ?></span> &nbsp; <?php echo e($h['note']); ?></span>
            <span style="font-size:0.84rem; color:#8a7c60; white-space:nowrap;"><?php echo e(date('d M Y, h:i A', strtotime($h['created_at']))); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
