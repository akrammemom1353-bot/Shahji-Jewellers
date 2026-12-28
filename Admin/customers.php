<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $uid = (int)($_POST['user_id'] ?? 0);
    if ($action === 'toggle' && $uid > 0) {
        $conn->query("UPDATE users SET is_active = 1 - is_active WHERE id = {$uid}");
        flash('admin', 'Customer account status updated.', 'ok');
    }
    redirect('customers.php');
}

$search = trim((string)($_GET['q'] ?? ''));
$where = '1=1';
$types = '';
$params = [];
if ($search !== '') {
    $like = '%' . $search . '%';
    $where = '(u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $types = 'ssss';
    $params = [$like, $like, $like, $like];
}

$sql = "SELECT u.id, u.username, u.full_name, u.email, u.phone, u.is_active, u.created_at,
               COUNT(o.id) AS orders_count,
               COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' THEN COALESCE(NULLIF(o.total_amount,0), o.price, 0) ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.id
        WHERE {$where}
        GROUP BY u.id
        ORDER BY u.id DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

admin_header('Customers', 'Manage registered customer accounts and purchase history.', 'customers', $admin);
?>

<div class="toolbar">
  <span style="color:var(--muted);">Total Registered: <strong style="color:var(--text);"><?php echo count($customers); ?></strong></span>
  <form method="GET" action="customers.php" style="margin-left:auto; display:flex; gap:8px;">
    <input class="input" type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search customer..." style="width:220px; padding:7px 12px;">
    <button type="submit" class="btn btn-dark btn-sm">Search</button>
  </form>
</div>

<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Customer</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php if (empty($customers)): ?>
        <tr class="empty-row"><td colspan="8">No registered customers yet.</td></tr>
      <?php else: foreach ($customers as $c): ?>
        <tr>
          <td><strong><?php echo e($c['full_name'] ?: $c['username']); ?></strong><div style="font-size:11.5px; color:var(--muted);">@<?php echo e($c['username']); ?></div></td>
          <td><?php echo e($c['email']); ?></td>
          <td><?php echo e($c['phone'] ?: '—'); ?></td>
          <td><?php echo (int)$c['orders_count']; ?></td>
          <td class="price-gold"><?php echo e(format_inr($c['total_spent'])); ?></td>
          <td style="color:var(--muted);"><?php echo e(date('d M Y', strtotime($c['created_at']))); ?></td>
          <td><span class="pill <?php echo (int)$c['is_active'] === 1 ? 'pill-ok' : 'pill-danger'; ?>"><?php echo (int)$c['is_active'] === 1 ? 'Active' : 'Disabled'; ?></span></td>
          <td>
            <form method="POST" action="customers.php" style="margin:0;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="user_id" value="<?php echo (int)$c['id']; ?>">
              <button type="submit" class="btn btn-dark btn-sm"><?php echo (int)$c['is_active'] === 1 ? 'Disable' : 'Enable'; ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_footer(); ?>
