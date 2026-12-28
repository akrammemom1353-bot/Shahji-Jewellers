<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$items = cart_get_items();
$totals = cart_calculate_totals($items);

$pageTitle = 'Shahji Jewellers - Your Cart';
$activeNav = 'cart';
$extraHead = <<<'CSS'
<style>
  .cart-grid { display:grid; grid-template-columns:1.55fr 0.85fr; gap:26px; align-items:start; }
  .cart-list { display:flex; flex-direction:column; gap:14px; }
  .cart-item {
    display:grid; grid-template-columns:100px 1fr auto; gap:18px; align-items:center;
    padding:16px; background:#fff; border:1px solid var(--border); border-radius:18px;
    box-shadow:0 6px 18px rgba(80,58,10,0.07);
  }
  .cart-item img { width:100px; height:100px; object-fit:cover; border-radius:12px; background:#f1e9d4; }
  .cart-item h3 { font-size:1.12rem; color:var(--ink); }
  .cart-item .unit { color:#8a7c60; font-size:0.9rem; }
  .cart-item .line { margin-top:4px; font-size:1.18rem; font-weight:600; color:var(--gold-deep); }
  .qty-box { display:flex; align-items:center; border:1px solid #e2d6b8; border-radius:11px; background:#fdfaf2; overflow:hidden; }
  .qty-box button { width:36px; height:36px; border:none; background:none; font-size:1.1rem; font-weight:600; color:var(--ink); }
  .qty-box button:hover { background:var(--ink); color:var(--gold); }
  .qty-box span { min-width:32px; text-align:center; font-weight:600; }
  .sum-row { display:flex; justify-content:space-between; padding:9px 0; color:var(--muted); border-top:1px solid rgba(232,192,90,0.14); font-size:0.95rem; }
  .sum-row:first-of-type { border-top:none; }
  .sum-row.discount span:last-child { color:#8fd18f; }
  .sum-total { display:flex; justify-content:space-between; align-items:baseline; margin-top:10px; padding-top:14px; border-top:1px solid rgba(232,192,90,0.3); color:var(--text); }
  .sum-total strong { font-family:'Playfair Display', serif; font-size:1.75rem; color:var(--gold); }
  .coupon-form { display:flex; gap:8px; margin:16px 0 10px; }
  .coupon-form input {
    flex:1; padding:10px 12px; border-radius:10px; border:1px solid rgba(232,192,90,0.35);
    background:rgba(255,255,255,0.06); color:var(--text); text-transform:uppercase; font-size:0.9rem;
  }
  .coupon-form input::placeholder { color:#9c917b; text-transform:none; }
  @media (max-width: 880px) { .cart-grid { grid-template-columns:1fr; } }
  @media (max-width: 560px) {
    .cart-item { grid-template-columns:76px 1fr; }
    .cart-item img { width:76px; height:76px; }
    .cart-controls { grid-column:1 / -1; display:flex; justify-content:space-between; align-items:center; }
  }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>Your Cart</h1>
  <p>Review your selected pieces, apply any coupon code, and proceed to checkout.</p>
</section>

<section class="container-md">
  <?php echo render_flash('cart'); ?>
  <?php if (!empty($totals['coupon_error'])): ?>
    <div class="alert alert-warning"><i class="fa-solid fa-tag"></i> <?php echo e($totals['coupon_error']); ?></div>
  <?php endif; ?>
  <?php if (!empty($totals['stock_issues'])): ?>
    <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> Some items exceed available stock: <?php echo e(implode(', ', $totals['stock_issues'])); ?>. Please update quantities.</div>
  <?php endif; ?>

  <div class="cart-grid">
    <div class="cart-list">
      <?php if (empty($items)): ?>
        <div class="empty-state">
          <i class="fa-solid fa-cart-shopping"></i>
          <h3>Your cart is empty</h3>
          <p>Browse our jewellery collection and add something timeless.</p>
          <a href="collection.php" class="btn btn-dark">Browse Collection</a>
        </div>
      <?php else: ?>
        <?php foreach ($items as $it): ?>
          <div class="cart-item">
            <a href="product.php?id=<?php echo (int)$it['product_id']; ?>">
              <img src="<?php echo e(resolve_image_url($it['image'])); ?>" alt="<?php echo e($it['name']); ?>">
            </a>
            <div>
              <h3><a href="product.php?id=<?php echo (int)$it['product_id']; ?>"><?php echo e($it['name']); ?></a></h3>
              <div class="unit">
                <?php echo e(format_inr($it['unit_price'])); ?> each
                <?php if ($it['variant'] !== ''): ?> &middot; <strong><?php echo e($it['variant']); ?></strong><?php endif; ?>
              </div>
              <div class="unit" style="font-size:0.82rem;">
                <?php if ($it['in_stock']): ?>
                  <span style="color:var(--ok);">In stock (<?php echo (int)$it['stock']; ?> available)</span>
                <?php else: ?>
                  <span style="color:var(--danger);">Only <?php echo (int)$it['stock']; ?> available</span>
                <?php endif; ?>
              </div>
              <div class="line"><?php echo e(format_inr($it['line_total'])); ?></div>
            </div>
            <div class="cart-controls" style="display:flex; align-items:center; gap:8px;">
              <div class="qty-box">
                <form method="POST" action="update_cart.php" style="margin:0;">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="key" value="<?php echo e($it['key']); ?>">
                  <input type="hidden" name="action" value="dec">
                  <button type="submit" aria-label="Decrease">&minus;</button>
                </form>
                <span><?php echo (int)$it['quantity']; ?></span>
                <form method="POST" action="update_cart.php" style="margin:0;">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="key" value="<?php echo e($it['key']); ?>">
                  <input type="hidden" name="action" value="inc">
                  <button type="submit" aria-label="Increase">+</button>
                </form>
              </div>
              <form method="POST" action="update_cart.php" style="margin:0;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="key" value="<?php echo e($it['key']); ?>">
                <input type="hidden" name="action" value="remove">
                <button type="submit" class="btn btn-danger btn-sm" aria-label="Remove item"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <aside class="dark-panel" style="position:sticky; top:94px;">
      <h3 style="color:var(--gold); font-size:1.35rem; margin-bottom:14px;">Order Summary</h3>
      <div class="sum-row"><span>Items (<?php echo (int)$totals['item_count']; ?>)</span><span><?php echo e(format_inr($totals['subtotal'])); ?></span></div>
      <?php if ($totals['discount'] > 0): ?>
        <div class="sum-row discount"><span>Coupon (<?php echo e($totals['coupon_code']); ?>)</span><span>&minus;<?php echo e(format_inr($totals['discount'])); ?></span></div>
      <?php endif; ?>
      <div class="sum-row"><span>GST (<?php echo e($totals['gst_rate']); ?>%)</span><span><?php echo e(format_inr($totals['tax'])); ?></span></div>
      <div class="sum-row">
        <span>Delivery</span>
        <span><?php echo $totals['shipping'] == 0 ? 'FREE' : e(format_inr($totals['shipping'])); ?></span>
      </div>
      <?php if ($totals['shipping'] > 0): ?>
        <div style="font-size:0.8rem; color:var(--muted); margin-top:4px;">Free shipping on orders of <?php echo e(format_inr($totals['free_threshold'])); ?> or more.</div>
      <?php endif; ?>

      <div class="sum-total">
        <span>Grand Total</span>
        <strong><?php echo e(format_inr($totals['total'])); ?></strong>
      </div>

      <?php if (!empty($items)): ?>
        <?php if (!empty($totals['coupon_code'])): ?>
          <form method="POST" action="apply_coupon.php" style="margin:14px 0 6px; display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="remove">
            <span style="font-size:0.86rem; color:#8fd18f;"><i class="fa-solid fa-tag"></i> <?php echo e($totals['coupon_code']); ?> applied</span>
            <button type="submit" class="btn btn-outline btn-sm" style="background:none; color:var(--muted); border-color:rgba(255,255,255,0.2);">Remove</button>
          </form>
        <?php else: ?>
          <form method="POST" action="apply_coupon.php" class="coupon-form">
            <?php echo csrf_field(); ?>
            <input type="text" name="coupon_code" placeholder="Coupon code (e.g. SHAHJI10)" required>
            <button type="submit" class="btn btn-outline btn-sm" style="border-color:var(--gold); color:var(--gold); background:none;">Apply</button>
          </form>
        <?php endif; ?>

        <a href="checkout.php" class="btn btn-gold btn-block" style="margin-top:14px; <?php echo !empty($totals['stock_issues']) ? 'pointer-events:none; opacity:.5;' : ''; ?>">
          Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
        </a>
      <?php endif; ?>
      <a href="collection.php" style="display:block; text-align:center; margin-top:14px; color:var(--gold); font-size:0.94rem;">Continue shopping</a>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
