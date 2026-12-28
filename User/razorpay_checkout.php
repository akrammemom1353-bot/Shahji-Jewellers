<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payment_service.php';

$gw = new RazorpayGateway();
if (!$gw->isConfigured()) {
    flash('cart', 'Razorpay credentials are not configured in .env.', 'error');
    redirect('orders.php');
}

$conn = get_db();
$user = current_user();
$orderId = (int)($_GET['order_id'] ?? 0);

$stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

$owned = $_SESSION['owned_order_ids'] ?? [];
$allowed = $order && (
    ($user && !empty($order['user_id']) && (int)$order['user_id'] === (int)$user['id'])
    || (is_array($owned) && in_array($orderId, $owned, true))
    || (isset($_SESSION['last_order_id']) && (int)$_SESSION['last_order_id'] === $orderId)
);
if (!$allowed) {
    redirect('orders.php');
}
if ($order['payment_status'] === 'paid') {
    redirect('order_success.php?order_id=' . $orderId);
}

$ps = $conn->prepare("SELECT provider_order_id FROM payments WHERE order_id = ? AND provider = 'razorpay' ORDER BY id DESC LIMIT 1");
$ps->bind_param('i', $orderId);
$ps->execute();
$payRow = $ps->get_result()->fetch_assoc();
$ps->close();

if (!$payRow || empty($payRow['provider_order_id'])) {
    flash('cart', 'Razorpay order could not be loaded.', 'error');
    redirect('order_detail.php?id=' . $orderId);
}

$keyId = (string)app_config('razorpay_key_id');
$amountPaise = (int)round(((float)$order['total_amount']) * 100);
$rzpOrderId = (string)$payRow['provider_order_id'];

$pageTitle = 'Complete Payment - Shahji Jewellers';
$activeNav = 'cart';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="container-md" style="max-width:620px; text-align:center;">
  <div class="card-surface">
    <h1 style="font-size:1.8rem; color:var(--ink);">Complete Your Payment</h1>
    <p style="color:#6d604a; margin:6px 0 18px;">Order <strong><?php echo e($order['order_code']); ?></strong> &middot; <?php echo e(format_inr($order['total_amount'])); ?></p>
    <?php if ($gw->isTestMode()): ?>
      <div class="alert alert-warning" style="justify-content:center;"><i class="fa-solid fa-flask"></i> Razorpay Test Mode</div>
    <?php endif; ?>
    <button type="button" id="rzpPayBtn" class="btn btn-gold btn-block"><i class="fa-solid fa-lock"></i> Pay Securely with Razorpay</button>
    <p style="margin-top:12px; font-size:0.86rem; color:#8a7c60;"><a href="order_detail.php?id=<?php echo $orderId; ?>">Cancel &amp; return to order</a></p>
  </div>
</section>

<form id="verifyForm" method="POST" action="razorpay_verify.php" style="display:none;">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
  <input type="hidden" name="razorpay_order_id" id="rzp_order_id">
  <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
  <input type="hidden" name="razorpay_signature" id="rzp_signature">
</form>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const options = {
  key: <?php echo json_encode($keyId); ?>,
  amount: <?php echo $amountPaise; ?>,
  currency: <?php echo json_encode(strtoupper((string)app_config('currency_code', 'INR'))); ?>,
  name: "Shahji Jewellers",
  description: "Order <?php echo e($order['order_code']); ?>",
  order_id: <?php echo json_encode($rzpOrderId); ?>,
  prefill: {
    name: <?php echo json_encode((string)$order['customer_name']); ?>,
    email: <?php echo json_encode((string)$order['customer_email']); ?>,
    contact: <?php echo json_encode((string)$order['customer_phone']); ?>
  },
  theme: { color: "#b98a1e" },
  handler: function (response) {
    document.getElementById('rzp_order_id').value = response.razorpay_order_id;
    document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;
    document.getElementById('rzp_signature').value = response.razorpay_signature;
    document.getElementById('verifyForm').submit();
  }
};
const rzp = new Razorpay(options);
document.getElementById('rzpPayBtn').addEventListener('click', () => rzp.open());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
