<?php
include "db_connect.php";

// Count appointments (for sidebar badge and summary)
$fb_res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM appointments");
$fb_row = mysqli_fetch_assoc($fb_res);
$fb_count = $fb_row ? (int)$fb_row['cnt'] : 0;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Shahji Admin | Appointments</title>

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
  .icon-btn {
    width: 40px; height: 40px;
    display: grid; place-items: center;
    border-radius: 10px;
    background: var(--panel-2);
    border: 1px solid var(--line);
    color: var(--gold);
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
  .table { width: 100%; border-collapse: collapse; min-width: 800px; }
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
  .table td { color: var(--text); white-space: nowrap; }
  .table tbody tr { transition: background .2s; }
  .table tbody tr:hover { background: var(--gold-glow); }
  .table tbody tr:last-child td { border-bottom: none; }

  .table td:first-child { color: var(--gold); font-weight: 600; }
  .table td:nth-child(2) { font-weight: 600; }
  .table td:nth-child(3) { color: var(--muted); }
  .table td:nth-child(5) { font-family: 'Playfair Display', serif; color: var(--gold-soft); }

  .empty-row td { text-align: center; color: var(--muted); padding: 30px; white-space: normal; }

  @media (max-width: 900px) {
    .sidebar { width: 200px; }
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
    <a href="order.php"><i class="fa-solid fa-box"></i> Orders</a>
    <a href="appointments.php" class="active">
      <i class="fa-solid fa-calendar"></i> Appointments
      <?php if($fb_count>0) echo "<span class='badge'>".$fb_count."</span>"; ?>
    </a>
    <a href="login.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </nav>
</aside>

<div class="main">

  <header class="topbar">
    <div class="page-title">
      <h1>Appointment Details</h1>
      <p>Customer bookings and scheduled visits</p>
    </div>
    <div class="topbar-right">
      <div class="icon-btn"><i class="fa-regular fa-bell"></i></div>
      <div class="avatar">A</div>
    </div>
  </header>

  <div class="content">

    <div class="summary">
      <div class="card-icon"><i class="fa-solid fa-calendar-check"></i></div>
      <div>
        <small>Total Appointments</small>
        <strong><?php echo $fb_count; ?></strong>
      </div>
    </div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>S.No</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Date</th>
            <th>Time</th>
            <th>Service</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $sn = 1;
          $res = mysqli_query($conn, "SELECT * FROM appointments ORDER BY id DESC");
          if (mysqli_num_rows($res) === 0) {
            echo "<tr class='empty-row'><td colspan='7'>No appointments yet</td></tr>";
          }
          while($r = mysqli_fetch_assoc($res)){
            echo "<tr>";
            echo "<td>".$sn++."</td>";
            echo "<td>".htmlspecialchars($r['name'])."</td>";
            echo "<td>".htmlspecialchars($r['email'])."</td>";
            echo "<td>".htmlspecialchars($r['phone'])."</td>";
            echo "<td>".htmlspecialchars($r['date'])."</td>";
            echo "<td>".htmlspecialchars($r['time'])."</td>";
            echo "<td>".htmlspecialchars($r['service'])."</td>";
            echo "</tr>";
          }
          ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

</body>
</html>