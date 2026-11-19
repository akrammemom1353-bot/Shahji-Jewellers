<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Shahji Admin | Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
  .nav a.active {
    color: var(--gold);
    background: var(--gold-glow);
  }
  .nav a.active::before {
    content: "";
    position: absolute;
    left: 0; top: 10px; bottom: 10px;
    width: 3px;
    border-radius: 3px;
    background: var(--gold);
  }
  .nav .logout { margin-top: auto; color: #c9776b; }
  .nav .logout:hover { background: rgba(201,119,107,0.1); color: #e89a8f; }

  /* ========== MAIN ========== */
  .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }

  /* Topbar */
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
    color: var(--text);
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

  /* Stats */
  .dashboard {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 18px;
    padding: 28px 32px 8px;
  }
  .card {
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 22px;
    position: relative;
    overflow: hidden;
    transition: border-color .25s, transform .25s;
  }
  .card::after {
    content: "";
    position: absolute;
    top: -40px; right: -40px;
    width: 120px; height: 120px;
    background: radial-gradient(circle, var(--gold-glow), transparent 70%);
  }
  .card:hover { border-color: rgba(212,175,55,0.4); transform: translateY(-2px); }
  .card-head {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 16px;
  }
  .card-head h3 {
    font-size: 13px; font-weight: 500; color: var(--muted);
    text-transform: uppercase; letter-spacing: 0.08em;
  }
  .card-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    display: grid; place-items: center;
    background: var(--gold-glow);
    color: var(--gold);
    font-size: 16px;
  }
  .card .value {
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    font-weight: 700;
    color: var(--text);
  }
  .badge {
    display: inline-block;
    margin-top: 12px;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 999px;
    background: var(--gold-glow);
    color: var(--gold);
    border: 1px solid rgba(212,175,55,0.3);
  }
  .card small { display: block; margin-top: 10px; color: var(--muted); font-size: 12px; }

  /* Chart panel */
  .chart-section {
    margin: 18px 32px 32px;
    background: var(--panel);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 24px;
  }
  .panel-head {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 18px;
  }
  .panel-head h3 {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    color: var(--text);
  }
  .panel-head span { color: var(--muted); font-size: 12px; }

  @media (max-width: 900px) {
    .sidebar { width: 200px; }
    .search { min-width: 180px; }
    .topbar { padding: 16px 20px; }
    .dashboard, .chart-section { margin-left: 20px; margin-right: 20px; padding-left: 0; padding-right: 0; }
    .dashboard { padding-top: 20px; }
  }
  @media (max-width: 680px) {
    body { flex-direction: column; }
    .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; flex-wrap: wrap; padding: 14px; }
    .brand { padding: 0 10px 0 0; }
    .nav { flex-direction: row; flex-wrap: wrap; }
    .nav-label { display: none; }
    .nav .logout { margin-top: 0; }
    .search { display: none; }
  }
</style>
</head>
<body>
  <?php include('db_connect.php');
    // fetch dashboard metrics
    $res_sales = mysqli_query($conn, "SELECT IFNULL(SUM(price),0) AS total_sales, COUNT(*) AS total_orders, COUNT(DISTINCT customer_email) AS total_customers FROM orders");
    $row_metrics = mysqli_fetch_assoc($res_sales);
    $total_sales = $row_metrics ? (float)$row_metrics['total_sales'] : 0.0;
    $total_orders = $row_metrics ? (int)$row_metrics['total_orders'] : 0;
    $total_customers = $row_metrics ? (int)$row_metrics['total_customers'] : 0;
    $res_products = mysqli_query($conn, "SELECT COUNT(*) AS total_products FROM products");
    $rowp = mysqli_fetch_assoc($res_products);
    $total_products = $rowp ? (int)$rowp['total_products'] : 0;
  ?>

  <aside class="sidebar">
    <div class="brand">
      <span class="logo"><i class="fa-solid fa-gem"></i></span>
      <span>Shahji</span>
    </div>
    <div class="nav-label">Main Menu</div>
    <nav class="nav">
      <a href="Dash.php" class="active"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
      <a href="product.php"><i class="fa-solid fa-gem"></i> Products</a>
      <a href="feedback.php"><i class="fa-solid fa-comment"></i> Feedback</a>
      <a href="order.php"><i class="fa-solid fa-box"></i> Orders</a>
      <a href="appointments.php"><i class="fa-solid fa-calendar"></i> Appointments</a>
      <a href="login.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="page-title">
        <h1>Dashboard</h1>
        <p>Welcome back, here's your store overview</p>
      </div>
      <div class="topbar-right">
        <div class="search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" placeholder="Search here...">
        </div>
        <div class="icon-btn"><i class="fa-regular fa-bell"></i></div>
        <div class="avatar">A</div>
      </div>
    </header>

    <section class="dashboard">
      <div class="card">
        <div class="card-head">
          <h3>Total Sales</h3>
          <div class="card-icon"><i class="fa-solid fa-sack-dollar"></i></div>
        </div>
        <div class="value">₹<?php echo number_format($total_sales,2); ?></div>
        <?php if($total_orders>0): ?><small>Based on <?php echo $total_orders; ?> orders</small><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Total Orders</h3>
          <div class="card-icon"><i class="fa-solid fa-box"></i></div>
        </div>
        <div class="value"><?php echo $total_orders>0 ? $total_orders : '—'; ?></div>
        <?php if($total_orders>0): ?><span class="badge">New Orders</span><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Total Products</h3>
          <div class="card-icon"><i class="fa-solid fa-gem"></i></div>
        </div>
        <div class="value"><?php echo $total_products>0 ? $total_products : '—'; ?></div>
        <?php if($total_products>0): ?><span class="badge">Products Added</span><?php endif; ?>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Total Customers</h3>
          <div class="card-icon"><i class="fa-solid fa-users"></i></div>
        </div>
        <div class="value"><?php echo $total_customers>0 ? $total_customers : '—'; ?></div>
      </div>
    </section>

    <section class="chart-section">
      <div class="panel-head">
        <h3>Monthly Sales Overview</h3>
        <span>Last 10 months</span>
      </div>
      <canvas id="salesChart" height="100"></canvas>
    </section>
  </div>

<script>
  Chart.defaults.color = '#8f8570';
  Chart.defaults.font.family = 'Inter, sans-serif';

  const ctx = document.getElementById('salesChart');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'],
      datasets: [{
        label: 'Sales (₹)',
        data: [12000, 15000, 18000, 24000, 21000, 26000, 30000, 32000, 31000, 35000],
        borderColor: '#d4af37',
        backgroundColor: 'rgba(212,175,55,0.12)',
        pointBackgroundColor: '#d4af37',
        pointBorderColor: '#171410',
        pointRadius: 4,
        tension: 0.4,
        fill: true
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: 'rgba(212,175,55,0.07)' } },
        x: { grid: { display: false } }
      }
    }
  });
</script>
</body>
</html>