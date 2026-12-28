<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $slug = slugify((string)($_POST['slug'] ?: $name));
        $desc = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            flash('admin', 'Category name is required.', 'error');
            redirect('categories.php');
        }

        $imageFile = trim((string)($_POST['existing_image'] ?? ''));
        if (!empty($_FILES['image']['name'])) {
            $up = validate_and_upload_image($_FILES['image']);
            if (!$up['ok']) {
                flash('admin', $up['error'], 'error');
                redirect('categories.php');
            }
            $imageFile = $up['filename'];
        }

        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE categories SET name=?, slug=?, description=?, image=?, sort_order=?, is_active=? WHERE id=?');
            $stmt->bind_param('ssssiii', $name, $slug, $desc, $imageFile, $sortOrder, $isActive, $id);
            if ($stmt->execute()) {
                flash('admin', 'Category updated successfully.', 'ok');
            } else {
                flash('admin', 'Update failed (slug may already exist).', 'error');
            }
            $stmt->close();
        } else {
            $stmt = $conn->prepare('INSERT INTO categories (name, slug, description, image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssii', $name, $slug, $desc, $imageFile, $sortOrder, $isActive);
            if ($stmt->execute()) {
                flash('admin', 'Category created successfully.', 'ok');
            } else {
                flash('admin', 'Create failed (slug may already exist).', 'error');
            }
            $stmt->close();
        }
        redirect('categories.php');
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $conn->query("UPDATE categories SET is_active = 1 - is_active WHERE id = {$id}");
        flash('admin', 'Category visibility updated.', 'ok');
        redirect('categories.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $del = $conn->prepare('DELETE FROM categories WHERE id = ?');
        $del->bind_param('i', $id);
        $del->execute();
        $del->close();
        flash('admin', 'Category deleted (linked products remain intact).', 'ok');
        redirect('categories.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $es = $conn->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $es->bind_param('i', $eid);
    $es->execute();
    $edit = $es->get_result()->fetch_assoc();
    $es->close();
}

$cats = [];
$r = $conn->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS pcount FROM categories c ORDER BY c.sort_order ASC, c.name ASC');
if ($r) while ($row = $r->fetch_assoc()) $cats[] = $row;

admin_header('Categories', 'Organize your jewellery catalogue into categories.', 'categories', $admin);
?>

<section class="panel">
  <div class="panel-head">
    <h3><?php echo $edit ? 'Edit Category: ' . e($edit['name']) : 'Add New Category'; ?></h3>
    <?php if ($edit): ?><a href="categories.php" class="btn btn-dark btn-sm">Cancel Edit</a><?php endif; ?>
  </div>
  <form method="POST" action="categories.php" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <input type="hidden" name="existing_image" value="<?php echo e($edit['image'] ?? ''); ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Name *</label>
        <input class="input" type="text" name="name" value="<?php echo e($edit['name'] ?? ''); ?>" required>
      </div>
      <div class="form-group">
        <label>Slug (optional)</label>
        <input class="input" type="text" name="slug" value="<?php echo e($edit['slug'] ?? ''); ?>" placeholder="auto-generated">
      </div>
      <div class="form-group">
        <label>Sort Order</label>
        <input class="input" type="number" name="sort_order" value="<?php echo (int)($edit['sort_order'] ?? 0); ?>">
      </div>
      <div class="form-group">
        <label>Cover Image (JPG/PNG/WEBP, max 5MB)</label>
        <input class="input" type="file" name="image" accept="image/*">
      </div>
      <div class="form-group full">
        <label>Description</label>
        <input class="input" type="text" name="description" value="<?php echo e($edit['description'] ?? ''); ?>">
      </div>
    </div>
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-top:14px;">
      <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
        <input type="checkbox" name="is_active" value="1" <?php echo ($edit === null || (int)$edit['is_active'] === 1) ? 'checked' : ''; ?>>
        <span>Published (visible on storefront)</span>
      </label>
      <button type="submit" class="btn btn-gold"><?php echo $edit ? 'Update Category' : 'Create Category'; ?></button>
    </div>
  </form>
</section>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Image</th><th>Name</th><th>Slug</th><th>Products</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($cats)): ?>
        <tr class="empty-row"><td colspan="7">No categories created yet.</td></tr>
      <?php else: foreach ($cats as $c): ?>
        <tr>
          <td><img class="thumb" src="<?php echo e(resolve_image_url($c['image'] ?: 'image.png')); ?>" alt="<?php echo e($c['name']); ?>"></td>
          <td><strong><?php echo e($c['name']); ?></strong></td>
          <td style="color:var(--muted);"><?php echo e($c['slug']); ?></td>
          <td><?php echo (int)$c['pcount']; ?></td>
          <td><?php echo (int)$c['sort_order']; ?></td>
          <td><span class="pill <?php echo (int)$c['is_active'] === 1 ? 'pill-ok' : 'pill-muted'; ?>"><?php echo (int)$c['is_active'] === 1 ? 'Published' : 'Hidden'; ?></span></td>
          <td class="actions-cell">
            <a href="categories.php?edit=<?php echo (int)$c['id']; ?>" class="btn btn-dark btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <form method="POST" action="categories.php" style="margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
              <button type="submit" class="btn btn-dark btn-sm"><?php echo (int)$c['is_active'] === 1 ? 'Hide' : 'Publish'; ?></button>
            </form>
            <form method="POST" action="categories.php" style="margin:0;" onsubmit="return confirm('Delete this category?');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
              <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
