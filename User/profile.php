<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_service.php';

$user = require_user();
$conn = get_db();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if (strlen($fullName) < 2) {
            flash('profile', 'Full name must be at least 2 characters.', 'error');
        } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            flash('profile', 'Please enter a valid phone number.', 'error');
        } else {
            $stmt = $conn->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $stmt->bind_param('ssi', $fullName, $phone, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['user_name'] = $fullName;
            flash('profile', 'Profile updated successfully.', 'ok');
        }
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($current, (string)$row['password_hash'])) {
            flash('profile', 'Current password is incorrect.', 'error');
        } elseif (strlen($newPass) < 8) {
            flash('profile', 'New password must be at least 8 characters.', 'error');
        } elseif ($newPass !== $confirm) {
            flash('profile', 'New passwords do not match.', 'error');
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $up = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $up->bind_param('si', $hash, $uid);
            $up->execute();
            $up->close();
            flash('profile', 'Password changed successfully.', 'ok');
        }
        redirect('profile.php');
    }
}

// Refresh user details
$stmt = $conn->prepare('SELECT username, full_name, email, phone, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $uid);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$orderCnt = 0;
$oStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM orders WHERE user_id = ?');
$oStmt->bind_param('i', $uid);
$oStmt->execute();
$orderCnt = (int)($oStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$oStmt->close();

$addrCnt = 0;
$aStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM addresses WHERE user_id = ?');
$aStmt->bind_param('i', $uid);
$aStmt->execute();
$addrCnt = (int)($aStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$aStmt->close();

$wishCnt = wishlist_count();

$pageTitle = 'My Profile - Shahji Jewellers';
$activeNav = 'account';
$extraHead = <<<'CSS'
<style>
  .acct-grid { display:grid; grid-template-columns:260px 1fr; gap:26px; align-items:start; }
  .acct-nav a {
    display:flex; align-items:center; gap:10px; padding:12px 14px; border-radius:12px;
    color:#5a4d36; font-weight:500; transition:all .2s; margin-bottom:4px;
  }
  .acct-nav a:hover, .acct-nav a.active { background:var(--gold-soft); color:var(--ink); }
  .acct-stats { display:grid; grid-template-columns:repeat(3, 1fr); gap:14px; margin-bottom:22px; }
  .stat-mini { background:#fdfaf2; border:1px solid var(--border); border-radius:14px; padding:16px; text-align:center; }
  .stat-mini strong { display:block; font-family:'Playfair Display', serif; font-size:1.7rem; color:var(--gold-deep); }
  .stat-mini span { font-size:0.86rem; color:#6d604a; }
  @media (max-width: 820px) { .acct-grid { grid-template-columns:1fr; } .acct-stats { grid-template-columns:1fr; } }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>My Account</h1>
  <p>Manage your profile details, security, orders, and saved addresses.</p>
</section>

<section class="container-md">
  <?php echo render_flash('profile'); ?>
  <div class="acct-grid">
    <aside class="card-surface acct-nav" style="padding:18px;">
      <a href="profile.php" class="active"><i class="fa-regular fa-id-card"></i> My Profile</a>
      <a href="orders.php"><i class="fa-solid fa-box"></i> My Orders</a>
      <a href="addresses.php"><i class="fa-solid fa-location-dot"></i> Address Book</a>
      <a href="wishlist.php"><i class="fa-regular fa-heart"></i> Wishlist</a>
      <form method="POST" action="logout.php" style="margin-top:10px;">
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn btn-danger btn-block btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
      </form>
    </aside>

    <div>
      <div class="acct-stats">
        <a href="orders.php" class="stat-mini"><strong><?php echo $orderCnt; ?></strong><span>Orders Placed</span></a>
        <a href="wishlist.php" class="stat-mini"><strong><?php echo $wishCnt; ?></strong><span>Wishlist Items</span></a>
        <a href="addresses.php" class="stat-mini"><strong><?php echo $addrCnt; ?></strong><span>Saved Addresses</span></a>
      </div>

      <div class="card-surface" style="margin-bottom:22px;">
        <h3 style="margin-bottom:16px; color:var(--ink);">Personal Information</h3>
        <form method="POST" action="profile.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="form-grid">
            <div class="form-group">
              <label>Username</label>
              <input type="text" class="form-control" value="<?php echo e($profile['username']); ?>" disabled>
            </div>
            <div class="form-group">
              <label>Email</label>
              <input type="email" class="form-control" value="<?php echo e($profile['email']); ?>" disabled>
            </div>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="fullName">Full Name *</label>
              <input id="fullName" type="text" name="full_name" class="form-control" value="<?php echo e($profile['full_name']); ?>" required>
            </div>
            <div class="form-group">
              <label for="phone">Phone Number</label>
              <input id="phone" type="tel" name="phone" class="form-control" value="<?php echo e($profile['phone']); ?>">
            </div>
          </div>
          <button type="submit" class="btn btn-gold">Save Changes</button>
        </form>
      </div>

      <div class="card-surface">
        <h3 style="margin-bottom:16px; color:var(--ink);">Change Password</h3>
        <form method="POST" action="profile.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label for="curPass">Current Password *</label>
            <input id="curPass" type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label for="newPass">New Password (min 8 chars) *</label>
              <input id="newPass" type="password" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
              <label for="cnfPass">Confirm New Password *</label>
              <input id="cnfPass" type="password" name="confirm_password" class="form-control" minlength="8" required>
            </div>
          </div>
          <button type="submit" class="btn btn-dark">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
