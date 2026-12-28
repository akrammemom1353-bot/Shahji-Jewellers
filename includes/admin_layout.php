<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

function admin_sidebar_counts(): array
{
    $conn = get_db();
    $counts = ['pending_orders' => 0, 'new_enquiries' => 0, 'low_stock' => 0, 'pending_appts' => 0];
    if ($r = $conn->query("SELECT COUNT(*) AS c FROM orders WHERE order_status = 'pending'")) {
        $counts['pending_orders'] = (int)$r->fetch_assoc()['c'];
    }
    if ($r = $conn->query("SELECT COUNT(*) AS c FROM contact_enquiries WHERE status = 'new'")) {
        $counts['new_enquiries'] = (int)$r->fetch_assoc()['c'];
    }
    if ($r = $conn->query("SELECT COUNT(*) AS c FROM inventory i INNER JOIN products p ON p.id = i.product_id WHERE i.stock_quantity <= i.low_stock_threshold AND p.is_active = 1")) {
        $counts['low_stock'] = (int)$r->fetch_assoc()['c'];
    }
    if ($r = $conn->query("SELECT COUNT(*) AS c FROM appointments WHERE status = 'pending'")) {
        $counts['pending_appts'] = (int)$r->fetch_assoc()['c'];
    }
    return $counts;
}

function admin_header(string $title, string $subtitle, string $activePage, array $admin, string $extraHead = ''): void
{
    $counts = admin_sidebar_counts();
    $initial = strtoupper(substr((string)($admin['full_name'] ?: $admin['username'] ?: 'A'), 0, 1));
    $csrf = csrf_token();
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="<?php echo e($csrf); ?>">
  <title>Shahji Admin | <?php echo e($title); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="assets/admin.css">
  <?php echo $extraHead; ?>
</head>
<body>
<aside class="sidebar">
  <div class="brand">
    <span class="logo"><i class="fa-solid fa-gem"></i></span>
    <span>Shahji</span>
  </div>
  <nav class="nav">
    <div class="nav-label">Overview</div>
    <a href="Dash.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>"><i class="fa-solid fa-chart-line"></i> Dashboard</a>

    <div class="nav-label">Catalogue</div>
    <a href="product.php" class="<?php echo $activePage === 'products' ? 'active' : ''; ?>">
      <i class="fa-solid fa-gem"></i> Products
      <?php if ($counts['low_stock'] > 0): ?><span class="badge" title="Low stock alerts"><?php echo $counts['low_stock']; ?></span><?php endif; ?>
    </a>
    <a href="categories.php" class="<?php echo $activePage === 'categories' ? 'active' : ''; ?>"><i class="fa-solid fa-tags"></i> Categories</a>
    <a href="coupons.php" class="<?php echo $activePage === 'coupons' ? 'active' : ''; ?>"><i class="fa-solid fa-ticket"></i> Coupons</a>

    <div class="nav-label">Sales &amp; People</div>
    <a href="order.php" class="<?php echo $activePage === 'orders' ? 'active' : ''; ?>">
      <i class="fa-solid fa-box"></i> Orders
      <?php if ($counts['pending_orders'] > 0): ?><span class="badge"><?php echo $counts['pending_orders']; ?></span><?php endif; ?>
    </a>
    <a href="customers.php" class="<?php echo $activePage === 'customers' ? 'active' : ''; ?>"><i class="fa-solid fa-users"></i> Customers</a>
    <a href="enquiries.php" class="<?php echo $activePage === 'enquiries' ? 'active' : ''; ?>">
      <i class="fa-solid fa-envelope-open-text"></i> Enquiries
      <?php if ($counts['new_enquiries'] > 0): ?><span class="badge"><?php echo $counts['new_enquiries']; ?></span><?php endif; ?>
    </a>
    <a href="appointments.php" class="<?php echo $activePage === 'appointments' ? 'active' : ''; ?>">
      <i class="fa-solid fa-calendar"></i> Appointments
      <?php if ($counts['pending_appts'] > 0): ?><span class="badge"><?php echo $counts['pending_appts']; ?></span><?php endif; ?>
    </a>
    <a href="feedback.php" class="<?php echo $activePage === 'feedback' ? 'active' : ''; ?>"><i class="fa-solid fa-comment"></i> Legacy Feedback</a>

    <div class="nav-spacer">
      <a href="../User/index.php" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Store</a>
      <form method="POST" action="logout.php" style="margin:0;">
        <?php echo csrf_field(); ?>
        <button type="submit" class="nav-btn logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
      </form>
    </div>
  </nav>
</aside>

<div class="main">
  <header class="topbar">
    <div class="page-title">
      <h1><?php echo e($title); ?></h1>
      <p><?php echo e($subtitle); ?></p>
    </div>
    <div class="topbar-right">
      <a href="../User/index.php" target="_blank" rel="noopener" class="store-link"><i class="fa-solid fa-store"></i> Storefront</a>
      <div class="avatar" title="<?php echo e($admin['username'] . ' (' . ($admin['role'] ?? 'admin') . ')'); ?>"><?php echo e($initial); ?></div>
    </div>
  </header>
  <div class="content">
    <?php echo render_flash('admin'); ?>
<?php
}

function admin_footer(string $extraScripts = ''): void
{
    ?>
  </div>
</div>
<?php echo $extraScripts; ?>
</body>
</html>
<?php
}
