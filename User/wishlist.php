<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$user = current_user();
$items = [];
if ($user) {
    $conn = get_db();
    $uid = (int)$user['id'];
    $stmt = $conn->prepare("
        SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity
        FROM wishlists w
        INNER JOIN products p ON p.id = w.product_id AND p.is_active = 1
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $items[] = $r;
    }
    $stmt->close();
}

$pageTitle = 'My Wishlist - Shahji Jewellers';
$activeNav = 'wishlist';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>My Wishlist</h1>
  <p>Your saved jewellery pieces in one place.</p>
</section>

<section class="container-lg">
  <?php if (!$user): ?>
    <div class="empty-state">
      <i class="fa-regular fa-heart"></i>
      <h3>Sign in to view your wishlist</h3>
      <p>Save your favourite gold, diamond, and bridal pieces across sessions.</p>
      <a href="Login_singup.php" class="btn btn-gold">Login / Sign up</a>
    </div>
  <?php elseif (empty($items)): ?>
    <div class="empty-state">
      <i class="fa-regular fa-gem"></i>
      <h3>Your wishlist is empty</h3>
      <p>Tap the heart icon on any piece in our collection to save it here.</p>
      <a href="collection.php" class="btn btn-dark">Browse Collection</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($items as $p):
        $pid = (int)$p['id'];
        $stock = (int)$p['stock_quantity'];
      ?>
        <article class="jewellery-card">
          <button type="button" class="wish-btn active" onclick="toggleWishlist(<?php echo $pid; ?>, this); this.closest('article').remove();" aria-label="Remove from wishlist">
            <i class="fa-solid fa-heart"></i>
          </button>
          <a href="product.php?id=<?php echo $pid; ?>" class="jewellery-img">
            <img src="<?php echo e(resolve_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>" loading="lazy">
          </a>
          <div class="card-body">
            <div class="cat-label"><?php echo e($p['category']); ?></div>
            <a href="product.php?id=<?php echo $pid; ?>" class="card-title"><?php echo e($p['name']); ?></a>
            <div class="price-row"><span class="price-now"><?php echo e(format_inr($p['price'])); ?></span></div>
            <div class="card-actions">
              <a href="product.php?id=<?php echo $pid; ?>" class="btn btn-outline btn-sm">Details</a>
              <button type="button" class="btn btn-gold btn-sm" <?php echo $stock <= 0 ? 'disabled' : ''; ?> onclick="addToCartAjax(<?php echo $pid; ?>, 1, '', true)">
                <i class="fa-solid fa-cart-shopping"></i> <?php echo $stock <= 0 ? 'Sold Out' : 'Move to Cart'; ?>
              </button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
