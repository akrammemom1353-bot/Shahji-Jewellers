<?php
require_once __DIR__ . '/../includes/admin_layout.php';
$admin = require_admin();
$conn = get_db();

$statuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
$filterStatus = strtolower(trim((string)($_GET['status'] ?? 'all')));
$search = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$types = '';
$params = [];
if (in_array($filterStatus, $statuses, true)) {
    $where[] = 'o.order_status = ?';
    $types .= 's';
    $params[] = $filterStatus;
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ?)';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

$sql = "SELECT o.*,
               GROUP_CONCAT(CONCAT(oi.product_name, ' ×', oi.quantity) SEPARATOR ', ') AS items_summary,
               (SELECT p.is_test FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS pay_is_test
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY o.id
        ORDER BY o.id DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Status counts
$counts = ['all' => 0];
foreach ($statuses as $s) $counts[$s] = 0;
if ($cr = $conn->query('SELECT order_status, COUNT(*) AS c FROM orders GROUP BY order_status')) {
    while ($r = $cr->fetch_assoc()) {
        $counts[$r['order_status']] = (int)$r['c'];
        $counts['all'] += (int)$r['c'];
    }
}

admin_header('Customer Orders', 'View orders, payment status, and update fulfilment stages.', 'orders', $admin);
?>

<div class="toolbar">
  <a href="order.php?status=all" class="filter-pill <?php echo $filterStatus === 'all' ? 'active' : ''; ?>">All (<?php echo $counts['all']; ?>)</a>
  <?php foreach ($statuses as $s): ?>
    <a href="order.php?status=<?php echo $s; ?>" class="filter-pill <?php echo $filterStatus === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?> (<?php echo $counts[$s]; ?>)</a>
  <?php endforeach; ?>
  <form method="GET" action="order.php" style="margin-left:auto; display:flex; gap:8px;">
    <input type="hidden" name="status" value="<?php echo e($filterStatus); ?>">
    <input class="input" type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search order code or customer..." style="width:230px; padding:7px 12px;">
    <button type="submit" class="btn btn-dark btn-sm">Search</button>
  </form>
</div>

<div class="table-wrap">
  <table class="table">
    <thead>
      <tr><th>Order</th><th>Customer</th><th>Items</th><th>Payment</th><th>Status</th><th>Total</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr class="empty-row"><td colspan="7">No orders found.</td></tr>
      <?php else: foreach ($orders as $o):
        $oid = (int)$o['id'];
        $stClass = match($o['order_status']) {
          'delivered' => 'pill-ok', 'shipped' => 'pill-info', 'confirmed' => 'pill-gold', 'cancelled' => 'pill-danger', default => 'pill-warn'
        };
      ?>
        <tr>
          <td>
            <a href="order_detail.php?id=<?php echo $oid; ?>" style="color:var(--gold); font-weight:600;"><?php echo e($o['order_code']); ?></a>
            <div style="font-size:11.5px; color:var(--muted);"><?php echo e(date('d M Y, h:i A', strtotime($o['order_date']))); ?></div>
          </td>
          <td>
            <strong><?php echo e($o['customer_name']); ?></strong>
            <div style="font-size:11.5px; color:var(--muted);"><?php echo e($o['customer_email']); ?></div>
          </td>
          <td style="max-width:240px; font-size:12.5px; color:var(--muted);"><?php echo e($o['items_summary'] ?: '—'); ?></td>
          <td>
            <span class="pill <?php echo $o['payment_status'] === 'paid' ? 'pill-ok' : ($o['payment_status'] === 'failed' ? 'pill-danger' : 'pill-muted'); ?>"><?php echo e(str_replace('_', ' ', $o['payment_status'])); ?></span>
            <?php if ((int)$o['pay_is_test'] === 1): ?><span class="pill pill-gold" style="font-size:10px;">TEST</span><?php endif; ?>
            <div style="font-size:11px; color:var(--muted); margin-top:2px;"><?php echo e($o['payment_method']); ?></div>
          </td>
          <td>
            <select class="input order-status-select" data-order-id="<?php echo $oid; ?>" style="width:132px; padding:6px 8px; font-size:12.5px;">
              <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $o['order_status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
              <?php endforeach; ?>
            </select>
            <div style="margin-top:4px;"><span class="pill <?php echo $stClass; ?> js-status-pill"><?php echo e($o['order_status']); ?></span></div>
          </td>
          <td class="price-gold"><?php echo e(format_inr($o['total_amount'] ?: $o['price'])); ?></td>
          <td><a href="order_detail.php?id=<?php echo $oid; ?>" class="btn btn-dark btn-sm"><i class="fa-regular fa-eye"></i> View</a></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php
admin_footer(<<<'JS'
<script>
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const pillMap = { delivered:'pill-ok', shipped:'pill-info', confirmed:'pill-gold', cancelled:'pill-danger', pending:'pill-warn' };

document.querySelectorAll('.order-status-select').forEach(sel => {
  sel.addEventListener('change', function(){
    const fd = new FormData();
    fd.append('_csrf_token', csrf);
    fd.append('order_id', this.dataset.orderId);
    fd.append('status', this.value);

    const prevDisabled = this.disabled;
    this.disabled = true;

    fetch('update_order_status.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        this.disabled = prevDisabled;
        if (data.ok) {
          const pill = this.parentElement.querySelector('.js-status-pill');
          if (pill) {
            pill.textContent = data.status;
            pill.className = 'pill ' + (pillMap[data.status] || 'pill-muted') + ' js-status-pill';
          }
        } else {
          alert('Failed: ' + (data.error || 'Unknown error'));
        }
      })
      .catch(() => { this.disabled = prevDisabled; alert('Network error.'); });
  });
});
</script>
JS);
?>
