<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$conn = get_db();
$wishIds = user_wishlist_product_ids();

// Featured products (up to 6)
$featured = [];
$fRes = $conn->query("
    SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.is_active = 1
    ORDER BY p.is_featured DESC, p.id DESC
    LIMIT 6
");
if ($fRes) {
    while ($row = $fRes->fetch_assoc()) {
        $featured[] = $row;
    }
}

// Categories
$categories = [];
$cRes = $conn->query("
    SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
    FROM categories c
    WHERE c.is_active = 1
    ORDER BY c.sort_order ASC, c.name ASC
    LIMIT 6
");
if ($cRes) {
    while ($row = $cRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Active offers / coupons
$offers = [];
$oRes = $conn->query("
    SELECT code, description, discount_type, discount_value, min_order_amount
    FROM coupons
    WHERE is_active = 1
      AND (starts_at IS NULL OR starts_at <= NOW())
      AND (expires_at IS NULL OR expires_at >= NOW())
      AND (usage_limit IS NULL OR used_count < usage_limit)
    ORDER BY id DESC
    LIMIT 3
");
if ($oRes) {
    while ($row = $oRes->fetch_assoc()) {
        $offers[] = $row;
    }
}

$pageTitle = 'Shahji Jewellers';
$activeNav = 'home';
$extraHead = <<<'CSS'
<style>
  .hero {
    position:relative; overflow:hidden; isolation:isolate;
    color:var(--text);
    background:
      radial-gradient(900px 560px at 15% 15%, rgba(232,192,90,0.30), transparent 60%),
      radial-gradient(700px 500px at 90% 95%, rgba(185,138,30,0.22), transparent 60%),
      linear-gradient(135deg, rgba(13,10,7,0.92), rgba(26,19,10,0.95)),
      #0d0a07;
  }
  .hero::before {
    content:""; position:absolute; inset:0; z-index:-1;
    background:
      repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
      repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
    mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
    -webkit-mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
  }
  .hero-inner {
    max-width:1280px; margin:0 auto; padding:100px 24px 108px;
    display:grid; grid-template-columns:1.2fr 0.8fr; gap:48px; align-items:center;
  }
  .hero h1 {
    font-size:clamp(2.5rem, 5.2vw, 4.6rem); font-weight:700; line-height:1.06; letter-spacing:-0.01em;
    background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
    -webkit-background-clip:text; background-clip:text; color:transparent;
  }
  .hero .para { margin-top:20px; max-width:520px; font-size:1.1rem; line-height:1.75; color:var(--muted); }
  .hero-actions { margin-top:32px; display:flex; flex-wrap:wrap; gap:14px; }
  .view-btn {
    display:inline-flex; align-items:center; gap:10px; padding:15px 30px; border-radius:14px;
    background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
    color:#1a1206; font-weight:600; font-size:1.02rem;
    box-shadow:0 10px 26px rgba(185,138,30,0.38); transition:transform .2s, box-shadow .2s;
  }
  .view-btn:hover { transform:translateY(-3px); box-shadow:0 16px 34px rgba(185,138,30,0.5); }
  .ghost-btn {
    display:inline-flex; align-items:center; gap:10px; padding:15px 26px; border-radius:14px;
    border:1px solid rgba(232,192,90,0.5); color:var(--gold); font-weight:500; transition:background .25s;
  }
  .ghost-btn:hover { background:var(--gold-soft); }
  .gem-stage { position:relative; aspect-ratio:1; max-width:360px; margin:0 auto; width:100%; }
  .ring { position:absolute; inset:0; border-radius:50%; border:1px solid rgba(232,192,90,0.35); }
  .ring.r2 { inset:12%; border-color:rgba(232,192,90,0.22); }
  .ring.r3 { inset:24%; border-color:rgba(232,192,90,0.14); }
  .gem-stage .core {
    position:absolute; inset:0; display:grid; place-items:center;
    font-size:6rem; color:var(--gold); filter:drop-shadow(0 0 28px rgba(232,192,90,0.55));
  }
  .gem-stage .core i { animation:float 6s ease-in-out infinite; }
  @keyframes float { 0%,100% { transform:translateY(0) } 50% { transform:translateY(-10px) } }

  .trust {
    background:var(--ink-2); color:var(--text);
    border-top:1px solid rgba(232,192,90,0.2); border-bottom:1px solid rgba(232,192,90,0.2);
  }
  .trust-inner {
    max-width:1280px; margin:0 auto; padding:22px 24px;
    display:grid; grid-template-columns:repeat(3, 1fr); gap:20px;
  }
  .trust-item { display:flex; align-items:center; gap:14px; justify-content:center; }
  .trust-item i { color:var(--gold); font-size:1.3rem; }

  .home-band { max-width:1280px; margin:0 auto; padding:70px 24px 20px; }
  .cat-grid {
    display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:20px;
  }
  .cat-card {
    position:relative; border-radius:18px; overflow:hidden; height:220px;
    background:#1a130a; border:1px solid var(--border); display:block;
    box-shadow:0 8px 22px rgba(80,58,10,0.12); transition:transform .3s, border-color .3s;
  }
  .cat-card:hover { transform:translateY(-6px); border-color:var(--gold); }
  .cat-card img { width:100%; height:100%; object-fit:cover; opacity:0.82; transition:transform .5s, opacity .3s; }
  .cat-card:hover img { transform:scale(1.07); opacity:0.95; }
  .cat-overlay {
    position:absolute; inset:0; display:flex; flex-direction:column; justify-content:flex-end;
    padding:18px; background:linear-gradient(to top, rgba(13,10,7,0.95) 0%, rgba(13,10,7,0.55) 45%, transparent 78%);
    color:var(--text);
  }
  .cat-overlay h3 { color:var(--gold); font-size:1.3rem; text-shadow:0 2px 6px rgba(0,0,0,0.65); }
  .cat-overlay span { font-size:0.85rem; color:var(--muted); }

  .offers-band {
    max-width:1280px; margin:64px auto 0; padding:0 24px;
  }
  .offers-box {
    background:linear-gradient(135deg, #16110b 0%, #24190c 55%, #0d0a07 100%);
    color:var(--text); border:1px solid rgba(232,192,90,0.34); border-radius:24px;
    padding:40px 36px; box-shadow:0 22px 50px rgba(13,10,7,0.28);
  }
  .offers-head { text-align:center; margin-bottom:28px; }
  .offers-head h2 { color:var(--gold); font-size:clamp(1.6rem, 3vw, 2.2rem); }
  .offers-head p { color:var(--muted); margin-top:6px; }
  .offers-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:18px; }
  .offer-card {
    background:rgba(255,255,255,0.04); border:1px dashed rgba(232,192,90,0.5);
    border-radius:16px; padding:20px; text-align:center;
  }
  .offer-code {
    display:inline-block; padding:6px 14px; border-radius:8px; margin-bottom:10px;
    background:var(--gold-soft); color:var(--gold); font-weight:700; letter-spacing:0.12em;
    border:1px solid rgba(232,192,90,0.45);
  }
  .offer-card p { color:var(--text); font-size:0.94rem; }
  .offer-card small { display:block; color:var(--muted); margin-top:6px; font-size:0.82rem; }

  .cta-band {
    margin-top:60px; text-align:center; padding:70px 24px; color:var(--text);
    background:
      radial-gradient(700px 400px at 50% 0%, rgba(232,192,90,0.24), transparent 62%),
      linear-gradient(135deg, #0d0a07, #1a130a 60%, #0d0a07);
    border-top:1px solid rgba(232,192,90,0.22);
  }
  .cta-band h2 {
    font-size:clamp(1.8rem, 3.4vw, 2.6rem);
    background:linear-gradient(120deg, #fff1c9, var(--gold), var(--gold-deep));
    -webkit-background-clip:text; background-clip:text; color:transparent;
  }
  .cta-band p { color:var(--muted); max-width:540px; margin:10px auto 26px; }

  @media (max-width: 900px) {
    .hero-inner { grid-template-columns:1fr; padding:64px 24px 72px; text-align:center; }
    .hero .para { margin-left:auto; margin-right:auto; }
    .hero-actions { justify-content:center; }
    .gem-stage { display:none; }
    .trust-inner { grid-template-columns:1fr; gap:12px; }
    .trust-item { justify-content:flex-start; }
  }
</style>
CSS;

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-inner">
    <div>
      <h1>Jewellery made for your finest moments.</h1>
      <p class="para">
        From dazzling gold to brilliant diamond collections, Shahji Jewellers crafts pieces
        that celebrate every occasion.
      </p>
      <div class="hero-actions">
        <a href="collection.php" class="view-btn">View Collection <i class="fa-solid fa-arrow-right"></i></a>
        <a href="Appoinment.php" class="ghost-btn"><i class="fa-regular fa-calendar"></i> Book an appointment</a>
      </div>
    </div>
    <div class="gem-stage" aria-hidden="true">
      <div class="ring"></div>
      <div class="ring r2"></div>
      <div class="ring r3"></div>
      <div class="core"><i class="fa-solid fa-gem"></i></div>
    </div>
  </div>
</section>

<!-- Trust strip -->
<section class="trust">
  <div class="trust-inner">
    <div class="trust-item"><i class="fa-solid fa-certificate"></i><span>BIS hallmarked gold</span></div>
    <div class="trust-item"><i class="fa-regular fa-gem"></i><span>Certified diamonds</span></div>
    <div class="trust-item"><i class="fa-solid fa-pen-ruler"></i><span>Custom designs on request</span></div>
  </div>
</section>

<!-- Shop by Category -->
<?php if (!empty($categories)): ?>
<section class="home-band">
  <div class="section-head">
    <h2>Shop by Category</h2>
    <p>Explore our curated collections across gold, diamond, silver, bridal, and timepieces.</p>
    <span class="bar"></span>
  </div>
  <div class="cat-grid">
    <?php foreach ($categories as $cat): ?>
      <a href="collection.php?category=<?php echo urlencode((string)$cat['slug']); ?>" class="cat-card">
        <img src="<?php echo e(resolve_image_url($cat['image'] ?: 'image.png')); ?>" alt="<?php echo e($cat['name']); ?>" loading="lazy">
        <div class="cat-overlay">
          <h3><?php echo e($cat['name']); ?></h3>
          <span><?php echo (int)$cat['product_count']; ?> design(s)</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Featured Jewellery -->
<section class="home-band" style="padding-bottom:60px;">
  <div class="section-head">
    <h2>Latest &amp; Featured Jewellery</h2>
    <p>Handpicked designs available for online ordering and store consultation.</p>
    <span class="bar"></span>
  </div>

  <div class="product-grid">
    <?php if (empty($featured)): ?>
      <div class="empty-state">
        <i class="fa-regular fa-gem"></i>
        <h3>Collection coming soon</h3>
        <p>Please check back shortly or visit our store in Ahmedabad.</p>
      </div>
    <?php else: ?>
      <?php foreach ($featured as $p):
        $pid = (int)$p['id'];
        $stock = (int)$p['stock_quantity'];
        $inWish = in_array($pid, $wishIds, true);
        $hasDiscount = !empty($p['compare_price']) && (float)$p['compare_price'] > (float)$p['price'];
      ?>
        <article class="jewellery-card">
          <div class="card-badges">
            <?php if ((int)$p['is_featured'] === 1): ?><span class="tag-badge">Featured</span><?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="tag-badge sale">Save <?php echo (int)round((1 - ((float)$p['price'] / (float)$p['compare_price'])) * 100); ?>%</span>
            <?php endif; ?>
            <?php if ($stock <= 0): ?><span class="tag-badge out">Out of Stock</span><?php elseif ($stock <= 3): ?><span class="tag-badge low">Only <?php echo $stock; ?> left</span><?php endif; ?>
          </div>

          <button type="button" class="wish-btn <?php echo $inWish ? 'active' : ''; ?>" onclick="toggleWishlist(<?php echo $pid; ?>, this)" aria-label="Save to wishlist">
            <i class="<?php echo $inWish ? 'fa-solid' : 'fa-regular'; ?> fa-heart"></i>
          </button>

          <a href="product.php?id=<?php echo $pid; ?>" class="jewellery-img">
            <img src="<?php echo e(resolve_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>" loading="lazy">
          </a>

          <div class="card-body">
            <?php if (!empty($p['category'])): ?><div class="cat-label"><?php echo e($p['category']); ?></div><?php endif; ?>
            <a href="product.php?id=<?php echo $pid; ?>" class="card-title"><?php echo e($p['name']); ?></a>
            <?php if (!empty($p['purity'])): ?><div class="card-meta"><?php echo e($p['purity']); ?></div><?php endif; ?>
            <div class="price-row">
              <span class="price-now"><?php echo e(format_inr($p['price'])); ?></span>
              <?php if ($hasDiscount): ?><span class="price-old"><?php echo e(format_inr($p['compare_price'])); ?></span><?php endif; ?>
            </div>
            <div class="card-actions">
              <a href="product.php?id=<?php echo $pid; ?>" class="btn btn-outline btn-sm"><i class="fa-regular fa-eye"></i> Details</a>
              <button type="button" class="btn btn-dark btn-sm" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="addToCartAjax(<?php echo $pid; ?>, 1, '', false)">
                <i class="fa-solid fa-cart-shopping"></i> <?php echo $stock <= 0 ? 'Sold Out' : 'Add'; ?>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div style="text-align:center; margin-top:38px;">
    <a href="collection.php" class="btn btn-dark">Browse Full Collection <i class="fa-solid fa-arrow-right"></i></a>
  </div>
</section>

<!-- Offers & Promotional Codes -->
<?php if (!empty($offers)): ?>
<section class="offers-band">
  <div class="offers-box">
    <div class="offers-head">
      <h2>Current Offers</h2>
      <p>Apply these codes in your cart or at checkout for instant savings.</p>
    </div>
    <div class="offers-grid">
      <?php foreach ($offers as $of): ?>
        <div class="offer-card">
          <div class="offer-code"><?php echo e($of['code']); ?></div>
          <p><?php echo e($of['description'] ?: ($of['discount_type'] === 'percent' ? $of['discount_value'] . '% off' : format_inr($of['discount_value']) . ' off')); ?></p>
          <small>Min. order <?php echo e(format_inr($of['min_order_amount'])); ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Store Consultation CTA -->
<section class="cta-band">
  <h2>Looking for a Custom Design?</h2>
  <p>Book a private consultation at our Ahmedabad showroom for bridal trousseaus, custom diamond pieces, or hallmarked gold guidance.</p>
  <a href="Appoinment.php" class="view-btn"><i class="fa-regular fa-calendar"></i> Book an Appointment</a>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
