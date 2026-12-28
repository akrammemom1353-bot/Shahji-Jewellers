<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$user = require_user();
$conn = get_db();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $addrId = (int)($_POST['id'] ?? 0);
        $label = trim((string)($_POST['label'] ?? 'Home'));
        $recipient = trim((string)($_POST['recipient_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $line1 = trim((string)($_POST['address_line1'] ?? ''));
        $line2 = trim((string)($_POST['address_line2'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $state = trim((string)($_POST['state'] ?? ''));
        $postal = trim((string)($_POST['postal_code'] ?? ''));
        $isDefault = !empty($_POST['is_default']) ? 1 : 0;

        if ($recipient === '' || $phone === '' || $line1 === '' || $city === '' || $state === '' || $postal === '') {
            flash('addr', 'Please fill in all required address fields.', 'error');
            redirect('addresses.php');
        }

        if ($isDefault === 1) {
            $u = $conn->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
            $u->bind_param('i', $uid);
            $u->execute();
            $u->close();
        }

        if ($addrId > 0) {
            $stmt = $conn->prepare('UPDATE addresses SET label=?, recipient_name=?, phone=?, address_line1=?, address_line2=?, city=?, state=?, postal_code=?, is_default=? WHERE id=? AND user_id=?');
            $stmt->bind_param('ssssssssiii', $label, $recipient, $phone, $line1, $line2, $city, $state, $postal, $isDefault, $addrId, $uid);
            $stmt->execute();
            $stmt->close();
            flash('addr', 'Address updated.', 'ok');
        } else {
            $stmt = $conn->prepare('INSERT INTO addresses (user_id, label, recipient_name, phone, address_line1, address_line2, city, state, postal_code, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issssssssi', $uid, $label, $recipient, $phone, $line1, $line2, $city, $state, $postal, $isDefault);
            $stmt->execute();
            $stmt->close();
            flash('addr', 'Address saved to your address book.', 'ok');
        }
        redirect('addresses.php');
    }

    if ($action === 'set_default') {
        $addrId = (int)($_POST['id'] ?? 0);
        $u1 = $conn->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
        $u1->bind_param('i', $uid);
        $u1->execute();
        $u1->close();
        $u2 = $conn->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?');
        $u2->bind_param('ii', $addrId, $uid);
        $u2->execute();
        $u2->close();
        flash('addr', 'Default address updated.', 'ok');
        redirect('addresses.php');
    }

    if ($action === 'delete') {
        $addrId = (int)($_POST['id'] ?? 0);
        $d = $conn->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
        $d->bind_param('ii', $addrId, $uid);
        $d->execute();
        $d->close();
        flash('addr', 'Address removed.', 'ok');
        redirect('addresses.php');
    }
}

$editAddr = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $es = $conn->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
    $es->bind_param('ii', $eid, $uid);
    $es->execute();
    $editAddr = $es->get_result()->fetch_assoc();
    $es->close();
}

$addresses = [];
$stmt = $conn->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $addresses[] = $r;
}
$stmt->close();

$pageTitle = 'Address Book - Shahji Jewellers';
$activeNav = 'account';
$extraHead = <<<'CSS'
<style>
  .addr-layout { display:grid; grid-template-columns:1fr 1fr; gap:24px; align-items:start; }
  .addr-card { border:1px solid var(--border); border-radius:16px; padding:18px; background:#fff; margin-bottom:14px; }
  .addr-card.default { border-color:var(--gold); box-shadow:0 0 0 3px var(--gold-soft); }
  .addr-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; gap:8px; }
  @media (max-width: 820px) { .addr-layout { grid-template-columns:1fr; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>Address Book</h1>
  <p>Save shipping addresses for faster checkout.</p>
</section>

<section class="container-md">
  <?php echo render_flash('addr'); ?>
  <div style="margin-bottom:18px;"><a href="profile.php" style="color:var(--gold-deep); font-weight:600;"><i class="fa-solid fa-arrow-left"></i> Back to My Profile</a></div>

  <div class="addr-layout">
    <!-- List -->
    <div>
      <h3 style="margin-bottom:14px; color:var(--ink);">Saved Addresses (<?php echo count($addresses); ?>)</h3>
      <?php if (empty($addresses)): ?>
        <div class="empty-state">
          <i class="fa-solid fa-location-dot"></i>
          <h3>No addresses saved</h3>
          <p>Add your delivery address using the form to speed up checkout.</p>
        </div>
      <?php else: ?>
        <?php foreach ($addresses as $a): ?>
          <div class="addr-card <?php echo (int)$a['is_default'] === 1 ? 'default' : ''; ?>">
            <div class="addr-head">
              <strong><?php echo e($a['label']); ?> &mdash; <?php echo e($a['recipient_name']); ?></strong>
              <?php if ((int)$a['is_default'] === 1): ?><span class="status-pill status-delivered">Default</span><?php endif; ?>
            </div>
            <p style="color:#5a4d36; font-size:0.94rem;">
              <?php echo e($a['address_line1']); ?><?php if (!empty($a['address_line2'])) echo ', ' . e($a['address_line2']); ?><br>
              <?php echo e($a['city'] . ', ' . $a['state'] . ' - ' . $a['postal_code']); ?><br>
              Phone: <?php echo e($a['phone']); ?>
            </p>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a href="addresses.php?edit=<?php echo (int)$a['id']; ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
              <?php if ((int)$a['is_default'] !== 1): ?>
                <form method="POST" action="addresses.php" style="margin:0;">
                  <?php echo csrf_field(); ?>
                  <input type="hidden" name="action" value="set_default">
                  <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                  <button type="submit" class="btn btn-dark btn-sm">Set Default</button>
                </form>
              <?php endif; ?>
              <form method="POST" action="addresses.php" style="margin:0;" onsubmit="return confirm('Delete this address?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Form -->
    <div class="card-surface">
      <h3 style="margin-bottom:16px; color:var(--ink);"><?php echo $editAddr ? 'Edit Address' : 'Add New Address'; ?></h3>
      <form method="POST" action="addresses.php">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo (int)($editAddr['id'] ?? 0); ?>">
        <div class="form-grid">
          <div class="form-group">
            <label>Label (Home / Office)</label>
            <input type="text" name="label" class="form-control" value="<?php echo e($editAddr['label'] ?? 'Home'); ?>" required>
          </div>
          <div class="form-group">
            <label>Recipient Name *</label>
            <input type="text" name="recipient_name" class="form-control" value="<?php echo e($editAddr['recipient_name'] ?? $user['full_name'] ?? ''); ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Phone *</label>
          <input type="tel" name="phone" class="form-control" value="<?php echo e($editAddr['phone'] ?? $user['phone'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
          <label>Address Line 1 *</label>
          <input type="text" name="address_line1" class="form-control" value="<?php echo e($editAddr['address_line1'] ?? ''); ?>" placeholder="House/Flat No., Building, Street" required>
        </div>
        <div class="form-group">
          <label>Address Line 2</label>
          <input type="text" name="address_line2" class="form-control" value="<?php echo e($editAddr['address_line2'] ?? ''); ?>" placeholder="Area, Landmark (optional)">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>City *</label>
            <input type="text" name="city" class="form-control" value="<?php echo e($editAddr['city'] ?? ''); ?>" required>
          </div>
          <div class="form-group">
            <label>State *</label>
            <input type="text" name="state" class="form-control" value="<?php echo e($editAddr['state'] ?? 'Gujarat'); ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Postal / PIN Code *</label>
          <input type="text" name="postal_code" class="form-control" value="<?php echo e($editAddr['postal_code'] ?? ''); ?>" required>
        </div>
        <label style="display:flex; align-items:center; gap:8px; margin-bottom:16px; cursor:pointer;">
          <input type="checkbox" name="is_default" value="1" <?php echo !empty($editAddr['is_default']) ? 'checked' : ''; ?>>
          <span>Make this my default shipping address</span>
        </label>
        <div style="display:flex; gap:10px;">
          <button type="submit" class="btn btn-gold"><?php echo $editAddr ? 'Update Address' : 'Save Address'; ?></button>
          <?php if ($editAddr): ?><a href="addresses.php" class="btn btn-outline">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
