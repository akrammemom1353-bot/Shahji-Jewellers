<?php
include("db_connect.php");  // <-- update path if needed

// pending orders count
$pending_res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM orders WHERE status='Pending'");
$pending_row = mysqli_fetch_assoc($pending_res);
$pending_count = $pending_row ? (int)$pending_row['cnt'] : 0;

// Handle status update from admin (Yes/No -> Completed/Pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && isset($_POST['order_id'])) {
  $oid = (int)$_POST['order_id'];
  $val = $_POST['status_val'] === 'yes' ? 'Completed' : 'Pending';
  $u = mysqli_query($conn, "UPDATE orders SET status='" . mysqli_real_escape_string($conn, $val) . "' WHERE id={$oid}");
  // redirect to avoid repost
  header('Location: order.php');
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shahji Admin | Orders</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

<style>
  :root {
    --gold: #d4af37;
    --gold-soft: #f1d88d;
    --gold-glow: rgba(212,175,55,0.15);
    --bg: #0f0d0a;
    --panel: #171410;
    --panel-2: #1d1914;
    --line: rgba(212,175,55,0.14);
    --text: #f3ecdc;
    --muted: #8f8570;
    --danger: #c9776b;
    --success: #7fc49a;
    --radius: 12px;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Inter', system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
    font-size: 14px;
  }

  /* ========== SIDEBAR ========== */
  .sidebar {
    width: 240px;
    background: var(--panel);
    border-right: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    padding: 26px 16px;
    position: sticky;
    top: 0;
    height: 100vh;
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 10px 26px;
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--gold);
  }
  .brand .logo {
    width: 36px; height: 36px;
    border: 1px solid var(--gold);
    border-radius: 50%;
    display: grid; place-items: center;
    font-size: 14px;
  }
  .nav-label {
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    padding: 0 12px 10px;
  }
  .nav { display: flex; flex-direction: column; gap: 4px; }
  .nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: var(--muted);
    padding: 11px 14px;
    border-radius: 10px;
    font-weight: 500;
    transition: all .2s;
    position: relative;
  }
  .nav a i { width: 18px; text-align: center; }
  .nav a:hover { color: var(--text); background: var(--panel-2); }
  .nav a.active { color: var(--gold); background: var(--gold-glow); }
  .nav a.active::before {
    content: "";
    position: absolute;
    left: 0; top: 10px; bottom: 10px;
    width: 3px;
    border-radius: 3px;
    background: var(--gold);
  }
  .nav .logout { margin-top: auto; color: var(--danger); }
  .nav .logout:hover { background: rgba(201,119,107,0.1); color: #e89a8f; }
  .nav .badge {
    margin-left: auto;
    min-width: 22px; height: 22px; padding: 0 7px;
    display: inline-grid; place-items: center;
    border-radius: 999px;
    background: linear-gradient(135deg, var(--gold-soft), var(--gold));
    color: #1a1206;
    font-size: 12px;
    font-weight: 700;
  }

  /* ========== MAIN ========== */
  .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

  .topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 18px 32px;
    background: var(--panel);
    border-bottom: 1px solid var(--line);
    position: sticky;
    top: 0;
    z-index: 10;
  }
  .page-title h1 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
  }
  .page-title p { color: var(--muted); font-size: 13px; margin-top: 2px; }
  .topbar-right { display: flex; align-items: center; gap: 18px; }
  .search {
    display: flex; align-items: center; gap: 10px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    padding: 9px 14px;
    border-radius: 10px;
    min-width: 260px;
    color: var(--muted);
  }
  .search input {
    background: none; border: none; outline: none;
    color: var(--text); width: 100%;
    font-family: inherit; font-size: 14px;
  }
  .search::placeholder { color: var(--muted); }
  .search:focus-within { border-color: var(--gold); }
  .icon-btn {
    width: 40px; height: 40px;
    display: grid; place-items: center;
    border-radius: 10px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    color: var(--gold);
    cursor: pointer;
  }
  .avatar {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--gold-soft), var(--gold));
    color: #1a1206;
    display: grid; place-items: center;
    font-weight: 700;
  }

  .content { padding: 28px 32px 40px; }

  /* ========== SUMMARY ========== */
  .summary {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 18px 22px;
    margin-bottom: 22px;
    max-width: 320px;
  }
  .summary .card-icon {
    width: 42px; height: 42px;
    border-radius: 10px;
    display: grid; place-items: center;
    background: var(--gold-glow);
    color: var(--gold);
    font-size: 16px;
  }
  .summary small { display: block; color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; }
  .summary strong { font-family: 'Playfair Display', serif; font-size: 26px; color: var(--text); }

  /* ========== TABLE ========== */
  .table-wrap {
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    overflow-x: auto;
  }
  .table { width: 100%; border-collapse: collapse; min-width: 900px; }
  .table th, .table td {
    padding: 14px 18px;
    text-align: left;
    border-bottom: 1px solid var(--line);
    vertical-align: middle;
  }
  .table th {
    background: var(--panel-2);
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    white-space: nowrap;
  }
  .table td { color: var(--text); }
  .table tbody tr { transition: background .2s; }
  .table tbody tr:hover { background: var(--gold-glow); }
  .table tbody tr:last-child td { border-bottom: none; }

  .table td:first-child { color: var(--gold); font-weight: 600; white-space: nowrap; }
  .table td:nth-child(2) { font-weight: 600; }
  .table td:nth-child(3) { color: var(--muted); white-space: nowrap; font-size: 13px; }
  .table td:nth-child(4) { color: var(--muted); min-width: 220px; line-height: 1.6; }
  .table td:nth-child(6) { font-family: 'Playfair Display', serif; color: var(--gold); font-weight: 700; font-size: 15px; white-space: nowrap; }

  /* Status select + badge */
  .status-toggle {
    padding: 8px 12px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    border-radius: 10px;
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    outline: none;
    cursor: pointer;
    transition: border-color .2s;
  }
  .status-toggle:focus, .status-toggle:hover { border-color: var(--gold); }
  .status-toggle option { background: var(--panel-2); color: var(--text); }

  .status-badge {
    display: inline-block;
    margin-left: 8px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    background: var(--gold-glow);
    color: var(--gold);
    border: 1px solid rgba(212,175,55,0.3);
    text-transform: capitalize;
  }

  .empty-row td { text-align: center; color: var(--muted); padding: 30px; }

  @media (max-width: 900px) {
    .sidebar { width: 200px; }
    .search { min-width: 180px; }
    .topbar { padding: 16px 20px; }
    .content { padding: 20px; }
  }
  @media (max-width: 680px) {
    body { flex-direction: column; }
    .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; flex-wrap: wrap; padding: 14px; }
    .brand { padding: 0 10px 0 0; }
    .nav { flex-direction: row; flex-wrap: wrap; }
    .nav-label { display: none; }
    .nav .logout { margin-top: 0; }
    .nav .badge { margin-left: 6px; }
    .search { display: none; }
  }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="brand">
    <span class="logo"><i class="fa-solid fa-gem"></i></span>
    <span>Shahji</span>
  </div>
  <div class="nav-label">Main Menu</div>
  <nav class="nav">
    <a href="Dash.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
    <a href="product.php"><i class="fa-solid fa-gem"></i> Products</a>
    <a href="feedback.php"><i class="fa-solid fa-comment"></i> Feedback</a>
    <a href="order.php" class="active">
      <i class="fa-solid fa-box"></i> Orders
      <?php if($pending_count>0) echo "<span class='badge'>".$pending_count."</span>"; ?>
    </a>

    <a href="appointments.php"><i class="fa-solid fa-calendar"></i> Appointments</a>
    <a href="login.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </nav>
</aside>

<div class="main">
  <header class="topbar">
    <div class="page-title">
      <h1>Customer Orders</h1>
      <p>Track and update order status</p>
    </div>
    <div class="topbar-right">
      <div class="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="searchOrder" placeholder="Search by name or ID...">
      </div>
      <div class="icon-btn"><i class="fa-regular fa-bell"></i></div>
      <div class="avatar">A</div>
    </div>
  </header>

  <div class="content">

    <div class="summary">
      <div class="card-icon"><i class="fa-solid fa-hourglass-half"></i></div>
      <div>
        <small>Pending Orders</small>
        <strong><?php echo $pending_count; ?></strong>
      </div>
    </div>

    <div class="table-wrap">
      <table class="table" id="ordersTable">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Date</th>
            <th>Products</th>
            <th>Status (Yes/No)</th>
            <th>Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php
            // Fetch orders with concatenated product names
            $res = mysqli_query($conn, "SELECT o.*, GROUP_CONCAT(oi.product_name SEPARATOR ', ') AS products FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id GROUP BY o.id ORDER BY o.id DESC");
            if (mysqli_num_rows($res) === 0) {
              echo "<tr class='empty-row'><td colspan='6'>No orders yet</td></tr>";
            }
            while ($row = mysqli_fetch_assoc($res)) {
          ?>
          <tr>
            <td><?php
                  // Prefer stored order_code if present, otherwise fallback to formatted code
                  if (!empty($row['order_code'])) {
                      echo htmlspecialchars($row['order_code']);
                  } else {
                      $datePart = isset($row['order_date']) ? date('Ymd', strtotime($row['order_date'])) : date('Ymd');
                      $idPart = str_pad((int)$row['id'], 4, '0', STR_PAD_LEFT);
                      echo 'ORD' . $datePart . '-' . $idPart;
                  }
                ?></td>
            <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
            <td><?php echo htmlspecialchars($row['order_date']); ?></td>
            <td><?php echo htmlspecialchars($row['products'] ?? '—'); ?></td>
            <td>
              <select data-order-id="<?php echo (int)$row['id']; ?>" class="status-toggle">
                <option value="no" <?php if(strtolower($row['status']) !== 'completed') echo 'selected'; ?>>No</option>
                <option value="yes" <?php if(strtolower($row['status']) === 'completed') echo 'selected'; ?>>Yes</option>
              </select>
              <span class="status-badge">
                <?php echo htmlspecialchars($row['status']); ?>
              </span>
            </td>
            <td>₹<?php echo htmlspecialchars($row['price']); ?></td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
document.getElementById('searchOrder').addEventListener('keyup', function(){
  const q = this.value.toLowerCase();
  document.querySelectorAll('#ordersTable tbody tr').forEach(row=>{
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

// Attach AJAX status handlers
document.querySelectorAll('.status-toggle').forEach(function(sel){
  sel.addEventListener('change', function(){
    const orderId = this.getAttribute('data-order-id');
    const val = this.value;
    // send POST to update_order_status.php
    const form = new FormData();
    form.append('order_id', orderId);
    form.append('status_val', val);
    fetch('update_order_status.php', { method: 'POST', body: form })
      .then(r => r.text())
      .then(text => {
        // Try parsing JSON; if server returned HTML or error text, show it
        try {
          const js = JSON.parse(text);
          if (js.ok) {
            const badge = this.parentElement.querySelector('.status-badge');
            if (badge) badge.textContent = js.status;
          } else {
            alert('Update failed: ' + (js.error || text));
            console.error('Server response:', text);
          }
        } catch (e) {
          alert('Server error: ' + text);
          console.error('Non-JSON response from server:', text);
        }
      }).catch(err => { alert('Network error'); console.error(err); });
  });
});
</script>

</body>
</html>