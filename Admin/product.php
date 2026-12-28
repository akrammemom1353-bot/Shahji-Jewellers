<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

// Categories for dropdown
$categories = [];
$cr = $conn->query("SELECT id, name FROM categories ORDER BY sort_order ASC, name ASC");
if ($cr) while ($r = $cr->fetch_assoc()) $categories[] = $r;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $sku = trim((string)($_POST['sku'] ?? ''));
        $price = max(0, (float)($_POST['price'] ?? 0));
        $comparePrice = ($_POST['compare_price'] ?? '') !== '' ? (float)$_POST['compare_price'] : null;
        $material = trim((string)($_POST['material'] ?? ''));
        $purity = trim((string)($_POST['purity'] ?? ''));
        $weight = ($_POST['weight_grams'] ?? '') !== '' ? (float)$_POST['weight_grams'] : null;
        $dimensions = trim((string)($_POST['dimensions'] ?? ''));
        $variantsRaw = trim((string)($_POST['variants'] ?? ''));
        $shortDesc = trim((string)($_POST['short_description'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $stockQty = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $lowThresh = max(0, (int)($_POST['low_stock_threshold'] ?? 3));
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $price <= 0) {
            flash('admin', 'Product name and a positive price are required.', 'error');
            redirect('product.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        // Resolve category name
        $categoryName = '';
        foreach ($categories as $c) {
            if ((int)$c['id'] === $categoryId) { $categoryName = $c['name']; break; }
        }
        $catIdOrNull = $categoryId > 0 ? $categoryId : null;
        $variantsArr = array_values(array_filter(array_map('trim', explode(',', $variantsRaw))));
        $variantsJson = !empty($variantsArr) ? json_encode($variantsArr) : null;

        // Handle optional image upload
        $imageFile = trim((string)($_POST['existing_image'] ?? ''));
        $newUpload = false;
        if (!empty($_FILES['image']['name'])) {
            $up = validate_and_upload_image($_FILES['image']);
            if (!$up['ok']) {
                flash('admin', $up['error'], 'error');
                redirect('product.php' . ($id > 0 ? '?edit=' . $id : ''));
            }
            $imageFile = $up['filename'];
            $newUpload = true;
        }

        if ($id === 0 && $imageFile === '') {
            flash('admin', 'Please upload a primary product image.', 'error');
            redirect('product.php');
        }

        $conn->begin_transaction();
        try {
            if ($id > 0) {
                if ($sku === '') $sku = 'SHJ-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
                $stmt = $conn->prepare("UPDATE products SET
                    category_id=?, sku=?, name=?, category=?, short_description=?, description=?,
                    material=?, purity=?, weight_grams=?, dimensions=?, variants_json=?,
                    price=?, compare_price=?, image=?, is_featured=?, is_active=?
                    WHERE id=?");
                $stmt->bind_param(
                    'isssssssdssddsiii',
                    $catIdOrNull, $sku, $name, $categoryName, $shortDesc, $desc,
                    $material, $purity, $weight, $dimensions, $variantsJson,
                    $price, $comparePrice, $imageFile, $isFeatured, $isActive, $id
                );
                if (!$stmt->execute()) throw new RuntimeException($stmt->error);
                $stmt->close();

                // Update inventory & log delta
                $curRes = $conn->query("SELECT stock_quantity FROM inventory WHERE product_id = {$id} LIMIT 1");
                $oldStock = $curRes && ($cr = $curRes->fetch_assoc()) ? (int)$cr['stock_quantity'] : 0;
                $inv = $conn->prepare("INSERT INTO inventory (product_id, stock_quantity, low_stock_threshold) VALUES (?, ?, ?)
                                       ON DUPLICATE KEY UPDATE stock_quantity = VALUES(stock_quantity), low_stock_threshold = VALUES(low_stock_threshold)");
                $inv->bind_param('iii', $id, $stockQty, $lowThresh);
                $inv->execute();
                $inv->close();

                $delta = $stockQty - $oldStock;
                if ($delta !== 0) {
                    $adminId = (int)$admin['id'];
                    $reason = 'Manual stock adjustment (admin)';
                    $rt = 'admin';
                    $lg = $conn->prepare('INSERT INTO inventory_logs (product_id, change_qty, reason, reference_type, created_by_admin_id) VALUES (?, ?, ?, ?, ?)');
                    $lg->bind_param('iissi', $id, $delta, $reason, $rt, $adminId);
                    $lg->execute();
                    $lg->close();
                }

                if ($newUpload) {
                    $conn->query("UPDATE product_images SET is_primary = 0 WHERE product_id = {$id}");
                    $im = $conn->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)');
                    $im->bind_param('iss', $id, $imageFile, $name);
                    $im->execute();
                    $im->close();
                }

                $conn->commit();
                flash('admin', 'Product updated successfully.', 'ok');
            } else {
                $slug = slugify($name) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
                if ($sku === '') $sku = 'SHJ-' . strtoupper(bin2hex(random_bytes(3)));
                $stmt = $conn->prepare("INSERT INTO products
                    (category_id, sku, name, slug, category, short_description, description, material, purity, weight_grams, dimensions, variants_json, price, compare_price, image, is_featured, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param(
                    'issssssssdssddsii',
                    $catIdOrNull, $sku, $name, $slug, $categoryName, $shortDesc, $desc,
                    $material, $purity, $weight, $dimensions, $variantsJson,
                    $price, $comparePrice, $imageFile, $isFeatured, $isActive
                );
                if (!$stmt->execute()) throw new RuntimeException($stmt->error);
                $newId = (int)$conn->insert_id;
                $stmt->close();

                $inv = $conn->prepare('INSERT INTO inventory (product_id, stock_quantity, low_stock_threshold) VALUES (?, ?, ?)');
                $inv->bind_param('iii', $newId, $stockQty, $lowThresh);
                $inv->execute();
                $inv->close();

                $im = $conn->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (?, ?, ?, 1, 0)');
                $im->bind_param('iss', $newId, $imageFile, $name);
                $im->execute();
                $im->close();

                $adminId = (int)$admin['id'];
                $reason = 'Initial stock on product create';
                $rt = 'admin';
                $lg = $conn->prepare('INSERT INTO inventory_logs (product_id, change_qty, reason, reference_type, created_by_admin_id) VALUES (?, ?, ?, ?, ?)');
                $lg->bind_param('iissi', $newId, $stockQty, $reason, $rt, $adminId);
                $lg->execute();
                $lg->close();

                $conn->commit();
                flash('admin', 'Product created successfully.', 'ok');
            }
        } catch (Throwable $e) {
            $conn->rollback();
            flash('admin', 'Error saving product: ' . $e->getMessage(), 'error');
        }
        redirect('product.php');
    }

    if ($action === 'toggle_publish') {
        $id = (int)($_POST['id'] ?? 0);
        $conn->query("UPDATE products SET is_active = 1 - is_active WHERE id = {$id}");
        flash('admin', 'Product visibility updated.', 'ok');
        redirect('product.php');
    }

    if ($action === 'quick_stock') {
        $id = (int)($_POST['id'] ?? 0);
        $newStock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $curRes = $conn->query("SELECT stock_quantity FROM inventory WHERE product_id = {$id} LIMIT 1");
        $oldStock = $curRes && ($cr = $curRes->fetch_assoc()) ? (int)$cr['stock_quantity'] : 0;
        $inv = $conn->prepare('INSERT INTO inventory (product_id, stock_quantity) VALUES (?, ?) ON DUPLICATE KEY UPDATE stock_quantity = VALUES(stock_quantity)');
        $inv->bind_param('ii', $id, $newStock);
        $inv->execute();
        $inv->close();

        $delta = $newStock - $oldStock;
        if ($delta !== 0) {
            $aid = (int)$admin['id'];
            $reason = 'Quick stock update';
            $rt = 'admin';
            $lg = $conn->prepare('INSERT INTO inventory_logs (product_id, change_qty, reason, reference_type, created_by_admin_id) VALUES (?, ?, ?, ?, ?)');
            $lg->bind_param('iissi', $id, $delta, $reason, $rt, $aid);
            $lg->execute();
            $lg->close();
        }
        flash('admin', 'Stock updated.', 'ok');
        redirect('product.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Remove uploaded gallery images cleanly (order_items keeps snapshots with product_id SET NULL)
        $imRes = $conn->query("SELECT image_path FROM product_images WHERE product_id = {$id}");
        if ($imRes) {
            while ($ir = $imRes->fetch_assoc()) {
                safe_delete_upload($ir['image_path']);
            }
        }
        $d = $conn->prepare('DELETE FROM products WHERE id = ?');
        $d->bind_param('i', $id);
        $d->execute();
        $d->close();
        flash('admin', 'Product deleted (historical order snapshots preserved).', 'ok');
        redirect('product.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $es = $conn->prepare("SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity, COALESCE(i.low_stock_threshold, 3) AS low_stock_threshold FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.id = ? LIMIT 1");
    $es->bind_param('i', $eid);
    $es->execute();
    $edit = $es->get_result()->fetch_assoc();
    $es->close();
}

$editVariants = '';
if ($edit && !empty($edit['variants_json'])) {
    $arr = json_decode((string)$edit['variants_json'], true);
    if (is_array($arr)) $editVariants = implode(', ', $arr);
}

// Listing filters
$filter = trim((string)($_GET['filter'] ?? 'all'));
$search = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$types = '';
$params = [];
if ($filter === 'low_stock') {
    $where[] = 'COALESCE(i.stock_quantity, 0) <= COALESCE(i.low_stock_threshold, 3)';
} elseif ($filter === 'published') {
    $where[] = 'p.is_active = 1';
} elseif ($filter === 'hidden') {
    $where[] = 'p.is_active = 0';
} elseif ($filter !== 'all' && $filter !== '') {
    $where[] = 'LOWER(p.category) = LOWER(?)';
    $types .= 's';
    $params[] = $filter;
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.category LIKE ?)';
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}

$sql = "SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity, COALESCE(i.low_stock_threshold, 3) AS low_stock_threshold,
               (SELECT COUNT(*) FROM product_images pi WHERE pi.product_id = p.id) AS img_count
        FROM products p
        LEFT JOIN inventory i ON i.product_id = p.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.id DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

admin_header('Products & Inventory', 'Create, edit, publish, manage images, and update stock levels.', 'products', $admin);
?>

<section class="panel">
  <div class="panel-head">
    <h3><?php echo $edit ? 'Edit Product: ' . e($edit['name']) : 'Add New Product'; ?></h3>
    <?php if ($edit): ?><a href="product.php" class="btn btn-dark btn-sm">Cancel Edit</a><?php endif; ?>
  </div>
  <form method="POST" action="product.php" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <input type="hidden" name="existing_image" value="<?php echo e($edit['image'] ?? ''); ?>">

    <div class="form-grid">
      <div class="form-group"><label>Product Name *</label><input class="input" type="text" name="name" value="<?php echo e($edit['name'] ?? ''); ?>" required></div>
      <div class="form-group"><label>SKU</label><input class="input" type="text" name="sku" value="<?php echo e($edit['sku'] ?? ''); ?>" placeholder="auto-generated"></div>
      <div class="form-group">
        <label>Category *</label>
        <select class="input" name="category_id" required>
          <option value="">Select Category</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)($edit['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Price (₹) *</label><input class="input" type="number" step="0.01" min="1" name="price" value="<?php echo e($edit['price'] ?? ''); ?>" required></div>
      <div class="form-group"><label>Compare / MRP Price (₹)</label><input class="input" type="number" step="0.01" min="0" name="compare_price" value="<?php echo e($edit['compare_price'] ?? ''); ?>"></div>
      <div class="form-group"><label>Stock Quantity *</label><input class="input" type="number" min="0" name="stock_quantity" value="<?php echo (int)($edit['stock_quantity'] ?? 10); ?>" required></div>
      <div class="form-group"><label>Low Stock Alert At</label><input class="input" type="number" min="0" name="low_stock_threshold" value="<?php echo (int)($edit['low_stock_threshold'] ?? 3); ?>"></div>
      <div class="form-group"><label>Material</label><input class="input" type="text" name="material" value="<?php echo e($edit['material'] ?? ''); ?>" placeholder="e.g. 22K Yellow Gold"></div>
      <div class="form-group"><label>Purity</label><input class="input" type="text" name="purity" value="<?php echo e($edit['purity'] ?? ''); ?>" placeholder="e.g. 916 Hallmarked"></div>
      <div class="form-group"><label>Weight (grams)</label><input class="input" type="number" step="0.01" min="0" name="weight_grams" value="<?php echo e($edit['weight_grams'] ?? ''); ?>"></div>
      <div class="form-group"><label>Dimensions / Size Info</label><input class="input" type="text" name="dimensions" value="<?php echo e($edit['dimensions'] ?? ''); ?>" placeholder="e.g. Ring Size 12–18"></div>
      <div class="form-group"><label>Primary Image <?php echo $edit ? '(optional replace)' : '*'; ?></label><input class="input" type="file" name="image" accept="image/*" <?php echo $edit ? '' : 'required'; ?>></div>
      <div class="form-group full"><label>Variants (comma-separated, e.g. Size 12, Size 14, Size 16)</label><input class="input" type="text" name="variants" value="<?php echo e($editVariants); ?>"></div>
      <div class="form-group full"><label>Short Description</label><input class="input" type="text" name="short_description" value="<?php echo e($edit['short_description'] ?? ''); ?>"></div>
      <div class="form-group full"><label>Full Description</label><textarea class="input" name="description"><?php echo e($edit['description'] ?? ''); ?></textarea></div>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; margin-top:14px;">
      <div style="display:flex; gap:18px; flex-wrap:wrap;">
        <label style="display:flex; align-items:center; gap:7px; cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" <?php echo ($edit === null || (int)$edit['is_active'] === 1) ? 'checked' : ''; ?>> Published
        </label>
        <label style="display:flex; align-items:center; gap:7px; cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" <?php echo !empty($edit['is_featured']) ? 'checked' : ''; ?>> Featured on Home
        </label>
      </div>
      <button type="submit" class="btn btn-gold"><i class="fa-solid fa-save"></i> <?php echo $edit ? 'Update Product' : 'Add Product'; ?></button>
    </div>
  </form>
</section>

<!-- Filters & Search -->
<div class="toolbar">
  <a href="product.php?filter=all" class="filter-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
  <a href="product.php?filter=published" class="filter-pill <?php echo $filter === 'published' ? 'active' : ''; ?>">Published</a>
  <a href="product.php?filter=hidden" class="filter-pill <?php echo $filter === 'hidden' ? 'active' : ''; ?>">Hidden</a>
  <a href="product.php?filter=low_stock" class="filter-pill <?php echo $filter === 'low_stock' ? 'active' : ''; ?>">Low Stock</a>
  <?php foreach ($categories as $c): ?>
    <a href="product.php?filter=<?php echo urlencode($c['name']); ?>" class="filter-pill <?php echo strcasecmp($filter, $c['name']) === 0 ? 'active' : ''; ?>"><?php echo e($c['name']); ?></a>
  <?php endforeach; ?>
  <form method="GET" action="product.php" style="margin-left:auto; display:flex; gap:8px;">
    <input type="hidden" name="filter" value="<?php echo e($filter); ?>">
    <input class="input" type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search name or SKU..." style="width:210px; padding:7px 12px;">
    <button type="submit" class="btn btn-dark btn-sm">Search</button>
  </form>
</div>

<div class="table-wrap">
  <table class="table">
    <thead>
      <tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (empty($products)): ?>
        <tr class="empty-row"><td colspan="7">No products match your filter.</td></tr>
      <?php else: foreach ($products as $p):
        $pid = (int)$p['id'];
        $stk = (int)$p['stock_quantity'];
        $low = $stk <= (int)$p['low_stock_threshold'];
      ?>
        <tr>
          <td><img class="thumb" src="<?php echo e(resolve_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>"></td>
          <td>
            <strong><?php echo e($p['name']); ?></strong>
            <?php if ((int)$p['is_featured'] === 1): ?> <span class="pill pill-gold">Featured</span><?php endif; ?>
            <div style="font-size:11.5px; color:var(--muted);">SKU: <?php echo e($p['sku']); ?> &middot; <?php echo (int)$p['img_count']; ?> img(s)</div>
          </td>
          <td><span class="pill pill-muted"><?php echo e($p['category'] ?: 'Uncategorized'); ?></span></td>
          <td class="price-gold"><?php echo e(format_inr($p['price'])); ?></td>
          <td>
            <form method="POST" action="product.php" style="display:flex; gap:5px; align-items:center; margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="quick_stock">
              <input type="hidden" name="id" value="<?php echo $pid; ?>">
              <input class="input" type="number" name="stock_quantity" min="0" value="<?php echo $stk; ?>" style="width:72px; padding:5px 8px; border-color:<?php echo $low ? 'rgba(232,184,90,0.6)' : 'var(--line)'; ?>;">
              <button type="submit" class="btn btn-dark btn-sm" title="Update Stock"><i class="fa-solid fa-check"></i></button>
            </form>
          </td>
          <td><span class="pill <?php echo (int)$p['is_active'] === 1 ? 'pill-ok' : 'pill-muted'; ?>"><?php echo (int)$p['is_active'] === 1 ? 'Published' : 'Hidden'; ?></span></td>
          <td class="actions-cell">
            <a href="product.php?edit=<?php echo $pid; ?>" class="btn btn-dark btn-sm" title="Edit"><i class="fa-solid fa-pen"></i></a>
            <a href="product_images.php?product_id=<?php echo $pid; ?>" class="btn btn-dark btn-sm" title="Manage Images"><i class="fa-solid fa-images"></i></a>
            <form method="POST" action="product.php" style="margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle_publish">
              <input type="hidden" name="id" value="<?php echo $pid; ?>">
              <button type="submit" class="btn btn-dark btn-sm" title="<?php echo (int)$p['is_active'] === 1 ? 'Unpublish' : 'Publish'; ?>">
                <i class="fa-solid <?php echo (int)$p['is_active'] === 1 ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
              </button>
            </form>
            <form method="POST" action="product.php" style="margin:0;" onsubmit="return confirm('Delete this product? Historical order records will remain intact.');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo $pid; ?>">
              <button type="submit" class="btn btn-danger btn-sm" title="Delete"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
