<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

$pid = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? 0);
$ps = $conn->prepare('SELECT id, name, sku, image FROM products WHERE id = ? LIMIT 1');
$ps->bind_param('i', $pid);
$ps->execute();
$product = $ps->get_result()->fetch_assoc();
$ps->close();

if (!$product) {
    flash('admin', 'Product not found.', 'error');
    redirect('product.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'upload') {
        if (empty($_FILES['image']['name'])) {
            flash('admin', 'Please choose an image file.', 'error');
        } else {
            $up = validate_and_upload_image($_FILES['image']);
            if (!$up['ok']) {
                flash('admin', $up['error'], 'error');
            } else {
                $alt = trim((string)($_POST['alt_text'] ?? $product['name']));
                $setPrimary = !empty($_POST['is_primary']) ? 1 : 0;
                $sortOrder = (int)($_POST['sort_order'] ?? 0);
                if ($setPrimary === 1) {
                    $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = {$pid}");
                    $upP = $conn->prepare('UPDATE products SET image = ? WHERE id = ?');
                    $upP->bind_param('si', $up['filename'], $pid);
                    $upP->execute();
                    $upP->close();
                }
                $ins = $conn->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, ?, ?)');
                $ins->bind_param('issii', $pid, $up['filename'], $alt, $setPrimary, $sortOrder);
                $ins->execute();
                $ins->close();
                flash('admin', 'Image uploaded successfully.', 'ok');
            }
        }
        redirect('product_images.php?product_id=' . $pid);
    }

    if ($action === 'set_primary') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $gs = $conn->prepare('SELECT image_path FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
        $gs->bind_param('ii', $imgId, $pid);
        $gs->execute();
        $row = $gs->get_result()->fetch_assoc();
        $gs->close();
        if ($row) {
            $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = {$pid}");
            $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = {$imgId} AND product_id = {$pid}");
            $upP = $conn->prepare('UPDATE products SET image = ? WHERE id = ?');
            $upP->bind_param('si', $row['image_path'], $pid);
            $upP->execute();
            $upP->close();
            flash('admin', 'Primary image updated.', 'ok');
        }
        redirect('product_images.php?product_id=' . $pid);
    }

    if ($action === 'delete') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $gs = $conn->prepare('SELECT image_path, is_primary FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
        $gs->bind_param('ii', $imgId, $pid);
        $gs->execute();
        $row = $gs->get_result()->fetch_assoc();
        $gs->close();
        if ($row) {
            safe_delete_upload($row['image_path']);
            $conn->query("DELETE FROM product_images WHERE id = {$imgId} AND product_id = {$pid}");
            if ((int)$row['is_primary'] === 1) {
                $nxt = $conn->query("SELECT id, image_path FROM product_images WHERE product_id = {$pid} ORDER BY sort_order ASC, id ASC LIMIT 1");
                if ($nxt && ($nr = $nxt->fetch_assoc())) {
                    $conn->query("UPDATE product_images SET is_primary = 1 WHERE id = " . (int)$nr['id']);
                    $upP = $conn->prepare('UPDATE products SET image = ? WHERE id = ?');
                    $upP->bind_param('si', $nr['image_path'], $pid);
                    $upP->execute();
                    $upP->close();
                }
            }
            flash('admin', 'Image removed.', 'ok');
        }
        redirect('product_images.php?product_id=' . $pid);
    }
}

$images = [];
$rs = $conn->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
$rs->bind_param('i', $pid);
$rs->execute();
$images = $rs->get_result()->fetch_all(MYSQLI_ASSOC);
$rs->close();

admin_header('Product Images', $product['name'] . ' (SKU: ' . $product['sku'] . ')', 'products', $admin);
?>

<div style="margin-bottom:16px;"><a href="product.php" class="btn btn-dark btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Products</a></div>

<section class="panel">
  <div class="panel-head"><h3>Upload New Image</h3><span>JPG, PNG, WEBP, GIF &middot; max 5MB</span></div>
  <form method="POST" action="product_images.php" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="upload">
    <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
    <div class="form-grid">
      <div class="form-group"><label>Image File *</label><input class="input" type="file" name="image" accept="image/*" required></div>
      <div class="form-group"><label>Alt Text</label><input class="input" type="text" name="alt_text" value="<?php echo e($product['name']); ?>"></div>
      <div class="form-group"><label>Sort Order</label><input class="input" type="number" name="sort_order" value="0"></div>
    </div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
      <label style="display:flex; align-items:center; gap:7px; cursor:pointer;"><input type="checkbox" name="is_primary" value="1"> Set as primary thumbnail</label>
      <button type="submit" class="btn btn-gold"><i class="fa-solid fa-upload"></i> Upload Image</button>
    </div>
  </form>
</section>

<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:16px;">
  <?php if (empty($images)): ?>
    <div class="panel"><p style="color:var(--muted);">No gallery images uploaded yet.</p></div>
  <?php else: foreach ($images as $im): ?>
    <div class="panel" style="margin-bottom:0; padding:12px;">
      <img src="<?php echo e(resolve_image_url($im['image_path'])); ?>" alt="<?php echo e($im['alt_text']); ?>" style="width:100%; height:180px; object-fit:cover; border-radius:10px; border:1px solid var(--line);">
      <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center; gap:6px;">
        <?php if ((int)$im['is_primary'] === 1): ?>
          <span class="pill pill-gold">Primary</span>
        <?php else: ?>
          <form method="POST" action="product_images.php" style="margin:0;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="set_primary">
            <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
            <input type="hidden" name="image_id" value="<?php echo (int)$im['id']; ?>">
            <button type="submit" class="btn btn-dark btn-sm">Make Primary</button>
          </form>
        <?php endif; ?>
        <form method="POST" action="product_images.php" style="margin:0;" onsubmit="return confirm('Delete this image?');">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
          <input type="hidden" name="image_id" value="<?php echo (int)$im['id']; ?>">
          <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<?php admin_footer(); ?>
