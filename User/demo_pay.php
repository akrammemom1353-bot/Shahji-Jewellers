<?php
/**
 * Safe Test / Demo Payment Page (MockPaymentGateway).
 * Clearly marked as DEMO — no real money is charged, no card/CVV details are collected.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail_service.php';
require_once __DIR__ . '/../includes/payment_service.php';

$conn = get_db();
$user = current_user();

$orderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
$notice = '';

function can_access_order(array $order, ?array $user): bool
{
    if ($user && !empty($order['user_id']) && (int)$order['user_id'] === (int)$user['id']) {
        return true;
    }
    $owned = $_SESSION['owned_order_ids'] ?? [];
    if (is_array($owned) && in_array((int)$order['id'], $owned, true)) {
        return true;
    }
    return isset($_SESSION['last_order_id']) && (int)$_SESSION['last_order_id'] === (int)$order['id'];
}

$order = null;
if ($orderId > 0) {
    $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row && can_access_order($row, $user)) {
        $order = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order) {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($order['payment_status'] === 'pending') {
        if ($action === 'pay') {
            $allowedMethods = ['UPI', 'Card', 'Netbanking', 'Wallet'];
            $method = in_array($_POST['method'] ?? '', $allowedMethods, true) ? (string)$_POST['method'] : 'UPI';
            $mockRef = 'demo_pay_' . strtoupper(bin2hex(random_bytes(5)));
            $meta = json_encode(['note' => 'Simulated test payment; no real transaction occurred.']);

            $conn->begin_transaction();
            try {
                $pUp = $conn->prepare("UPDATE payments SET provider_payment_id = ?, method = ?, status = 'paid', is_test = 1, meta_json = ?, paid_at = NOW() WHERE order_id = ? AND status IN ('pending','failed')");
                $pUp->bind_param('sssi', $mockRef, $method, $meta, $orderId);
                $pUp->execute();
                $pUp->close();

                $methodLabel = $method . ' (TEST DEMO)';
                $oUp = $conn->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'confirmed', status = 'Confirmed (Test)', payment_method = ? WHERE id = ?");
                $oUp->bind_param('si', $methodLabel, $orderId);
                $oUp->execute();
                $oUp->close();

                $old = (string)$order['order_status'];
                $new = 'confirmed';
                $note = "Simulated demo payment completed via {$method} (ref: {$mockRef}). No real money charged.";
                $sh = $conn->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, note) VALUES (?, ?, ?, ?)');
                $sh->bind_param('isss', $orderId, $old, $new, $note);
                $sh->execute();
                $sh->close();

                $conn->commit();
                $mailItems = $conn->query("SELECT * FROM order_items WHERE order_id = {$orderId}")->fetch_all(MYSQLI_ASSOC);
                send_order_confirmation_email($order, $mailItems, true);
                redirect('order_success.php?order_id=' . $orderId);
            } catch (Throwable $e) {
                $conn->rollback();
                $notice = 'Could not update test payment status. Please try again.';
            }
        } elseif ($action === 'fail') {
            $pUp = $conn->prepare("UPDATE payments SET status = 'failed' WHERE order_id = ? AND status = 'pending'");
            $pUp->bind_param('i', $orderId);
            $pUp->execute();
            $pUp->close();
            $notice = 'Payment failure simulated. Your order is still pending and you can retry safely below.';
        }
    }
}

$items = [];
if ($order) {
    $is = $conn->prepare('SELECT product_name, variant_label, quantity, product_price, line_total FROM order_items WHERE order_id = ? ORDER BY id ASC');
    $is->bind_param('i', $orderId);
    $is->execute();
    $ir = $is->get_result();
    while ($r = $ir->fetch_assoc()) {
        $items[] = $r;
    }
    $is->close();
}

$pageTitle = 'Test Payment (Demo) - Shahji Jewellers';
$activeNav = 'cart';
$extraHead = <<<'CSS'
<style>
  .pay-wrap { max-width:620px; margin:0 auto; padding:48px 24px 80px; }
  .methods { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin:20px 0; }
  .method input { display:none; }
  .method label {
    display:flex; align-items:center; gap:10px; padding:13px 14px; border-radius:12px;
    border:1px solid #e2d6b8; background:#fdfaf2; font-weight:500; cursor:pointer;
  }
  .method label i { color:var(--gold-deep); width:18px; text-align:center; }
  .method input:checked + label { border-color:var(--gold); background:#fff; box-shadow:0 0 0 4px var(--gold-soft); }
  .item-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f1e8cf; color:#4a3f2b; }
  @media (max-width: 520px) { .methods { grid-template-columns:1fr; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="pay-wrap">
  <div class="alert alert-warning" style="justify-content:center; text-align:center;">
    <i class="fa-solid fa-flask"></i>
    <span><strong>DEMO / TEST PAYMENT ONLY.</strong> No real money is charged, and no card/bank details are collected.</span>
  </div>

  <?php if (!$order): ?>
    <div class="empty-state">
      <i class="fa-regular fa-gem"></i>
      <h3>Order not found</h3>
      <p>This payment page is only accessible to the customer session that created the order.</p>
      <a href="orders.php" class="btn btn-dark">View My Orders</a>
    </div>
  <?php elseif ($order['payment_status'] === 'paid'): ?>
    <div class="card-surface" style="text-align:center;">
      <i class="fa-solid fa-circle-check" style="font-size:2.6rem; color:var(--ok);"></i>
      <h2 style="margin-top:12px;">Demo Payment Already Completed</h2>
      <p style="color:#6d604a; margin:6px 0 20px;">Order <?php echo e($order['order_code']); ?> has already been recorded as paid (test mode).</p>
      <a href="order_success.php?order_id=<?php echo (int)$order['id']; ?>" class="btn btn-gold">View Order Confirmation</a>
    </div>
  <?php else: ?>
    <div class="card-surface">
      <h1 style="font-size:1.75rem; color:var(--ink);">Complete Test Payment</h1>
      <p style="color:#6d604a; margin-top:4px;">Order <strong><?php echo e($order['order_code']); ?></strong> &mdash; Simulated Checkout</p>

      <div style="margin:18px 0; border-top:1px solid var(--border); padding-top:10px;">
        <?php foreach ($items as $it): ?>
          <div class="item-row">
            <span><?php echo e($it['product_name']); ?><?php if ($it['variant_label']) echo ' (' . e($it['variant_label']) . ')'; ?> &times; <?php echo (int)$it['quantity']; ?></span>
            <span><?php echo e(format_inr($it['line_total'] ?: ($it['product_price'] * $it['quantity']))); ?></span>
          </div>
        <?php endforeach; ?>
        <div style="display:flex; justify-content:space-between; align-items:baseline; margin-top:14px;">
          <span style="font-weight:600;">Amount to Simulate</span>
          <strong style="font-family:'Playfair Display', serif; font-size:1.7rem; color:var(--gold-deep);"><?php echo e(format_inr($order['total_amount'] ?: $order['price'])); ?></strong>
        </div>
      </div>

      <?php if ($notice !== ''): ?>
        <div class="alert alert-error"><?php echo e($notice); ?></div>
      <?php endif; ?>

      <form method="POST" action="demo_pay.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">

        <div class="methods">
          <div class="method"><input type="radio" name="method" id="m_upi" value="UPI" checked><label for="m_upi"><i class="fa-solid fa-mobile-screen"></i> UPI (Demo)</label></div>
          <div class="method"><input type="radio" name="method" id="m_card" value="Card"><label for="m_card"><i class="fa-regular fa-credit-card"></i> Card (Demo)</label></div>
          <div class="method"><input type="radio" name="method" id="m_nb" value="Netbanking"><label for="m_nb"><i class="fa-solid fa-building-columns"></i> Netbanking (Demo)</label></div>
          <div class="method"><input type="radio" name="method" id="m_w" value="Wallet"><label for="m_w"><i class="fa-solid fa-wallet"></i> Wallet (Demo)</label></div>
        </div>

        <button type="submit" name="action" value="pay" class="btn btn-gold btn-block">
          <i class="fa-solid fa-flask"></i> Simulate Successful Payment (<?php echo e(format_inr($order['total_amount'] ?: $order['price'])); ?>)
        </button>
        <button type="submit" name="action" value="fail" class="btn btn-outline btn-block" style="margin-top:10px;">
          Simulate Failed Payment
        </button>
      </form>
      <p style="text-align:center; font-size:0.84rem; color:#8a7c60; margin-top:14px;">
        <i class="fa-solid fa-shield-halved"></i> Provider-neutral test gateway. For live payments, configure provider keys in <code>.env</code>.
      </p>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
