<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$conn = get_db();
$wishIds = user_wishlist_product_ids();

// Load categories for filter
$categories = [];
$cRes = $conn->query("SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
if ($cRes) {
    while ($row = $cRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Filters
$search   = trim((string)($_GET['search'] ?? ''));
$catSlug  = trim((string)($_GET['category'] ?? ''));
$minPrice = ($_GET['min_price'] ?? '') !== '' ? max(0, (float)$_GET['min_price']) : null;
$maxPrice = ($_GET['max_price'] ?? '') !== '' ? max(0, (float)$_GET['max_price']) : null;
$inStock  = !empty($_GET['in_stock']);
$sort     = (string)($_GET['sort'] ?? 'newest');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 9;

$where = ['p.is_active = 1'];
$types = '';
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(p.name LIKE ? OR p.category LIKE ? OR p.sku LIKE ? OR p.material LIKE ?)';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
if ($catSlug !== '' && $catSlug !== 'all') {
    $where[] = '(c.slug = ? OR LOWER(p.category) = LOWER(?))';
    $types .= 'ss';
    array_push($params, $catSlug, $catSlug);
}
if ($minPrice !== null) {
    $where[] = 'p.price >= ?';
    $types .= 'd';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'p.price <= ?';
    $types .= 'd';
    $params[] = $maxPrice;
}
if ($inStock) {
    $where[] = 'COALESCE(i.stock_quantity, 0) > 0';
}

$whereSql = implode(' AND ', $where);

$orderBy = 'p.id DESC';
switch ($sort) {
    case 'price_asc':  $orderBy = 'p.price ASC, p.id DESC'; break;
    case 'price_desc': $orderBy = 'p.price DESC, p.id DESC'; break;
    case 'featured':   $orderBy = 'p.is_featured DESC, p.id DESC'; break;
    case 'name_asc':   $orderBy = 'p.name ASC'; break;
    default:           $orderBy = 'p.id DESC'; break;
}

// Count total matching products
$countSql = "
    SELECT COUNT(*) AS cnt
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE {$whereSql}
";
$cStmt = $conn->prepare($countSql);
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalItems = (int)($cStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$cStmt->close();

$meta = paginate_meta($totalItems, $page, $perPage);

// Fetch page rows
$dataSql = "
    SELECT p.*, c.slug AS category_slug, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT ? OFFSET ?
";
$dTypes = $types . 'ii';
$dParams = array_merge($params, [$meta['per_page'], $meta['offset']]);
$dStmt = $conn->prepare($dataSql);
$dStmt->bind_param($dTypes, ...$dParams);
$dStmt->execute();
$res = $dStmt->get_result();
$products = [];
while ($row = $res->fetch_assoc()) {
    $products[] = $row;
}
$dStmt->close();

function build_page_url(int $p): string
{
    $qs = $_GET;
    $qs['page'] = $p;
    return 'collection.php?' . http_build_query($qs);
}

$pageTitle = 'Shahji Jewellers - Collection';
$activeNav = 'collection';
$extraHead = <<<'CSS'
<style>
  .filter-bar {
    max-width:1280px; margin:-28px auto 0; padding:0 24px; position:relative; z-index:10;
  }
  .filter-card {
    background:#fff; border:1px solid var(--border); border-radius:20px;
    padding:18px 20px; box-shadow:0 16px 36px rgba(80,58,10,0.14);
  }
  .filter-grid {
    display:grid; grid-template-columns:1.6fr 1fr 0.7fr 0.7fr 1fr auto; gap:10px; align-items:end;
  }
  .filter-grid label { display:block; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:#8a7c60; margin-bottom:4px; }
  .filter-chips {
    display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-top:14px; padding-top:14px; border-top:1px solid #f1e8cf;
  }
  .chip {
    padding:6px 14px; border-radius:999px; font-size:0.86rem; font-weight:500;
    border:1px solid var(--border); background:#fdfaf2; color:#5a4d36; transition:all .2s;
  }
  .chip:hover { border-color:var(--gold); color:var(--ink); }
  .chip.active { background:var(--ink); color:var(--gold); border-color:var(--ink); }
  .results-meta {
    display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;
    margin-bottom:24px; color:#6d604a; font-size:0.95rem;
  }
  @media (max-width: 1020px) {
    .filter-grid { grid-template-columns:1fr 1fr; }
  }
  @media (max-width: 560px) {
    .filter-grid { grid-template-columns:1fr; }
  }
</style>
CSS;

require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head" style="padding-bottom:78px;">
  <h1>Our Exclusive Collection</h1>
  <p>Experience timeless craftsmanship — search, filter by category or price, and discover pieces made for every occasion.</p>
</section>

<!-- Filter Bar -->
<section class="filter-bar">
  <form method="GET" action="collection.php" class="filter-card">
    <div class="filter-grid">
      <div>
        <label for="fSearch">Search</label>
        <input id="fSearch" type="text" name="search" class="form-control" placeholder="Ring, necklace, diamond..." value="<?php echo e($search); ?>">
      </div>
      <div>
        <label for="fCat">Category</label>
        <select id="fCat" name="category" class="form-control">
          <option value="">All Categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?php echo e($c['slug']); ?>" <?php echo strtolower($catSlug) === strtolower($c['slug']) ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="fMin">Min ₹</label>
        <input id="fMin" type="number" name="min_price" min="0" step="100" class="form-control" placeholder="0" value="<?php echo $minPrice !== null ? e($minPrice) : ''; ?>">
      </div>
      <div>
        <label for="fMax">Max ₹</label>
        <input id="fMax" type="number" name="max_price" min="0" step="100" class="form-control" placeholder="Any" value="<?php echo $maxPrice !== null ? e($maxPrice) : ''; ?>">
      </div>
      <div>
        <label for="fSort">Sort By</label>
        <select id="fSort" name="sort" class="form-control">
          <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
          <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
          <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
          <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
          <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
        </select>
      </div>
      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-dark"><i class="fa-solid fa-sliders"></i> Apply</button>
      </div>
    </div>

    <div class="filter-chips">
      <a href="collection.php" class="chip <?php echo $catSlug === '' ? 'active' : ''; ?>">All</a>
      <?php foreach ($categories as $c): ?>
        <a href="collection.php?<?php echo e(http_build_query(array_merge($_GET, ['category' => $c['slug'], 'page' => 1]))); ?>"
           class="chip <?php echo strtolower($catSlug) === strtolower($c['slug']) ? 'active' : ''; ?>"><?php echo e($c['name']); ?></a>
      <?php endforeach; ?>
      <label style="margin-left:auto; display:inline-flex; align-items:center; gap:6px; font-size:0.88rem; cursor:pointer; color:#5a4d36;">
        <input type="checkbox" name="in_stock" value="1" <?php echo $inStock ? 'checked' : ''; ?> onchange="this.form.submit()"> In stock only
      </label>
    </div>
  </form>
</section>

<!-- Collection Grid -->
<section class="container-lg">
  <div class="results-meta">
    <span>Showing <strong><?php echo count($products); ?></strong> of <strong><?php echo $totalItems; ?></strong> jewellery piece(s)</span>
    <?php if ($search !== '' || $catSlug !== '' || $minPrice !== null || $maxPrice !== null || $inStock): ?>
      <a href="collection.php" style="color:var(--gold-deep); font-weight:600;"><i class="fa-solid fa-rotate-left"></i> Clear all filters</a>
    <?php endif; ?>
  </div>

  <div class="product-grid">
    <?php if (empty($products)): ?>
      <div class="empty-state">
        <i class="fa-regular fa-gem"></i>
        <h3>No jewellery found</h3>
        <p>Try adjusting your search keywords, category, or price range.</p>
        <a href="collection.php" class="btn btn-dark">View Full Collection</a>
      </div>
    <?php else: ?>
      <?php foreach ($products as $p):
        $pid = (int)$p['id'];
        $stock = (int)$p['stock_quantity'];
        $inWish = in_array($pid, $wishIds, true);
        $hasDiscount = !empty($p['compare_price']) && (float)$p['compare_price'] > (float)$p['price'];
      ?>
        <article class="jewellery-card">
          <div class="card-badges">
            <?php if ((int)$p['is_featured'] === 1): ?><span class="tag-badge">Featured</span><?php endif; ?>
            <?php if ($hasDiscount): ?>
              <span class="tag-badge sale">-<?php echo (int)round((1 - ((float)$p['price'] / (float)$p['compare_price'])) * 100); ?>%</span>
            <?php endif; ?>
            <?php if ($stock <= 0): ?><span class="tag-badge out">Out of Stock</span><?php elseif ($stock <= 3): ?><span class="tag-badge low">Low Stock</span><?php endif; ?>
          </div>

          <button type="button" class="wish-btn <?php echo $inWish ? 'active' : ''; ?>" onclick="toggleWishlist(<?php echo $pid; ?>, this)" aria-label="Toggle wishlist">
            <i class="<?php echo $inWish ? 'fa-solid' : 'fa-regular'; ?> fa-heart"></i>
          </button>

          <a href="product.php?id=<?php echo $pid; ?>" class="jewellery-img">
            <img src="<?php echo e(resolve_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>" loading="lazy">
          </a>

          <div class="card-body">
            <?php if (!empty($p['category'])): ?><div class="cat-label"><?php echo e($p['category']); ?></div><?php endif; ?>
            <a href="product.php?id=<?php echo $pid; ?>" class="card-title"><?php echo e($p['name']); ?></a>
            <?php if (!empty($p['material']) || !empty($p['weight_grams'])): ?>
              <div class="card-meta">
                <?php echo e($p['material'] ?? ''); ?>
                <?php if (!empty($p['weight_grams'])): ?> &middot; <?php echo e(rtrim(rtrim((string)$p['weight_grams'], '0'), '.')); ?>g<?php endif; ?>
              </div>
            <?php endif; ?>
            <div class="price-row">
              <span class="price-now"><?php echo e(format_inr($p['price'])); ?></span>
              <?php if ($hasDiscount): ?><span class="price-old"><?php echo e(format_inr($p['compare_price'])); ?></span><?php endif; ?>
            </div>
            <div class="card-actions">
              <button type="button" class="btn btn-gold btn-sm" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="addToCartAjax(<?php echo $pid; ?>, 1, '', true)">
                <i class="fa-solid fa-bolt"></i> Buy Now
              </button>
              <button type="button" class="btn btn-dark btn-sm" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="addToCartAjax(<?php echo $pid; ?>, 1, '', false)">
                <i class="fa-solid fa-cart-shopping"></i> <?php echo $stock <= 0 ? 'Sold Out' : 'Add'; ?>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?php if ($meta['total_pages'] > 1): ?>
    <nav class="pagination" aria-label="Pagination">
      <?php if ($meta['page'] > 1): ?>
        <a href="<?php echo e(build_page_url($meta['page'] - 1)); ?>">&laquo; Prev</a>
      <?php endif; ?>
      <?php for ($i = 1; $i <= $meta['total_pages']; $i++): ?>
        <?php if ($i === $meta['page']): ?>
          <span class="current"><?php echo $i; ?></span>
        <?php else: ?>
          <a href="<?php echo e(build_page_url($i)); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($meta['page'] < $meta['total_pages']): ?>
        <a href="<?php echo e(build_page_url($meta['page'] + 1)); ?>">Next &raquo;</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
