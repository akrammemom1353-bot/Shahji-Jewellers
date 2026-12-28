<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

// Metrics
$metrics = [
    'total_sales'    => 0.0,
    'total_orders'   => 0,
    'pending_orders' => 0,
    'total_products' => 0,
    'customers'      => 0,
    'enquiries'      => 0,
    'low_stock'      => 0,
];

if ($r = $conn->query("SELECT COALESCE(SUM(CASE WHEN order_status <> 'cancelled' THEN COALESCE(NULLIF(total_amount,0), price, 0) ELSE 0 END), 0) AS sales, COUNT(*) AS total_orders, SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) AS pending FROM orders")) {
    $row = $r->fetch_assoc();
    $metrics['total_sales'] = (float)$row['sales'];
    $metrics['total_orders'] = (int)$row['total_orders'];
    $metrics['pending_orders'] = (int)$row['pending'];
}
if ($r = $conn->query("SELECT COUNT(*) AS c FROM products")) $metrics['total_products'] = (int)$r->fetch_assoc()['c'];
if ($r = $conn->query("SELECT COUNT(*) AS c FROM users")) $metrics['customers'] = (int)$r->fetch_assoc()['c'];
if ($r = $conn->query("SELECT COUNT(*) AS c FROM contact_enquiries WHERE status = 'new'")) $metrics['enquiries'] = (int)$r->fetch_assoc()['c'];
if ($r = $conn->query("SELECT COUNT(*) AS c FROM inventory i INNER JOIN products p ON p.id = i.product_id WHERE i.stock_quantity <= i.low_stock_threshold AND p.is_active = 1")) $metrics['low_stock'] = (int)$r->fetch_assoc()['c'];

// Real monthly sales chart (last 12 months from orders)
$chartLabels = [];
$chartValues = [];
$mRes = $conn->query("
    SELECT DATE_FORMAT(order_date, '%b %Y') AS label,
           DATE_FORMAT(order_date, '%Y-%m') AS ym,
           SUM(COALESCE(NULLIF(total_amount,0), price, 0)) AS total
    FROM orders
    WHERE order_status <> 'cancelled'
    GROUP BY ym, label
    ORDER BY ym ASC
    LIMIT 12
");
if ($mRes) {
    while ($m = $mRes->fetch_assoc()) {
        $chartLabels[] = $m['label'];
        $chartValues[] = round((float)$m['total'], 2);
    }
}
if (empty($chartLabels)) {
    $chartLabels = [date('M Y')];
    $chartValues = [0];
}

// Recent orders
$recentOrders = [];
if ($r = $conn->query("SELECT id, order_code, customer_name, order_status, payment_status, COALESCE(NULLIF(total_amount,0), price, 0) AS amt, order_date FROM orders ORDER BY id DESC LIMIT 6")) {
    while ($row = $r->fetch_assoc()) $recentOrders[] = $row;
}

// Low stock items
$lowItems = [];
if ($r = $conn->query("SELECT p.id, p.name, p.sku, i.stock_quantity, i.low_stock_threshold FROM inventory i INNER JOIN products p ON p.id = i.product_id WHERE i.stock_quantity <= i.low_stock_threshold AND p.is_active = 1 ORDER BY i.stock_quantity ASC LIMIT 6")) {
    while ($row = $r->fetch_assoc()) $lowItems[] = $row;
}

admin_header(
    'Dashboard',
    "Welcome back, " . ($admin['full_name'] ?: $admin['username']) . ". Here is your live store overview.",
    'dashboard',
    $admin,
    '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>'
);
?>

<section class="stats-grid">
  <div class="card">
    <div class="card-head"><h3>Total Sales</h3><div class="card-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div></div>
    <div class="value"><?php echo e(format_inr($metrics['total_sales'])); ?></div>
    <small>Excludes cancelled orders</small>
  </div>
  <div class="card">
    <div class="card-head"><h3>Total Orders</h3><div class="card-icon"><i class="fa-solid fa-box"></i></div></div>
    <div class="value"><?php echo $metrics['total_orders']; ?></div>
    <small><?php echo $metrics['pending_orders']; ?> pending review</small>
  </div>
  <div class="card">
    <div class="card-head"><h3>Products</h3><div class="card-icon"><i class="fa-solid fa-gem"></i></div></div>
    <div class="value"><?php echo $metrics['total_products']; ?></div>
    <small><?php echo $metrics['low_stock']; ?> low stock alert(s)</small>
  </div>
  <div class="card">
    <div class="card-head"><h3>Registered Customers</h3><div class="card-icon"><i class="fa-solid fa-users"></i></div></div>
    <div class="value"><?php echo $metrics['customers']; ?></div>
    <small><?php echo $metrics['enquiries']; ?> new enquiry(s)</small>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <h3>Sales Overview</h3>
    <span>Live totals grouped by month (excluding cancelled)</span>
  </div>
  <canvas id="salesChart" height="90"></canvas>
</section>

<div class="grid-2">
  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head">
      <h3>Recent Orders</h3>
      <a href="order.php" class="btn btn-dark btn-sm">View All</a>
    </div>
    <div class="table-wrap" style="border:none;">
      <table class="table" style="min-width:480px;">
        <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Amount</th></tr></thead>
        <tbody>
          <?php if (empty($recentOrders)): ?>
            <tr class="empty-row"><td colspan="4">No orders yet.</td></tr>
          <?php else: foreach ($recentOrders as $o):
            $stClass = match($o['order_status']) {
              'delivered' => 'pill-ok', 'shipped' => 'pill-info', 'confirmed' => 'pill-gold', 'cancelled' => 'pill-danger', default => 'pill-warn'
            };
          ?>
            <tr>
              <td><a href="order_detail.php?id=<?php echo (int)$o['id']; ?>" style="color:var(--gold); font-weight:600;"><?php echo e($o['order_code']); ?></a></td>
              <td><?php echo e($o['customer_name']); ?></td>
              <td><span class="pill <?php echo $stClass; ?>"><?php echo e($o['order_status']); ?></span></td>
              <td class="price-gold"><?php echo e(format_inr($o['amt'])); ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel" style="margin-bottom:0;">
    <div class="panel-head">
      <h3>Low Stock Alerts</h3>
      <a href="product.php?filter=low_stock" class="btn btn-dark btn-sm">Manage Stock</a>
    </div>
    <div class="table-wrap" style="border:none;">
      <table class="table" style="min-width:320px;">
        <thead><tr><th>Product</th><th>Stock</th><th>Threshold</th></tr></thead>
        <tbody>
          <?php if (empty($lowItems)): ?>
            <tr class="empty-row"><td colspan="3">All active products are well stocked.</td></tr>
          <?php else: foreach ($lowItems as $li): ?>
            <tr>
              <td><a href="product.php?edit=<?php echo (int)$li['id']; ?>" style="color:var(--text); font-weight:500;"><?php echo e($li['name']); ?></a></td>
              <td><span class="pill <?php echo (int)$li['stock_quantity'] <= 0 ? 'pill-danger' : 'pill-warn'; ?>"><?php echo (int)$li['stock_quantity']; ?></span></td>
              <td style="color:var(--muted);"><?php echo (int)$li['low_stock_threshold']; ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php
$lJson = json_encode($chartLabels);
$vJson = json_encode($chartValues);
admin_footer(<<<JS
<script>
Chart.defaults.color = '#8f8570';
Chart.defaults.font.family = 'Inter, sans-serif';
new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels: {$lJson},
    datasets: [{
      label: 'Sales (₹)',
      data: {$vJson},
      borderColor: '#d4af37',
      backgroundColor: 'rgba(212,175,55,0.14)',
      pointBackgroundColor: '#d4af37',
      pointBorderColor: '#171410',
      pointRadius: 5,
      tension: 0.35,
      fill: true
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: 'rgba(212,175,55,0.08)' } },
      x: { grid: { display: false } }
    }
  }
});
</script>
JS);
?>
