<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', trim((string)($_POST['code'] ?? ''))));
        $desc = trim((string)($_POST['description'] ?? ''));
        $type = ($_POST['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $value = max(0, (float)($_POST['discount_value'] ?? 0));
        $minOrder = max(0, (float)($_POST['min_order_amount'] ?? 0));
        $maxDisc = ($_POST['max_discount_amount'] ?? '') !== '' ? (float)$_POST['max_discount_amount'] : null;
        $usageLimit = ($_POST['usage_limit'] ?? '') !== '' ? (int)$_POST['usage_limit'] : null;
        $startsAt = ($_POST['starts_at'] ?? '') !== '' ? str_replace('T', ' ', (string)$_POST['starts_at']) : null;
        $expiresAt = ($_POST['expires_at'] ?? '') !== '' ? str_replace('T', ' ', (string)$_POST['expires_at']) : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $value <= 0) {
            flash('admin', 'Coupon code and positive discount value are required.', 'error');
            redirect('coupons.php');
        }

        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE coupons SET code=?, description=?, discount_type=?, discount_value=?, min_order_amount=?, max_discount_amount=?, usage_limit=?, starts_at=?, expires_at=?, is_active=? WHERE id=?');
            $stmt->bind_param('sssdddissii', $code, $desc, $type, $value, $minOrder, $maxDisc, $usageLimit, $startsAt, $expiresAt, $isActive, $id);
            $ok = $stmt->execute();
            $stmt->close();
            flash('admin', $ok ? 'Coupon updated.' : 'Failed (code may already exist).', $ok ? 'ok' : 'error');
        } else {
            $stmt = $conn->prepare('INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount_amount, usage_limit, starts_at, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('sssdddissi', $code, $desc, $type, $value, $minOrder, $maxDisc, $usageLimit, $startsAt, $expiresAt, $isActive);
            $ok = $stmt->execute();
            $stmt->close();
            flash('admin', $ok ? 'Coupon created.' : 'Failed (code may already exist).', $ok ? 'ok' : 'error');
        }
        redirect('coupons.php');
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $conn->query("UPDATE coupons SET is_active = 1 - is_active WHERE id = {$id}");
        flash('admin', 'Coupon status updated.', 'ok');
        redirect('coupons.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $conn->query("DELETE FROM coupons WHERE id = {$id}");
        flash('admin', 'Coupon deleted.', 'ok');
        redirect('coupons.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $es = $conn->prepare('SELECT * FROM coupons WHERE id = ? LIMIT 1');
    $es->bind_param('i', $eid);
    $es->execute();
    $edit = $es->get_result()->fetch_assoc();
    $es->close();
}

$coupons = $conn->query('SELECT * FROM coupons ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);

admin_header('Coupons & Discounts', 'Create and manage promotional discount codes.', 'coupons', $admin);
?>

<section class="panel">
  <div class="panel-head">
    <h3><?php echo $edit ? 'Edit Coupon: ' . e($edit['code']) : 'Create Coupon'; ?></h3>
    <?php if ($edit): ?><a href="coupons.php" class="btn btn-dark btn-sm">Cancel Edit</a><?php endif; ?>
  </div>
  <form method="POST" action="coupons.php">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($edit['id'] ?? 0); ?>">
    <div class="form-grid">
      <div class="form-group"><label>Coupon Code *</label><input class="input" type="text" name="code" value="<?php echo e($edit['code'] ?? ''); ?>" placeholder="SHAHJI15" style="text-transform:uppercase;" required></div>
      <div class="form-group">
        <label>Discount Type *</label>
        <select class="input" name="discount_type">
          <option value="percent" <?php echo ($edit['discount_type'] ?? 'percent') === 'percent' ? 'selected' : ''; ?>>Percentage (%)</option>
          <option value="fixed" <?php echo ($edit['discount_type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>Fixed Amount (₹)</option>
        </select>
      </div>
      <div class="form-group"><label>Discount Value *</label><input class="input" type="number" step="0.01" min="1" name="discount_value" value="<?php echo e($edit['discount_value'] ?? ''); ?>" required></div>
      <div class="form-group"><label>Min Order Amount (₹)</label><input class="input" type="number" step="0.01" min="0" name="min_order_amount" value="<?php echo e($edit['min_order_amount'] ?? 0); ?>"></div>
      <div class="form-group"><label>Max Discount Cap (₹)</label><input class="input" type="number" step="0.01" min="0" name="max_discount_amount" value="<?php echo e($edit['max_discount_amount'] ?? ''); ?>"></div>
      <div class="form-group"><label>Usage Limit</label><input class="input" type="number" min="1" name="usage_limit" value="<?php echo e($edit['usage_limit'] ?? ''); ?>" placeholder="Unlimited"></div>
      <div class="form-group"><label>Starts At</label><input class="input" type="datetime-local" name="starts_at" value="<?php echo !empty($edit['starts_at']) ? date('Y-m-d\TH:i', strtotime($edit['starts_at'])) : ''; ?>"></div>
      <div class="form-group"><label>Expires At</label><input class="input" type="datetime-local" name="expires_at" value="<?php echo !empty($edit['expires_at']) ? date('Y-m-d\TH:i', strtotime($edit['expires_at'])) : ''; ?>"></div>
      <div class="form-group full"><label>Description</label><input class="input" type="text" name="description" value="<?php echo e($edit['description'] ?? ''); ?>" placeholder="Shown on home page Offers band"></div>
    </div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px;">
      <label style="display:flex; align-items:center; gap:7px; cursor:pointer;"><input type="checkbox" name="is_active" value="1" <?php echo ($edit === null || (int)$edit['is_active'] === 1) ? 'checked' : ''; ?>> Active</label>
      <button type="submit" class="btn btn-gold"><?php echo $edit ? 'Update Coupon' : 'Save Coupon'; ?></button>
    </div>
  </form>
</section>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Usage</th><th>Validity</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($coupons)): ?>
        <tr class="empty-row"><td colspan="7">No coupons created yet.</td></tr>
      <?php else: foreach ($coupons as $cp): ?>
        <tr>
          <td><strong style="color:var(--gold); letter-spacing:0.06em;"><?php echo e($cp['code']); ?></strong><div style="font-size:11.5px; color:var(--muted);"><?php echo e($cp['description']); ?></div></td>
          <td><?php echo $cp['discount_type'] === 'percent' ? e($cp['discount_value']) . '%' : e(format_inr($cp['discount_value'])); ?><?php if ($cp['max_discount_amount']) echo ' <small style="color:var(--muted);">(max ' . e(format_inr($cp['max_discount_amount'])) . ')</small>'; ?></td>
          <td><?php echo e(format_inr($cp['min_order_amount'])); ?></td>
          <td><?php echo (int)$cp['used_count']; ?> / <?php echo $cp['usage_limit'] !== null ? (int)$cp['usage_limit'] : '∞'; ?></td>
          <td style="font-size:12px; color:var(--muted);"><?php echo $cp['expires_at'] ? 'Until ' . e(date('d M Y', strtotime($cp['expires_at']))) : 'No expiry'; ?></td>
          <td><span class="pill <?php echo (int)$cp['is_active'] === 1 ? 'pill-ok' : 'pill-muted'; ?>"><?php echo (int)$cp['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
          <td class="actions-cell">
            <a href="coupons.php?edit=<?php echo (int)$cp['id']; ?>" class="btn btn-dark btn-sm"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" action="coupons.php" style="margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?php echo (int)$cp['id']; ?>">
              <button type="submit" class="btn btn-dark btn-sm"><?php echo (int)$cp['is_active'] === 1 ? 'Pause' : 'Enable'; ?></button>
            </form>
            <form method="POST" action="coupons.php" style="margin:0;" onsubmit="return confirm('Delete this coupon?');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo (int)$cp['id']; ?>">
              <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
