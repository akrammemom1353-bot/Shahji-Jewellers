<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$conn = get_db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$product = null;
if ($id > 0) {
    $stmt = $conn->prepare("
        SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
               COALESCE(i.stock_quantity, 0) AS stock_quantity,
               COALESCE(i.low_stock_threshold, 3) AS low_stock_threshold
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE p.id = ? AND p.is_active = 1
        LIMIT 1
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found - Shahji Jewellers';
    $activeNav = 'collection';
    require_once __DIR__ . '/../includes/header.php';
    echo '<section class="container-md"><div class="empty-state"><i class="fa-regular fa-gem"></i><h3>Product not found</h3><p>This piece may have been removed or is currently unavailable.</p><a href="collection.php" class="btn btn-dark">Browse Collection</a></div></section>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Gallery images
$images = [];
$imStmt = $conn->prepare("SELECT image_path, alt_text, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC");
$imStmt->bind_param('i', $id);
$imStmt->execute();
$imRes = $imStmt->get_result();
while ($r = $imRes->fetch_assoc()) {
    $images[] = $r;
}
$imStmt->close();
if (empty($images) && !empty($product['image'])) {
    $images[] = ['image_path' => $product['image'], 'alt_text' => $product['name'], 'is_primary' => 1];
}

// Variants
$variants = [];
if (!empty($product['variants_json'])) {
    $decoded = json_decode((string)$product['variants_json'], true);
    if (is_array($decoded)) {
        $variants = array_values(array_filter(array_map('trim', $decoded)));
    }
}

// Related products
$related = [];
$catFilter = (string)($product['category'] ?? '');
$rStmt = $conn->prepare("
    SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.is_active = 1 AND p.id <> ? AND (p.category_id = ? OR LOWER(p.category) = LOWER(?))
    ORDER BY p.is_featured DESC, p.id DESC
    LIMIT 4
");
$cid = (int)($product['category_id'] ?? 0);
$rStmt->bind_param('iis', $id, $cid, $catFilter);
$rStmt->execute();
$rRes = $rStmt->get_result();
while ($r = $rRes->fetch_assoc()) {
    $related[] = $r;
}
$rStmt->close();

$stock = (int)$product['stock_quantity'];
$lowThresh = (int)$product['low_stock_threshold'];
$hasDiscount = !empty($product['compare_price']) && (float)$product['compare_price'] > (float)$product['price'];
$wishIds = user_wishlist_product_ids();
$inWish = in_array($id, $wishIds, true);

$pageTitle = $product['name'] . ' - Shahji Jewellers';
$activeNav = 'collection';
$extraHead = <<<'CSS'
<style>
  .breadcrumb { margin-bottom:22px; font-size:0.9rem; color:#8a7c60; display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
  .breadcrumb a:hover { color:var(--gold-deep); }
  .pd-grid { display:grid; grid-template-columns:1fr 1.05fr; gap:40px; align-items:start; }
  .gallery-main {
    background:#fff; border:1px solid var(--border); border-radius:22px; overflow:hidden;
    aspect-ratio:1 / 0.92; display:grid; place-items:center;
    box-shadow:0 12px 30px rgba(80,58,10,0.1);
  }
  .gallery-main img { width:100%; height:100%; object-fit:cover; display:block; }
  .thumb-row { display:flex; gap:10px; margin-top:14px; flex-wrap:wrap; }
  .thumb-btn {
    width:78px; height:78px; border-radius:12px; overflow:hidden; padding:0;
    border:2px solid var(--border); background:#fff; transition:border-color .2s;
  }
  .thumb-btn.active, .thumb-btn:hover { border-color:var(--gold-deep); }
  .thumb-btn img { width:100%; height:100%; object-fit:cover; display:block; }

  .pd-info h1 { font-size:clamp(1.8rem, 3.2vw, 2.5rem); color:var(--ink); line-height:1.18; }
  .pd-meta-top { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
  .pd-price { display:flex; align-items:baseline; gap:12px; margin:16px 0 6px; flex-wrap:wrap; }
  .pd-price .now { font-family:'Playfair Display', serif; font-size:2.1rem; font-weight:700; color:var(--gold-deep); }
  .pd-price .old { font-size:1.2rem; color:#9c917b; text-decoration:line-through; }
  .tax-note { font-size:0.86rem; color:#8a7c60; margin-bottom:18px; }

  .variant-list { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
  .variant-btn {
    padding:9px 16px; border-radius:10px; border:1px solid #d8c9a3; background:#fff; color:var(--ink); font-weight:500;
    transition:all .2s;
  }
  .variant-btn.active, .variant-btn:hover { background:var(--ink); color:var(--gold); border-color:var(--ink); }

  .qty-picker {
    display:inline-flex; align-items:center; border:1px solid #d8c9a3; border-radius:12px; background:#fff; overflow:hidden;
  }
  .qty-picker button { width:42px; height:42px; border:none; background:none; font-size:1.1rem; font-weight:600; color:var(--ink); }
  .qty-picker button:hover { background:var(--gold-soft); }
  .qty-picker input { width:52px; text-align:center; border:none; font-weight:600; font-size:1rem; background:transparent; }

  .pd-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:22px; }
  .pd-actions .btn { flex:1 1 160px; padding:14px 20px; }

  .specs-table { width:100%; border-collapse:collapse; margin-top:24px; border-top:1px solid var(--border); }
  .specs-table td { padding:11px 4px; border-bottom:1px solid #f1e8cf; font-size:0.95rem; }
  .specs-table td:first-child { color:#8a7c60; width:40%; }
  .specs-table td:last-child { font-weight:500; color:var(--ink); }

  @media (max-width: 860px) {
    .pd-grid { grid-template-columns:1fr; gap:26px; }
  }
</style>
CSS;

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container-lg">
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Home</a> <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
    <a href="collection.php">Collection</a>
    <?php if (!empty($product['category'])): ?>
      <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
      <a href="collection.php?category=<?php echo urlencode((string)($product['cat_slug'] ?: strtolower($product['category']))); ?>"><?php echo e($product['category']); ?></a>
    <?php endif; ?>
    <i class="fa-solid fa-chevron-right" style="font-size:0.65rem;"></i>
    <span><?php echo e($product['name']); ?></span>
  </nav>

  <div class="pd-grid">
    <!-- Gallery -->
    <div>
      <div class="gallery-main">
        <img id="mainGalleryImg" src="<?php echo e(resolve_image_url($images[0]['image_path'] ?? '')); ?>" alt="<?php echo e($product['name']); ?>">
      </div>
      <?php if (count($images) > 1): ?>
        <div class="thumb-row">
          <?php foreach ($images as $idx => $im):
            $url = resolve_image_url($im['image_path']);
          ?>
            <button type="button" class="thumb-btn <?php echo $idx === 0 ? 'active' : ''; ?>" onclick="switchGallery('<?php echo e($url); ?>', this)">
              <img src="<?php echo e($url); ?>" alt="<?php echo e($im['alt_text'] ?: $product['name']); ?>">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Product Details -->
    <div class="card-surface pd-info">
      <div class="pd-meta-top">
        <?php if (!empty($product['category'])): ?><span class="cat-label" style="margin:0;"><?php echo e($product['category']); ?></span><?php endif; ?>
        <?php if (!empty($product['sku'])): ?><span style="font-size:0.82rem; color:#8a7c60;">SKU: <?php echo e($product['sku']); ?></span><?php endif; ?>
        <?php if ($stock <= 0): ?>
          <span class="status-pill status-cancelled"><i class="fa-solid fa-circle-xmark"></i> Out of Stock</span>
        <?php elseif ($stock <= $lowThresh): ?>
          <span class="status-pill status-pending"><i class="fa-solid fa-triangle-exclamation"></i> Low Stock (<?php echo $stock; ?> left)</span>
        <?php else: ?>
          <span class="status-pill status-delivered"><i class="fa-solid fa-circle-check"></i> In Stock (<?php echo $stock; ?> available)</span>
        <?php endif; ?>
      </div>

      <h1><?php echo e($product['name']); ?></h1>

      <div class="pd-price">
        <span class="now"><?php echo e(format_inr($product['price'])); ?></span>
        <?php if ($hasDiscount): ?>
          <span class="old"><?php echo e(format_inr($product['compare_price'])); ?></span>
          <span class="tag-badge sale">Save <?php echo (int)round((1 - ((float)$product['price'] / (float)$product['compare_price'])) * 100); ?>%</span>
        <?php endif; ?>
      </div>
      <div class="tax-note">GST (<?php echo e(app_config('gst_rate', 3)); ?>%) &amp; delivery calculated at checkout. Free shipping above <?php echo e(format_inr(app_config('free_shipping_threshold', 25000))); ?>.</div>

      <?php if (!empty($product['short_description'])): ?>
        <p style="color:#4a3f2b; font-size:1.02rem;"><?php echo e($product['short_description']); ?></p>
      <?php endif; ?>

      <?php if (!empty($variants)): ?>
        <div style="margin-top:20px;">
          <label style="font-weight:600; font-size:0.9rem; color:var(--ink);">Select Size / Variant</label>
          <div class="variant-list" id="variantList">
            <?php foreach ($variants as $idx => $v): ?>
              <button type="button" class="variant-btn <?php echo $idx === 0 ? 'active' : ''; ?>" data-variant="<?php echo e($v); ?>" onclick="pickVariant(this)"><?php echo e($v); ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($stock > 0): ?>
        <div style="margin-top:22px; display:flex; align-items:center; gap:14px;">
          <label for="pdQty" style="font-weight:600; font-size:0.9rem; color:var(--ink);">Quantity</label>
          <div class="qty-picker">
            <button type="button" onclick="stepQty(-1)" aria-label="Decrease">&minus;</button>
            <input type="number" id="pdQty" value="1" min="1" max="<?php echo $stock; ?>" readonly>
            <button type="button" onclick="stepQty(1)" aria-label="Increase">+</button>
          </div>
        </div>
      <?php endif; ?>

      <div class="pd-actions">
        <button type="button" class="btn btn-dark" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="pdAdd(false)">
          <i class="fa-solid fa-cart-shopping"></i> <?php echo $stock <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
        </button>
        <button type="button" class="btn btn-gold" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="pdAdd(true)">
          <i class="fa-solid fa-bolt"></i> Buy Now
        </button>
        <button type="button" class="btn btn-outline <?php echo $inWish ? 'active' : ''; ?>" style="flex:0 0 auto; width:54px;" onclick="toggleWishlist(<?php echo $id; ?>, this)" aria-label="Save to wishlist">
          <i class="<?php echo $inWish ? 'fa-solid' : 'fa-regular'; ?> fa-heart" style="color:<?php echo $inWish ? 'var(--danger)' : 'inherit'; ?>;"></i>
        </button>
      </div>

      <?php if (!empty($product['description'])): ?>
        <div style="margin-top:26px; padding-top:20px; border-top:1px solid var(--border);">
          <h3 style="font-size:1.15rem; margin-bottom:8px; color:var(--ink);">Description</h3>
          <p style="color:#5a4d36; line-height:1.75;"><?php echo nl2br(e($product['description'])); ?></p>
        </div>
      <?php endif; ?>

      <table class="specs-table">
        <tbody>
          <?php if (!empty($product['material'])): ?><tr><td>Material</td><td><?php echo e($product['material']); ?></td></tr><?php endif; ?>
          <?php if (!empty($product['purity'])): ?><tr><td>Purity / Certification</td><td><?php echo e($product['purity']); ?></td></tr><?php endif; ?>
          <?php if (!empty($product['weight_grams'])): ?><tr><td>Approximate Weight</td><td><?php echo e(rtrim(rtrim((string)$product['weight_grams'], '0'), '.')); ?> grams</td></tr><?php endif; ?>
          <?php if (!empty($product['dimensions'])): ?><tr><td>Dimensions / Sizing</td><td><?php echo e($product['dimensions']); ?></td></tr><?php endif; ?>
          <tr><td>Availability</td><td><?php echo $stock > 0 ? $stock . ' in stock' : 'Currently unavailable'; ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Related Products -->
  <?php if (!empty($related)): ?>
    <section style="margin-top:70px;">
      <div class="section-head">
        <h2>Related Jewellery</h2>
        <span class="bar"></span>
      </div>
      <div class="product-grid">
        <?php foreach ($related as $rp):
          $rid = (int)$rp['id'];
          $rStock = (int)$rp['stock_quantity'];
        ?>
          <article class="jewellery-card">
            <a href="product.php?id=<?php echo $rid; ?>" class="jewellery-img">
              <img src="<?php echo e(resolve_image_url($rp['image'])); ?>" alt="<?php echo e($rp['name']); ?>" loading="lazy">
            </a>
            <div class="card-body">
              <div class="cat-label"><?php echo e($rp['category']); ?></div>
              <a href="product.php?id=<?php echo $rid; ?>" class="card-title"><?php echo e($rp['name']); ?></a>
              <div class="price-row"><span class="price-now"><?php echo e(format_inr($rp['price'])); ?></span></div>
              <div class="card-actions">
                <a href="product.php?id=<?php echo $rid; ?>" class="btn btn-outline btn-sm">Details</a>
                <button type="button" class="btn btn-dark btn-sm" <?php echo $rStock <= 0 ? 'disabled' : ''; ?> onclick="addToCartAjax(<?php echo $rid; ?>, 1, '', false)">
                  <i class="fa-solid fa-cart-shopping"></i> Add
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</section>

<?php
$defaultVar = !empty($variants) ? json_encode($variants[0]) : '""';
$extraScripts = <<<JS
<script>
let selectedVariant = {$defaultVar};
const maxStock = {$stock};

function switchGallery(src, btn) {
  document.getElementById('mainGalleryImg').src = src;
  document.querySelectorAll('.thumb-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}
function pickVariant(btn) {
  selectedVariant = btn.getAttribute('data-variant') || '';
  document.querySelectorAll('.variant-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}
function stepQty(delta) {
  const input = document.getElementById('pdQty');
  if (!input) return;
  let val = parseInt(input.value || '1', 10) + delta;
  val = Math.max(1, Math.min(maxStock, val));
  input.value = val;
}
function pdAdd(buyNow) {
  const qty = parseInt(document.getElementById('pdQty')?.value || '1', 10);
  addToCartAjax({$id}, qty, selectedVariant, buyNow);
}
</script>
JS;
require_once __DIR__ . '/../includes/footer.php';
?>
