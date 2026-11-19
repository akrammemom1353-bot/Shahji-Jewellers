<?php
session_start();
include("db_connect.php");

// Search functionality
$search = "";
$stmt = null;

if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
  // Use an escaped query instead of get_result() on prepared statements
  // to remain compatible with installations that don't have mysqlnd.
  $search_pattern = "%" . $search . "%";
  $escaped = $conn->real_escape_string($search_pattern);
  $sql = "SELECT * FROM products WHERE name LIKE '" . $escaped . "' OR category LIKE '" . $escaped . "' ORDER BY id DESC";
  $result = $conn->query($sql);

  if ($result === false) {
    die('Query failed: ' . htmlspecialchars($conn->error));
  }
} else {
    $sql = "SELECT * FROM products ORDER BY id DESC";
    $result = $conn->query($sql);

    if ($result === false) {
        die('Query failed: ' . htmlspecialchars($conn->error));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shahji Jewellers - Collection</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">

<style>
:root {
  --gold: #e8c05a;
  --gold-deep: #b98a1e;
  --gold-soft: rgba(232,192,90,0.16);
  --ink: #0d0a07;
  --ink-2: #16110b;
  --text: #f6efe0;
  --muted: #b4a98f;
  --paper: #faf6ec;
  --paper-text: #2a2217;
}

* { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }
body {
  font-family:'Jost', sans-serif;
  background:var(--paper);
  color:var(--paper-text);
  line-height:1.6;
}
a { text-decoration:none; color:inherit; }
button { cursor:pointer; font-family:inherit; }
h1, h2, h3 { font-family:'Playfair Display', serif; }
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
.option a.active { color:var(--gold); background:var(--gold-soft); }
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

/* ================= HERO ================= */
.hero {
  position:relative; overflow:hidden; isolation:isolate;
  color:var(--text); text-align:center;
  padding:84px 24px 90px;
  background:
    radial-gradient(800px 480px at 50% 0%, rgba(232,192,90,0.28), transparent 62%),
    linear-gradient(rgba(13,10,7,0.80), rgba(13,10,7,0.90)),
    url('/php/uploads/b3.jpg') center/cover no-repeat,
    #0d0a07;
}
.hero::before {
  content:""; position:absolute; inset:0; z-index:-1;
  background:
    repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
    repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
  mask-image:radial-gradient(ellipse at 50% 40%, #000 0%, transparent 75%);
  -webkit-mask-image:radial-gradient(ellipse at 50% 40%, #000 0%, transparent 75%);
}
.hero h2 {
  font-size:clamp(2.2rem, 4.6vw, 3.8rem); font-weight:700; line-height:1.1; letter-spacing:-0.01em;
  background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
  -webkit-background-clip:text; background-clip:text; color:transparent;
}
.hero p { margin:16px auto 0; max-width:560px; font-size:1.1rem; color:var(--muted); }

/* ================= SEARCH ================= */
.search-section { max-width:680px; margin:-30px auto 0; padding:0 20px; position:relative; z-index:2; }
.search-form {
  display:flex; align-items:center; gap:8px;
  padding:8px 8px 8px 22px;
  background:#fff; border:1px solid #eadfc4; border-radius:18px;
  box-shadow:0 18px 40px rgba(80,58,10,0.16);
  transition:border-color .25s, box-shadow .25s;
}
.search-form:focus-within { border-color:var(--gold); box-shadow:0 18px 40px rgba(80,58,10,0.16), 0 0 0 4px var(--gold-soft); }
.search-form i { color:var(--gold-deep); }
.search-form input {
  flex:1; min-width:0; border:none; outline:none; background:transparent;
  font:400 1rem 'Jost', sans-serif; color:var(--paper-text); padding:12px 4px;
}
.search-form input::placeholder { color:#9c917b; }
.search-form button {
  padding:12px 26px; border:none; border-radius:12px;
  background:var(--ink); color:var(--gold); font-weight:500; font-size:0.97rem;
  transition:background .25s, color .25s;
}
.search-form button:hover { background:var(--gold); color:#1a1206; }

/* ================= COLLECTION ================= */
.collection-section { max-width:1280px; margin:0 auto; padding:64px 24px 90px; }
.section-head { text-align:center; margin-bottom:44px; }
.section-head h2 { font-size:clamp(1.8rem, 3.2vw, 2.5rem); color:var(--ink); }
.section-head .bar {
  display:block; width:90px; height:3px; margin:16px auto 0; border-radius:2px;
  background:linear-gradient(90deg, transparent, var(--gold-deep), transparent);
}
.section-head .count { margin-top:12px; color:#6d604a; font-size:1rem; }
.section-head .count a { color:var(--gold-deep); font-weight:500; border-bottom:1px solid var(--gold-deep); }

.collection-grid {
  display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:28px;
}
.jewellery-card {
  display:flex; flex-direction:column;
  background:#fff; border:1px solid #eadfc4; border-radius:20px; overflow:hidden;
  box-shadow:0 6px 20px rgba(80,58,10,0.08);
  transition:transform .3s, box-shadow .3s, border-color .3s;
}
.jewellery-card:hover { transform:translateY(-8px); box-shadow:0 22px 44px rgba(80,58,10,0.18); border-color:var(--gold); }
.jewellery-img { height:240px; overflow:hidden; background:#f1e9d4; }
.jewellery-img img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .6s ease; }
.jewellery-card:hover .jewellery-img img { transform:scale(1.06); }

.card-body { padding:20px 20px 22px; display:flex; flex-direction:column; flex:1; text-align:center; }
.cat { font-size:0.85rem; color:#8a7c60; margin-bottom:4px; }
.jewellery-card h3 { font-size:1.15rem; font-weight:600; color:var(--ink); }
.jewellery-card .price { margin-top:6px; font-size:1.35rem; font-weight:600; color:var(--gold-deep); }

.actions { margin-top:auto; padding-top:18px; display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.btn {
  display:flex; align-items:center; justify-content:center; gap:8px;
  padding:12px 10px; border-radius:12px; font-weight:500; font-size:0.93rem;
  border:1px solid transparent; transition:background .25s, color .25s, border-color .25s, transform .2s;
}
.btn:hover { transform:translateY(-2px); }
.btn.buy-now {
  background:linear-gradient(135deg, #f6dc8a, var(--gold) 50%, var(--gold-deep));
  color:#1a1206; font-weight:600;
}
.btn.add-cart { background:var(--ink); color:var(--gold); border-color:var(--ink); }
.btn.add-cart:hover { background:transparent; color:var(--ink); border-color:var(--ink); }

.empty {
  grid-column:1 / -1; text-align:center; padding:60px 20px;
  background:#fff; border:1px dashed #d9c995; border-radius:20px;
}
.empty i { font-size:2.2rem; color:var(--gold-deep); }
.empty h3 { margin-top:14px; font-size:1.4rem; color:var(--ink); }
.empty p { margin-top:6px; color:#6d604a; }

/* toast */
.toast {
  position:fixed; left:50%; bottom:28px; z-index:2000;
  transform:translate(-50%, 30px); opacity:0; pointer-events:none;
  display:flex; align-items:center; gap:10px;
  padding:14px 22px; border-radius:14px;
  background:var(--ink); color:var(--text);
  border:1px solid rgba(232,192,90,0.5);
  box-shadow:0 18px 40px rgba(0,0,0,0.35);
  transition:opacity .3s, transform .3s;
}
.toast i { color:var(--gold); }
.toast.show { opacity:1; transform:translate(-50%, 0); }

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

/* ================= RESPONSIVE ================= */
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
@media (max-width: 520px) {
  .collection-grid { grid-template-columns:1fr; }
  .search-form button { padding:12px 18px; }
}
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior:auto; }
  * { transition-duration:0.01ms !important; }
}
</style>
</head>

<body>

<!-- Header -->
<header>
  <div class="navbar">
    <div class="nav-logo"><i class="fa-solid fa-gem"></i> Shahji</div>

    <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav class="option" id="navLinks">
      <a href="index.php">Home</a>
      <a href="collection.php" class="active">Collection</a>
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

<!-- Hero -->
<section class="hero">
  <h2>Our Exclusive Collection</h2>
  <p>Experience timeless craftsmanship with our elegant jewellery pieces.</p>
</section>

<!-- Search -->
<section class="search-section">
  <form method="GET" class="search-form" role="search">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input type="text" name="search" placeholder="Search by name or category" value="<?php echo htmlspecialchars($search); ?>" aria-label="Search jewellery">
    <button type="submit">Search</button>
  </form>
</section>

<!-- Collection Section -->
<section class="collection-section">
  <div class="section-head">
    <h2><?php echo ($search !== "") ? 'Search results' : 'Latest & Featured Jewellery'; ?></h2>
    <span class="bar"></span>
    <?php if ($search !== ""): ?>
      <p class="count">
        <?php echo (int)$result->num_rows; ?> result(s) for "<?php echo htmlspecialchars($search); ?>"
        &middot; <a href="collection.php">Show all</a>
      </p>
    <?php endif; ?>
  </div>

  <div class="collection-grid">

  <?php if ($result->num_rows === 0): ?>
    <div class="empty">
      <i class="fa-regular fa-gem"></i>
      <h3>No jewellery found</h3>
      <p>Try a different name or category, or <a href="collection.php" style="color:var(--gold-deep);font-weight:500;">view the full collection</a>.</p>
    </div>
  <?php endif; ?>

  <?php while($row = $result->fetch_assoc()): ?>
    <div class="jewellery-card">

      <?php
      $imgFile = $row['image'];
      $path1 = __DIR__ . '/../uploads/' . $imgFile; // project-level uploads
      $path2 = __DIR__ . '/' . $imgFile; // image path as stored relative to this file
      $path3 = __DIR__ . '/../' . $imgFile; //if DB stored 'uploads/filename' or similar

      if (file_exists($path1)) {
        $imgUrl = '../uploads/' . rawurlencode($imgFile);
      } elseif (file_exists($path2)) {
        $imgUrl = $imgFile;
      } elseif (file_exists($path3)) {
        // if DB already contains 'uploads/filename', prefix with ../ to reach project uploads
        $imgUrl = '../' . ltrim($imgFile, '/');
      } else {
        // fallback: still try project uploads path (may show broken image if missing)
        $imgUrl = '../uploads/' . rawurlencode($imgFile);
      }
      ?>

      <div class="jewellery-img">
        <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" loading="lazy">
      </div>

      <div class="card-body">
        <?php if (!empty($row['category'])): ?>
          <div class="cat"><?php echo htmlspecialchars($row['category']); ?></div>
        <?php endif; ?>
        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
        <p class="price">₹<?php echo htmlspecialchars($row['price']); ?></p>

        <div class="actions">
          <a class="btn buy-now" href="add_to_cart.php?id=<?php echo $row['id']; ?>&buy=1">
            <i class="fa-solid fa-bolt"></i> Buy Now
          </a>
          <a class="btn add-cart" href="add_to_cart.php?id=<?php echo $row['id']; ?>">
            <i class="fa-solid fa-cart-shopping"></i> Add to Cart
          </a>
        </div>
      </div>

    </div>
  <?php endwhile; ?>

  </div>
</section>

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

<div class="toast" id="toast" role="status" aria-live="polite">
  <i class="fa-solid fa-circle-check"></i> <span id="toastText"></span>
</div>

<script>
// Mobile menu
const menuBtn = document.getElementById('menuBtn');
const navLinks = document.getElementById('navLinks');
menuBtn.addEventListener('click', () => {
  const open = navLinks.classList.toggle('open');
  menuBtn.setAttribute('aria-expanded', open);
  menuBtn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
});

// Update cart count from server session
function updateCartCount(){
  fetch('cart_count.php').then(r => r.json()).then(js => {
    document.getElementById('cartCount').textContent = js.count || 0;
  }).catch(err => {
    console.error('Failed to fetch cart count', err);
  });
}

// Initialize cart count on load
updateCartCount();

// Show a short toast when Add to Cart or Buy Now is clicked,
// then navigate to the target link so server-side add_to_cart.php runs.
const toast = document.getElementById('toast');
const toastText = document.getElementById('toastText');

document.querySelectorAll('a[href*="add_to_cart.php"]').forEach(function(anchor){
  anchor.addEventListener('click', function(ev){
    ev.preventDefault();
    const href = this.getAttribute('href');
    const isBuy = href.indexOf('buy=1') !== -1;
    toastText.textContent = isBuy ? 'Added. Taking you to checkout...' : 'Product added to cart';
    toast.classList.add('show');
    setTimeout(function(){ window.location.href = href; }, 700);
  });
});
</script>

</body>
</html>