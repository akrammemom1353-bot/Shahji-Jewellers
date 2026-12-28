<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';
require_once __DIR__ . '/../includes/payment_service.php';

$items = cart_get_items();
if (empty($items)) {
    flash('cart', 'Your cart is empty. Add items before checking out.', 'info');
    redirect('c.php');
}

$totals = cart_calculate_totals($items);
if (!empty($totals['stock_issues'])) {
    flash('cart', 'Please resolve stock issues in your cart before checking out.', 'error');
    redirect('c.php');
}

$user = current_user();
$addresses = [];
if ($user) {
    $conn = get_db();
    $uid = (int)$user['id'];
    $stmt = $conn->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $addresses[] = $r;
    }
    $stmt->close();
}

$gwStatus = payment_provider_status();
$idempotencyKey = make_idempotency_key('checkout');

$pageTitle = 'Checkout - Shahji Jewellers';
$activeNav = 'cart';
$extraHead = <<<'CSS'
<style>
  .chk-grid { display:grid; grid-template-columns:1.45fr 0.9fr; gap:26px; align-items:start; }
  .addr-choice {
    display:block; border:1px solid var(--border); border-radius:14px; padding:14px 16px;
    margin-bottom:10px; cursor:pointer; background:#fdfaf2; transition:border-color .2s, box-shadow .2s;
  }
  .addr-choice:hover, .addr-choice.selected { border-color:var(--gold); background:#fff; box-shadow:0 0 0 3px var(--gold-soft); }
  .pay-option {
    display:flex; gap:12px; align-items:flex-start; border:1px solid var(--border);
    border-radius:14px; padding:15px 16px; margin-bottom:12px; cursor:pointer; background:#fdfaf2;
  }
  .pay-option:has(input:checked) { border-color:var(--gold); background:#fff; box-shadow:0 0 0 3px var(--gold-soft); }
  .sum-item { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-bottom:1px solid rgba(232,192,90,0.14); font-size:0.92rem; color:var(--text); }
  .sum-row { display:flex; justify-content:space-between; padding:8px 0; color:var(--muted); font-size:0.94rem; }
  .sum-total { display:flex; justify-content:space-between; align-items:baseline; margin-top:10px; padding-top:14px; border-top:1px solid rgba(232,192,90,0.3); color:var(--text); }
  .sum-total strong { font-family:'Playfair Display', serif; font-size:1.7rem; color:var(--gold); }
  @media (max-width: 880px) { .chk-grid { grid-template-columns:1fr; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>Checkout</h1>
  <p>Confirm your shipping address and payment method to place your order.</p>
</section>

<section class="container-md">
  <?php echo render_flash('cart'); ?>
  <?php if ($gwStatus['is_test']): ?>
    <div class="alert alert-warning">
      <i class="fa-solid fa-flask"></i>
      <span><strong>Demo / Test Payment Mode:</strong> Live payment gateway credentials are not configured in <code>.env</code>. Online payments run in safe test mode with no real money charged.</span>
    </div>
  <?php endif; ?>

  <form method="POST" action="save_order.php" id="checkoutForm">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="idempotency_key" value="<?php echo e($idempotencyKey); ?>">

    <div class="chk-grid">
      <div>
        <?php if (!$user): ?>
          <div class="alert alert-info">
            <i class="fa-regular fa-user"></i>
            <span>Have an account? <a href="Login_singup.php" style="color:var(--gold-deep); font-weight:600; text-decoration:underline;">Login</a> to use your saved address book and track orders easily.</span>
          </div>
        <?php endif; ?>

        <div class="card-surface" style="margin-bottom:22px;">
          <h3 style="margin-bottom:16px; color:var(--ink);">1. Shipping Details</h3>

          <?php if (!empty($addresses)): ?>
            <p style="font-size:0.9rem; color:#6d604a; margin-bottom:10px;">Select a saved address or enter a new one below:</p>
            <?php foreach ($addresses as $idx => $a): ?>
              <label class="addr-choice" onclick="fillAddress(this)"
                data-name="<?php echo e($a['recipient_name']); ?>"
                data-phone="<?php echo e($a['phone']); ?>"
                data-line1="<?php echo e($a['address_line1'] . ($a['address_line2'] ? ', ' . $a['address_line2'] : '')); ?>"
                data-city="<?php echo e($a['city']); ?>"
                data-state="<?php echo e($a['state']); ?>"
                data-postal="<?php echo e($a['postal_code']); ?>">
                <input type="radio" name="saved_address_id" value="<?php echo (int)$a['id']; ?>" <?php echo $idx === 0 ? 'checked' : ''; ?>>
                <strong><?php echo e($a['label']); ?></strong> &mdash; <?php echo e($a['recipient_name']); ?> (<?php echo e($a['phone']); ?>)<br>
                <span style="font-size:0.88rem; color:#6d604a;">
                  <?php echo e($a['address_line1']); ?><?php if ($a['address_line2']) echo ', ' . e($a['address_line2']); ?>,
                  <?php echo e($a['city'] . ', ' . $a['state'] . ' - ' . $a['postal_code']); ?>
                </span>
              </label>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php $def = $addresses[0] ?? null; ?>
          <div class="form-grid" style="margin-top:12px;">
            <div class="form-group">
              <label for="sName">Full Name *</label>
              <input id="sName" type="text" name="name" class="form-control" value="<?php echo e($def['recipient_name'] ?? $user['full_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
              <label for="sPhone">Phone Number *</label>
              <input id="sPhone" type="tel" name="phone" class="form-control" value="<?php echo e($def['phone'] ?? $user['phone'] ?? ''); ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label for="sEmail">Email Address *</label>
            <input id="sEmail" type="email" name="email" class="form-control" value="<?php echo e($user['email'] ?? ''); ?>" required>
          </div>
          <div class="form-group">
            <label for="sAddress">Street Address *</label>
            <textarea id="sAddress" name="address" class="form-control" rows="2" placeholder="House/Flat No., Building, Street, Area" required><?php echo e($def ? ($def['address_line1'] . ($def['address_line2'] ? ', ' . $def['address_line2'] : '')) : ''); ?></textarea>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="sCity">City *</label>
              <input id="sCity" type="text" name="city" class="form-control" value="<?php echo e($def['city'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
              <label for="sState">State *</label>
              <input id="sState" type="text" name="state" class="form-control" value="<?php echo e($def['state'] ?? 'Gujarat'); ?>" required>
            </div>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="sPostal">PIN / Postal Code *</label>
              <input id="sPostal" type="text" name="postal_code" class="form-control" value="<?php echo e($def['postal_code'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
              <label for="sNotes">Order Notes (optional)</label>
              <input id="sNotes" type="text" name="notes" class="form-control" placeholder="Gift message or delivery note">
            </div>
          </div>
        </div>

        <div class="card-surface">
          <h3 style="margin-bottom:16px; color:var(--ink);">2. Payment Method</h3>

          <label class="pay-option">
            <input type="radio" name="payment" value="TEST" checked style="margin-top:4px;">
            <div>
              <strong>Online Payment <?php if ($gwStatus['is_test']): ?><span class="status-pill status-test">Test / Demo</span><?php endif; ?></strong>
              <p style="font-size:0.88rem; color:#6d604a; margin-top:2px;">
                <?php echo e($gwStatus['label']); ?>. You will proceed to the safe payment simulation screen (UPI / Card / Netbanking / Wallet options).
              </p>
            </div>
          </label>

          <label class="pay-option">
            <input type="radio" name="payment" value="COD" style="margin-top:4px;">
            <div>
              <strong>Cash On Delivery (COD)</strong>
              <p style="font-size:0.88rem; color:#6d604a; margin-top:2px;">Pay directly when your jewellery order is delivered.</p>
            </div>
          </label>
        </div>
      </div>

      <!-- Summary -->
      <aside class="dark-panel" style="position:sticky; top:94px;">
        <h3 style="color:var(--gold); font-size:1.35rem; margin-bottom:12px;">Order Summary</h3>
        <div style="margin-bottom:12px;">
          <?php foreach ($items as $it): ?>
            <div class="sum-item">
              <span><?php echo e($it['name']); ?><?php if ($it['variant']) echo ' (' . e($it['variant']) . ')'; ?> &times; <?php echo (int)$it['quantity']; ?></span>
              <span><?php echo e(format_inr($it['line_total'])); ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="sum-row"><span>Subtotal</span><span><?php echo e(format_inr($totals['subtotal'])); ?></span></div>
        <?php if ($totals['discount'] > 0): ?>
          <div class="sum-row" style="color:#8fd18f;"><span>Discount (<?php echo e($totals['coupon_code']); ?>)</span><span>&minus;<?php echo e(format_inr($totals['discount'])); ?></span></div>
        <?php endif; ?>
        <div class="sum-row"><span>GST (<?php echo e($totals['gst_rate']); ?>%)</span><span><?php echo e(format_inr($totals['tax'])); ?></span></div>
        <div class="sum-row"><span>Delivery</span><span><?php echo $totals['shipping'] == 0 ? 'FREE' : e(format_inr($totals['shipping'])); ?></span></div>

        <div class="sum-total">
          <span>Total Payable</span>
          <strong><?php echo e(format_inr($totals['total'])); ?></strong>
        </div>

        <button type="submit" id="placeOrderBtn" class="btn btn-gold btn-block" style="margin-top:18px;">
          <i class="fa-solid fa-lock"></i> Place Order
        </button>
        <a href="c.php" style="display:block; text-align:center; margin-top:12px; color:var(--gold); font-size:0.9rem;">&larr; Back to Cart</a>
      </aside>
    </div>
  </form>
</section>

<?php
$extraScripts = <<<'JS'
<script>
function fillAddress(el) {
  document.querySelectorAll('.addr-choice').forEach(a => a.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('sName').value = el.dataset.name || '';
  document.getElementById('sPhone').value = el.dataset.phone || '';
  document.getElementById('sAddress').value = el.dataset.line1 || '';
  document.getElementById('sCity').value = el.dataset.city || '';
  document.getElementById('sState').value = el.dataset.state || '';
  document.getElementById('sPostal').value = el.dataset.postal || '';
}
document.getElementById('checkoutForm').addEventListener('submit', function(){
  const btn = document.getElementById('placeOrderBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Order...';
});
</script>
JS;
require_once __DIR__ . '/../includes/footer.php';
?>
