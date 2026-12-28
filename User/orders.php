<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$user = require_user();
$conn = get_db();
$uid = (int)$user['id'];

$orders = [];
$stmt = $conn->prepare("
    SELECT o.*, COUNT(oi.id) AS items_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.id DESC
");
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $orders[] = $r;
}
$stmt->close();

$pageTitle = 'My Orders - Shahji Jewellers';
$activeNav = 'account';
$extraHead = <<<'CSS'
<style>
  .order-card {
    background:#fff; border:1px solid var(--border); border-radius:18px;
    padding:20px 22px; margin-bottom:16px; box-shadow:0 6px 18px rgba(80,58,10,0.06);
  }
  .order-top { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding-bottom:12px; border-bottom:1px solid #f1e8cf; }
  .order-body { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; padding-top:14px; }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>My Orders</h1>
  <p>View your order history, payment status, and delivery tracking.</p>
</section>

<section class="container-md">
  <div style="margin-bottom:18px;"><a href="profile.php" style="color:var(--gold-deep); font-weight:600;"><i class="fa-solid fa-arrow-left"></i> Back to My Profile</a></div>

  <?php if (empty($orders)): ?>
    <div class="empty-state">
      <i class="fa-solid fa-box-open"></i>
      <h3>No orders yet</h3>
      <p>Once you place an order, you can track its progress here.</p>
      <a href="collection.php" class="btn btn-gold">Start Shopping</a>
    </div>
  <?php else: ?>
    <?php foreach ($orders as $o): ?>
      <div class="order-card">
        <div class="order-top">
          <div>
            <strong style="font-family:'Playfair Display', serif; font-size:1.18rem; color:var(--ink);"><?php echo e($o['order_code']); ?></strong>
            <span style="color:#8a7c60; font-size:0.88rem; margin-left:8px;"><?php echo e(date('d M Y, h:i A', strtotime($o['order_date']))); ?></span>
          </div>
          <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <span class="status-pill status-<?php echo e($o['order_status']); ?>"><?php echo e($o['order_status']); ?></span>
            <span class="status-pill status-<?php echo e($o['payment_status']); ?>"><?php echo e(str_replace('_', ' ', $o['payment_status'])); ?></span>
          </div>
        </div>
        <div class="order-body">
          <div style="color:#5a4d36; font-size:0.95rem;">
            <div><?php echo (int)$o['items_count']; ?> item(s) &middot; Method: <strong><?php echo e($o['payment_method']); ?></strong></div>
            <div style="margin-top:3px; color:#8a7c60; font-size:0.88rem;"><?php echo e($o['customer_address']); ?></div>
          </div>
          <div style="display:flex; align-items:center; gap:14px;">
            <strong style="font-family:'Playfair Display', serif; font-size:1.45rem; color:var(--gold-deep);"><?php echo e(format_inr($o['total_amount'] ?: $o['price'])); ?></strong>
            <a href="order_detail.php?id=<?php echo (int)$o['id']; ?>" class="btn btn-dark btn-sm">View Details</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
