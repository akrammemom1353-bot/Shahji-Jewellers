<?php
/*
 * DEMO PAYMENT PAGE (no payment gateway, no real money).
 *
 * Flow:
 *   c.php  --POST (name, email, phone, address)-->  demo_pay.php  (creates a "pending" order)
 *   demo_pay.php?order=REF  -> practice payment page
 *   "Pay" button            -> order marked paid, cart cleared, success page
 *
 * The total is always calculated on the server from the product prices in the database.
 * No card number, CVV or any other sensitive payment data is collected here.
 */
session_start();
include __DIR__ . '/db_connect.php';

$conn->query("CREATE TABLE IF NOT EXISTS demo_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(255),
  email VARCHAR(255),
  phone VARCHAR(50),
  address TEXT,
  amount_paise BIGINT NOT NULL,
  status VARCHAR(20) DEFAULT 'pending',
  payment_method VARCHAR(30) NULL,
  payment_ref VARCHAR(60) NULL,
  items_json TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL
)");

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($paise) { return number_format($paise / 100, 2); }
function esc($conn, $v) { return $conn->real_escape_string((string)$v); }

$fatal = '';      // error shown instead of the payment page
$notice = '';     // small message shown on the payment page (e.g. simulated failure)

/* ============ 1. Create the order from the checkout form ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
  $name    = trim($_POST['name'] ?? '');
  $email   = trim($_POST['email'] ?? '');
  $phone   = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $cart    = $_SESSION['cart'] ?? [];

  if ($name === '' || $address === '') {
    $fatal = 'Please enter your name and delivery address.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $fatal = 'Please enter a valid email address.';
  } elseif (!preg_match('/^[0-9+\-\s]{8,15}$/', $phone)) {
    $fatal = 'Please enter a valid phone number.';
  } elseif (empty($cart)) {
    $fatal = 'Your cart is empty.';
  } else {
    $totalPaise = 0;
    $items = [];
    foreach ($cart as $it) {
      $id  = (int)($it['id'] ?? 0);
      $qty = (int)($it['qty'] ?? 0);
      if ($id <= 0 || $qty <= 0) continue;

      $res = $conn->query("SELECT name, price FROM products WHERE id = $id LIMIT 1");
      if (!$res || !($row = $res->fetch_assoc())) {
        $fatal = 'An item in your cart is no longer available. Please review your cart.';
        break;
      }
      $price = (float) preg_replace('/[^0-9.]/', '', (string)$row['price']);
      $unit  = (int) round($price * 100);
      $totalPaise += $unit * $qty;
      $items[] = ['id' => $id, 'name' => $row['name'], 'qty' => $qty, 'unit' => $unit];
    }

    if ($fatal === '' && (empty($items) || $totalPaise < 100)) {
      $fatal = 'Your cart is empty.';
    }

    if ($fatal === '') {
      $ref = 'SHJ' . strtoupper(bin2hex(random_bytes(5)));
      $sql = "INSERT INTO demo_orders (order_ref, name, email, phone, address, amount_paise, status, items_json)
              VALUES ('" . esc($conn, $ref) . "', '" . esc($conn, $name) . "', '" . esc($conn, $email) . "',
                      '" . esc($conn, $phone) . "', '" . esc($conn, $address) . "', $totalPaise, 'pending',
                      '" . esc($conn, json_encode($items)) . "')";
      if ($conn->query($sql)) {
        $_SESSION['demo_order_ref'] = $ref;
        header('Location: demo_pay.php?order=' . urlencode($ref));
        exit;
      }
      $fatal = 'Could not save your order. Please try again.';
    }
  }
}

/* ============ 2. Pay / simulate failure ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $ref = trim($_POST['order'] ?? '');

  // The order must belong to this browser session
  if ($ref !== '' && isset($_SESSION['demo_order_ref']) && $_SESSION['demo_order_ref'] === $ref) {
    $r = $conn->query("SELECT status FROM demo_orders WHERE order_ref = '" . esc($conn, $ref) . "' LIMIT 1");
    $o = $r ? $r->fetch_assoc() : null;

    if ($o && $o['status'] === 'pending') {
      if ($_POST['action'] === 'pay') {
        $allowed = ['UPI', 'Card', 'Netbanking', 'Wallet'];
        $method  = in_array($_POST['method'] ?? '', $allowed, true) ? $_POST['method'] : 'UPI';
        $payRef  = 'demo_pay_' . bin2hex(random_bytes(5));

        $conn->query("UPDATE demo_orders
                      SET status='paid', payment_method='" . esc($conn, $method) . "',
                          payment_ref='" . esc($conn, $payRef) . "', paid_at=NOW()
                      WHERE order_ref='" . esc($conn, $ref) . "' AND status='pending'");

        unset($_SESSION['cart']);
        $_SESSION['last_paid_demo'] = $ref;
        header('Location: demo_pay.php?order=' . urlencode($ref));
        exit;
      } else {
        $notice = 'Payment failed (simulated). You can try again.';
      }
    }
  }
  $_GET['order'] = $ref;
}

/* ============ 3. Load the order to show ============ */
$orderRef = trim($_GET['order'] ?? '');
$order = null;
if ($fatal === '' && $orderRef !== '') {
  $allowedView = (isset($_SESSION['demo_order_ref']) && $_SESSION['demo_order_ref'] === $orderRef)
              || (isset($_SESSION['last_paid_demo']) && $_SESSION['last_paid_demo'] === $orderRef);
  if ($allowedView) {
    $r = $conn->query("SELECT * FROM demo_orders WHERE order_ref = '" . esc($conn, $orderRef) . "' LIMIT 1");
    $order = $r ? $r->fetch_assoc() : null;
  }
}
$items = $order ? (json_decode($order['items_json'], true) ?: []) : [];
$state = $fatal !== '' ? 'error' : (!$order ? 'missing' : ($order['status'] === 'paid' ? 'paid' : 'pending'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment - Shahji Jewellers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
<style>
:root {
  --gold:#e8c05a; --gold-deep:#b98a1e; --gold-soft:rgba(232,192,90,0.16);
  --ink:#0d0a07; --text:#f6efe0; --muted:#b4a98f; --paper:#faf6ec; --paper-text:#2a2217; --danger:#c0412f;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Jost',sans-serif; background:var(--paper); color:var(--paper-text); line-height:1.6; }
a { text-decoration:none; color:inherit; }
button { font-family:inherit; cursor:pointer; }
h1,h2,h3 { font-family:'Playfair Display',serif; }
:focus-visible { outline:2px solid var(--gold); outline-offset:3px; }

/* ================= HEADER ================= */
header {
  position:sticky; top:0; z-index:1000;
  background:rgba(13,10,7,0.88);
  backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px);
  border-bottom:1px solid rgba(232,192,90,0.22);
}
.navbar {
  max-width:1280px; margin:0 auto; padding:14px 24px;
  display:flex; align-items:center; justify-content:space-between; gap:16px;
}
.nav-logo {
  display:flex; align-items:center; gap:12px;
  font-family:'Playfair Display', serif; font-weight:700; font-size:1.5rem; color:var(--gold);
}
.nav-logo i {
  width:40px; height:40px; display:grid; place-items:center;
  border:1px solid var(--gold); border-radius:50%; font-size:0.95rem;
}

.option { display:flex; align-items:center; gap:6px; }
.option a {
  padding:9px 14px; border-radius:10px;
  color:var(--text); font-weight:500; font-size:0.97rem;
  transition:color .25s, background .25s;
}
.option a:hover { color:var(--gold); background:var(--gold-soft); }
.option a.logout { margin-left:6px; border:1px solid rgba(232,192,90,0.45); color:var(--gold); }
.option a.logout:hover { background:var(--gold); color:#1a1206; }

.option a#navCart {
  margin-left:6px;
  color:#1a1206; font-weight:600;
  background:linear-gradient(135deg, #f6dc8a, var(--gold) 50%, var(--gold-deep));
  transition:transform .2s, box-shadow .2s;
}
.option a#navCart:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(185,138,30,0.4); color:#1a1206; }
#cartCount {
  margin-left:6px; min-width:22px; height:22px; padding:0 6px;
  display:inline-flex; align-items:center; justify-content:center;
  background:var(--ink); color:var(--gold);
  border-radius:999px; font-size:0.78rem; font-weight:600;
}

.menu-btn {
  display:none; background:none; border:1px solid rgba(232,192,90,0.45);
  color:var(--gold); width:42px; height:42px; border-radius:10px; font-size:1.05rem;
}

.wrap { max-width:640px; margin:0 auto; padding:56px 24px 90px; }
.demo-banner {
  display:flex; align-items:center; gap:10px; justify-content:center;
  margin-bottom:18px; padding:10px 14px; border-radius:12px;
  background:#fbf1d3; border:1px solid #ecd99a; color:#7a5a10; font-size:0.93rem; text-align:center;
}
.card {
  position:relative; background:#fff; border:1px solid #eadfc4; border-radius:24px;
  padding:36px 32px 30px; box-shadow:0 24px 54px rgba(80,58,10,0.14);
}
.card::before { content:""; position:absolute; top:0; left:12%; right:12%; height:2px; background:linear-gradient(90deg,transparent,var(--gold),transparent); }
.card h1 { font-size:1.8rem; color:var(--ink); }
.card .sub { color:#6d604a; margin-top:4px; }
.center { text-align:center; }

.items { margin-top:22px; border-top:1px solid #eadfc4; }
.item { display:flex; justify-content:space-between; gap:16px; padding:10px 0; border-bottom:1px solid #f1e8cf; color:#4a3f2b; }
.total { display:flex; justify-content:space-between; align-items:baseline; margin-top:14px; }
.total strong { font-family:'Playfair Display',serif; font-size:1.7rem; color:var(--gold-deep); }

.methods { margin-top:24px; display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.method { position:relative; }
.method input { position:absolute; opacity:0; inset:0; cursor:pointer; }
.method label {
  display:flex; align-items:center; gap:10px; padding:13px 14px;
  border:1px solid #e2d6b8; border-radius:14px; background:#fdfaf2; font-weight:500; cursor:pointer;
  transition:border-color .2s, box-shadow .2s, background .2s;
}
.method label i { color:var(--gold-deep); width:18px; text-align:center; }
.method input:checked + label { border-color:var(--gold); background:#fff; box-shadow:0 0 0 4px var(--gold-soft); }
.method input:focus-visible + label { outline:2px solid var(--gold); outline-offset:2px; }

.notice { margin-top:18px; padding:11px 14px; border-radius:12px; font-size:0.93rem; color:var(--danger); background:#fdeeea; border:1px solid #f2c4ba; }

.btn { display:flex; align-items:center; justify-content:center; gap:10px; width:100%; padding:15px; border-radius:14px; font:600 1.02rem 'Jost',sans-serif; transition:transform .2s, box-shadow .2s, filter .2s; }
.btn.primary { margin-top:22px; border:none; background:linear-gradient(135deg,#f6dc8a,var(--gold) 45%,var(--gold-deep)); color:#1a1206; box-shadow:0 10px 24px rgba(185,138,30,0.35); }
.btn.primary:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(185,138,30,0.5); filter:brightness(1.05); }
.btn.primary:disabled { opacity:.7; cursor:wait; transform:none; }
.btn.ghost { margin-top:10px; border:1px solid #d9cba5; background:#fff; color:#6d604a; font-weight:500; }
.btn.ghost:hover { border-color:var(--danger); color:var(--danger); }
.secure { margin-top:14px; text-align:center; font-size:0.88rem; color:#8a7c60; }

.tick { width:76px; height:76px; margin:0 auto 18px; display:grid; place-items:center; border-radius:50%; background:var(--ink); color:var(--gold); font-size:1.8rem; border:1px solid var(--gold); box-shadow:0 0 0 7px var(--gold-soft); }
.details { margin-top:26px; text-align:left; border-top:1px solid #eadfc4; }
.row { display:flex; justify-content:space-between; gap:20px; padding:12px 0; border-bottom:1px solid #f1e8cf; }
.row span:first-child { color:#8a7c60; }
.row span:last-child { font-weight:500; text-align:right; word-break:break-word; }
.actions { margin-top:28px; display:flex; gap:12px; justify-content:center; flex-wrap:wrap; }
.link-btn { padding:14px 26px; border-radius:14px; font-weight:600; transition:transform .2s; }
.link-btn:hover { transform:translateY(-2px); }
.link-btn.primary { background:linear-gradient(135deg,#f6dc8a,var(--gold) 45%,var(--gold-deep)); color:#1a1206; }
.link-btn.ghost { border:1px solid var(--ink); color:var(--ink); }
/* ================= FOOTER ================= */
footer { background:var(--ink); color:var(--text); border-top:1px solid rgba(232,192,90,0.25); }
.foot-panel3 {
  padding:34px 20px 8px; text-align:center;
  font-family:'Playfair Display', serif; font-size:1.6rem; font-weight:700; color:var(--gold);
}
.footpanel2 {
  max-width:1100px; margin:0 auto; padding:30px 24px 50px;
  display:grid; grid-template-columns:repeat(3, 1fr); gap:34px;
}
.footpanel2 ul { list-style:none; }
.footpanel2 ul p {
  font-family:'Playfair Display', serif; font-size:1.15rem; font-weight:600;
  color:var(--gold); margin-bottom:16px;
}
.footpanel2 ul a { display:block; color:var(--muted); margin-bottom:10px; transition:color .2s, transform .2s; }
.footpanel2 ul a:hover { color:var(--gold); transform:translateX(4px); }
.footpanel2 ul a i { width:20px; }

@media (max-width: 900px) {
  .menu-btn { display:grid; place-items:center; }
  .option {
    position:absolute; top:100%; left:0; right:0;
    flex-direction:column; align-items:stretch; gap:4px;
    padding:14px 20px 20px;
    background:rgba(13,10,7,0.97);
    border-bottom:1px solid rgba(232,192,90,0.22);
    display:none;
  }
  .option.open { display:flex; }
  .option a, .option a#navCart { text-align:center; margin-left:0; }
  .footpanel2 { grid-template-columns:1fr; text-align:center; }
  .footpanel2 ul a:hover { transform:none; }
}
@media (max-width:520px) { .card { padding:28px 20px 24px; } .methods { grid-template-columns:1fr; } }
</style>
</head>
<body>

<header>
  <div class="navbar">
    <div class="nav-logo"><i class="fa-solid fa-gem"></i> Shahji</div>

    <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav class="option" id="navLinks">
      <a href="index.php">Home</a>
      <a href="collection.php">Collection</a>
      <a href="about.php">About</a>
      <a href="contact.php">Contact</a>
      <a href="Appoinment.php">Appointment</a>
      <a href="Login_singup.php" class="logout">Logout</a>
      <a id="navCart" href="c.php">
        <i class="fa-solid fa-cart-shopping"></i> Cart
        <span id="cartCount"><?php
            $cart_count = 0;
            if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $ci) {
                    $cart_count += isset($ci['qty']) ? (int)$ci['qty'] : 0;
                }
            }
            echo $cart_count;
        ?></span>
      </a>
    </nav>
  </div>
</header>

<main class="wrap">

  <div class="demo-banner"><i class="fa-solid fa-flask"></i> Demo payment page. No real money is charged.</div>

<?php if ($state === 'error'): ?>
  <div class="card center">
    <div class="tick"><i class="fa-regular fa-gem"></i></div>
    <h1>We could not start the payment</h1>
    <p class="sub"><?php echo h($fatal); ?></p>
    <div class="actions"><a class="link-btn primary" href="c.php">Back to cart</a></div>
  </div>

<?php elseif ($state === 'missing'): ?>
  <div class="card center">
    <div class="tick"><i class="fa-regular fa-gem"></i></div>
    <h1>Order not found</h1>
    <p class="sub">This payment link is not valid for this session.</p>
    <div class="actions">
      <a class="link-btn primary" href="c.php">Back to cart</a>
      <a class="link-btn ghost" href="index.php">Home</a>
    </div>
  </div>

<?php elseif ($state === 'pending'): ?>
  <div class="card">
    <h1>Complete your payment</h1>
    <p class="sub">Order <?php echo h($order['order_ref']); ?></p>

    <div class="items">
      <?php foreach ($items as $it): ?>
        <div class="item">
          <span><?php echo h($it['name']); ?> &times; <?php echo (int)$it['qty']; ?></span>
          <span>₹<?php echo money($it['unit'] * $it['qty']); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="total"><span>Amount to pay</span><strong>₹<?php echo money($order['amount_paise']); ?></strong></div>

    <?php if ($notice !== ''): ?><div class="notice" role="alert"><?php echo h($notice); ?></div><?php endif; ?>

    <form method="POST" action="demo_pay.php" id="payForm">
      <input type="hidden" name="order" value="<?php echo h($order['order_ref']); ?>">

      <div class="methods" role="radiogroup" aria-label="Payment method">
        <div class="method"><input type="radio" name="method" id="m_upi" value="UPI" checked><label for="m_upi"><i class="fa-solid fa-mobile-screen"></i> UPI</label></div>
        <div class="method"><input type="radio" name="method" id="m_card" value="Card"><label for="m_card"><i class="fa-regular fa-credit-card"></i> Card</label></div>
        <div class="method"><input type="radio" name="method" id="m_nb" value="Netbanking"><label for="m_nb"><i class="fa-solid fa-building-columns"></i> Netbanking</label></div>
        <div class="method"><input type="radio" name="method" id="m_w" value="Wallet"><label for="m_w"><i class="fa-solid fa-wallet"></i> Wallet</label></div>
      </div>

      <button type="submit" name="action" value="pay" class="btn primary" id="payBtn">
        <i class="fa-solid fa-lock"></i> Pay ₹<?php echo money($order['amount_paise']); ?>
      </button>
      <button type="submit" name="action" value="fail" class="btn ghost">Simulate a failed payment</button>
    </form>
    <p class="secure"><i class="fa-solid fa-shield-halved"></i> Practice mode: no card or bank details are asked or stored.</p>
  </div>

<?php else: /* paid */ ?>
  <div class="card center">
    <div class="tick"><i class="fa-solid fa-check"></i></div>
    <h1>Payment successful</h1>
    <p class="sub">Thank you, <?php echo h($order['name']); ?>. Your order is confirmed.</p>

    <div class="details">
      <div class="row"><span>Order reference</span><span><?php echo h($order['order_ref']); ?></span></div>
      <div class="row"><span>Payment reference</span><span><?php echo h($order['payment_ref']); ?></span></div>
      <div class="row"><span>Method</span><span><?php echo h($order['payment_method']); ?> (demo)</span></div>
      <div class="row"><span>Amount</span><span>₹<?php echo money($order['amount_paise']); ?></span></div>
      <div class="row"><span>Delivery address</span><span><?php echo nl2br(h($order['address'])); ?></span></div>
      <div class="row"><span>Phone</span><span><?php echo h($order['phone']); ?></span></div>
    </div>

    <div class="actions">
      <a class="link-btn primary" href="collection.php">Continue shopping</a>
      <a class="link-btn ghost" href="index.php">Back to Home</a>
    </div>
  </div>
<?php endif; ?>

</main>

<!-- Footer -->
<footer>
  <div class="foot-panel3"><i class="fa-solid fa-gem"></i> Shahji Jewellers</div>

  <div class="footpanel2">
    <ul>
      <p>Shop with us</p>
      <a href="service.html">Our Services</a>
      <a href="#">Price Trends</a>
      <a href="#">Customer Service</a>
    </ul>

    <ul>
      <p>Company</p>
      <a href="about.php">About us</a>
      <a href="contact.php">Contact us</a>
      <a href="#">Terms & Conditions</a>
      <a href="#">Privacy Policy</a>
    </ul>

    <ul>
      <p>Connect with us</p>
      <a href="#"><i class="fa-brands fa-instagram"></i> Instagram</a>
      <a href="#"><i class="fa-brands fa-facebook"></i> Facebook</a>
      <a href="#"><i class="fa-brands fa-x-twitter"></i> Twitter</a>
      <a href="#"><i class="fa-brands fa-youtube"></i> YouTube</a>
    </ul>
  </div>
</footer>

<script>
// Mobile menu
(function(){
  const menuBtn = document.getElementById('menuBtn');
  const navLinks = document.getElementById('navLinks');
  menuBtn.addEventListener('click', function(){
    const open = navLinks.classList.toggle('open');
    menuBtn.setAttribute('aria-expanded', open);
    menuBtn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
  });
})();

// Show "Processing..." on the pay button so it can't be clicked twice
(function(){
  const f = document.getElementById('payForm');
  if (!f) return;
  f.addEventListener('submit', function(e){
    const who = e.submitter;
    if (who && who.value === 'pay') {
      who.disabled = false;
      who.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
      setTimeout(function(){ who.style.pointerEvents = 'none'; }, 0);
    }
  });
})();
</script>
</body>
</html>