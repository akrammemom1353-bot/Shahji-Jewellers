<?php
session_start();
include("db_connect.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shahji Jewellers - Cart</title>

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
  --danger: #c0412f;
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

/* ================= PAGE HEAD ================= */
.page-head {
  position:relative; overflow:hidden; isolation:isolate;
  color:var(--text); text-align:center;
  padding:54px 24px 58px;
  background:
    radial-gradient(800px 420px at 50% 0%, rgba(232,192,90,0.26), transparent 62%),
    linear-gradient(135deg, #0d0a07 0%, #1a130a 60%, #0d0a07 100%);
}
.page-head::before {
  content:""; position:absolute; inset:0; z-index:-1;
  background:
    repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
    repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
  mask-image:radial-gradient(ellipse at 50% 40%, #000 0%, transparent 75%);
  -webkit-mask-image:radial-gradient(ellipse at 50% 40%, #000 0%, transparent 75%);
}
.page-head h2 {
  font-size:clamp(2rem, 4vw, 3.2rem); font-weight:700; line-height:1.1;
  background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
  -webkit-background-clip:text; background-clip:text; color:transparent;
}
.page-head p { margin-top:10px; color:var(--muted); font-size:1.05rem; }

/* ================= CART ================= */
.cart-section {
  max-width:1120px; margin:0 auto; padding:44px 24px 90px;
  display:grid; grid-template-columns:1.6fr 0.8fr; gap:28px; align-items:start;
}
#cartItems { display:flex; flex-direction:column; gap:16px; }

.cart-item {
  display:grid; grid-template-columns:104px 1fr auto; gap:20px; align-items:center;
  padding:16px;
  background:#fff; border:1px solid #eadfc4; border-radius:20px;
  box-shadow:0 6px 20px rgba(80,58,10,0.08);
  transition:border-color .25s, box-shadow .25s;
}
.cart-item:hover { border-color:var(--gold); box-shadow:0 14px 32px rgba(80,58,10,0.14); }
.cart-item img { width:104px; height:104px; object-fit:cover; border-radius:14px; background:#f1e9d4; display:block; }
.cart-item-details h3 { font-size:1.15rem; color:var(--ink); margin-bottom:4px; }
.cart-item-details .unit { color:#8a7c60; font-size:0.95rem; }
.cart-item-details .line { margin-top:6px; font-size:1.2rem; font-weight:600; color:var(--gold-deep); }

.cart-item-controls { display:flex; align-items:center; gap:10px; }
.qty {
  display:flex; align-items:center;
  border:1px solid #e2d6b8; border-radius:12px; background:#fdfaf2; overflow:hidden;
}
.qty a {
  width:38px; height:38px; display:grid; place-items:center;
  color:var(--ink); font-size:1.1rem; font-weight:600;
  transition:background .2s, color .2s;
}
.qty a:hover { background:var(--ink); color:var(--gold); }
.qty span { min-width:34px; text-align:center; font-weight:600; }
.remove {
  width:38px; height:38px; display:grid; place-items:center;
  border-radius:12px; border:1px solid #efd3cc; color:var(--danger); background:#fff;
  transition:background .2s, color .2s;
}
.remove:hover { background:var(--danger); color:#fff; }

/* summary */
.summary {
  position:sticky; top:96px;
  background:linear-gradient(160deg, #1d150b, #0d0a07);
  color:var(--text);
  border:1px solid rgba(232,192,90,0.3);
  border-radius:24px; padding:30px 28px;
  box-shadow:0 24px 54px rgba(13,10,7,0.3);
  overflow:hidden;
}
.summary::before {
  content:""; position:absolute; top:0; left:12%; right:12%; height:2px;
  background:linear-gradient(90deg, transparent, var(--gold), transparent);
}
.summary h3 { font-size:1.4rem; color:var(--gold); margin-bottom:18px; }
.sum-row { display:flex; justify-content:space-between; padding:10px 0; color:var(--muted); border-top:1px solid rgba(232,192,90,0.16); }
.sum-row:first-of-type { border-top:none; }
#totalPrice {
  display:flex; justify-content:space-between; align-items:baseline;
  margin-top:8px; padding-top:16px; border-top:1px solid rgba(232,192,90,0.3);
  font-size:1.1rem; color:var(--text);
}
#totalPrice strong { font-family:'Playfair Display', serif; font-size:1.7rem; color:var(--gold); }

#checkoutBtn {
  width:100%; margin-top:22px; padding:15px;
  border-radius:14px; border:none;
  background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
  color:#1a1206; font:600 1.02rem 'Jost', sans-serif; letter-spacing:0.02em;
  box-shadow:0 10px 24px rgba(185,138,30,0.35);
  transition:transform .2s, box-shadow .2s, filter .2s;
}
#checkoutBtn:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(185,138,30,0.5); filter:brightness(1.05); }
#checkoutBtn:disabled { opacity:.45; cursor:not-allowed; transform:none; box-shadow:none; }
.continue { display:block; margin-top:16px; text-align:center; color:var(--gold); font-weight:500; }
.continue:hover { text-decoration:underline; }

/* empty */
.empty {
  text-align:center; padding:60px 20px;
  background:#fff; border:1px dashed #d9c995; border-radius:20px;
}
.empty i { font-size:2.2rem; color:var(--gold-deep); }
.empty h3 { margin-top:14px; font-size:1.4rem; color:var(--ink); }
.empty p { margin-top:6px; color:#6d604a; }
.empty a.btn {
  display:inline-block; margin-top:20px; padding:13px 26px; border-radius:14px;
  background:var(--ink); color:var(--gold); font-weight:500;
  transition:background .25s, color .25s;
}
.empty a.btn:hover { background:var(--gold); color:#1a1206; }

/* ================= MODAL ================= */
.modal {
  display:none; position:fixed; inset:0; z-index:3000;
  background:rgba(13,10,7,0.72);
  backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px);
  justify-content:center; align-items:center; padding:20px;
}
.modal-content {
  position:relative; width:100%; max-width:520px; max-height:92vh; overflow-y:auto;
  background:#fff; border:1px solid #eadfc4; border-radius:24px;
  padding:34px 32px 30px;
  box-shadow:0 30px 70px rgba(0,0,0,0.45);
}
.modal-content::before {
  content:""; position:absolute; top:0; left:12%; right:12%; height:2px;
  background:linear-gradient(90deg, transparent, var(--gold), transparent);
}
.modal-content h2 { font-size:1.6rem; color:var(--ink); }
.modal-content .sub { color:#6d604a; margin:4px 0 22px; }
.close {
  position:absolute; top:14px; right:16px; width:38px; height:38px;
  display:grid; place-items:center; border-radius:50%;
  background:none; border:none; font-size:1.5rem; color:#6d604a; line-height:1;
  transition:background .2s, color .2s;
}
.close:hover { background:var(--gold-soft); color:var(--ink); }

.modal-content form { display:flex; flex-direction:column; gap:14px; }
.modal-content input,
.modal-content textarea,
.modal-content select {
  width:100%; padding:14px 16px;
  border-radius:14px; border:1px solid #e2d6b8; background:#fdfaf2;
  font:400 1rem 'Jost', sans-serif; color:var(--paper-text);
  transition:border-color .25s, box-shadow .25s, background .25s;
}
.modal-content input::placeholder, .modal-content textarea::placeholder { color:#9c917b; }
.modal-content input:focus,
.modal-content textarea:focus,
.modal-content select:focus {
  outline:none; border-color:var(--gold); background:#fff; box-shadow:0 0 0 4px var(--gold-soft);
}
.modal-content textarea { min-height:90px; resize:vertical; }

.pay-info {
  display:none; padding:12px 14px; border-radius:12px;
  font-size:0.92rem; line-height:1.5;
  color:#5a4d36; background:#fbf6e6; border:1px solid #ecdfae;
}
.pay-info.show { display:block; }
.pay-info i { color:var(--gold-deep); margin-right:6px; }

#confirmCheckout {
  padding:15px; border-radius:14px; border:none;
  background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
  color:#1a1206; font:600 1.02rem 'Jost', sans-serif; letter-spacing:0.02em;
  box-shadow:0 10px 24px rgba(185,138,30,0.35);
  transition:transform .2s, box-shadow .2s, filter .2s;
}
#confirmCheckout:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(185,138,30,0.5); filter:brightness(1.05); }
#confirmCheckout:disabled { opacity:.7; cursor:wait; transform:none; }
.form-error { display:none; padding:11px 14px; border-radius:12px; font-size:0.93rem; color:var(--danger); background:#fdeeea; border:1px solid #f2c4ba; }
.form-error.show { display:block; }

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
  .cart-section { grid-template-columns:1fr; }
  .summary { position:static; }
}
@media (max-width: 560px) {
  .cart-item { grid-template-columns:80px 1fr; gap:14px; }
  .cart-item img { width:80px; height:80px; }
  .cart-item-controls { grid-column:1 / -1; justify-content:space-between; }
  .modal-content { padding:28px 20px 24px; }
}
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior:auto; }
  * { transition-duration:0.01ms !important; }
}
</style>
</head>
<body>

<!-- HEADER -->
<header>
  <div class="navbar">
    <div class="nav-logo"><i class="fa-solid fa-gem"></i> Shahji</div>

    <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav class="option" id="navLinks">
      <a href="index.php">Home</a>
      <a href="collection.php">Collection</a>
      <a href="About.php">About</a>
      <a href="Contact.php">Contact</a>
      <a href="Appoinment.php">Appointment</a>
      <a href="Login_singup.php" class="logout">Logout</a>

      <a id="navCart" href="c.php">
        <i class="fa-solid fa-cart-shopping"></i> Cart
        <span id="cartCount"><?php
            $cart_count = 0;
            if(isset($_SESSION['cart'])){
                foreach($_SESSION['cart'] as $ci){
                    $cart_count += isset($ci['qty']) ? $ci['qty'] : 1;
                }
            }
            echo $cart_count;
          ?></span>
      </a>
    </nav>
  </div>
</header>

<!-- PAGE HEAD -->
<section class="page-head">
  <h2>Your Cart</h2>
  <p>Review your items before checkout.</p>
</section>

<!-- CART -->
<?php
  $cart = $_SESSION['cart'] ?? [];
  $total = 0;
  $itemCount = 0;
?>
<div class="cart-section">

  <div id="cartItems">
    <?php
      if(empty($cart)){
        echo '
          <div class="empty">
            <i class="fa-solid fa-cart-shopping"></i>
            <h3>Your cart is empty</h3>
            <p>Browse our collection and add something you love.</p>
            <a class="btn" href="collection.php">View Collection</a>
          </div>';
      } else {
        foreach ($cart as $it){
          $qty = (int)$it['qty'];
          $price = $it['price'];
          $name = htmlspecialchars($it['name']);
          $img = $it['image'];

          $imgUrl = (strpos($img, 'uploads/') === 0) ? "../$img" : "../uploads/$img";
          $imgUrl = htmlspecialchars($imgUrl);

          $total += $price * $qty;
          $itemCount += $qty;
          $itemId = urlencode($it['id']);

          echo "
            <div class='cart-item'>
              <img src='$imgUrl' alt='$name'>
              <div class='cart-item-details'>
                <h3>$name</h3>
                <div class='unit'>₹" . number_format($price,2) . " each</div>
                <div class='line'>₹" . number_format($price * $qty,2) . "</div>
              </div>
              <div class='cart-item-controls'>
                <div class='qty'>
                  <a href='update_cart.php?action=dec&id={$itemId}' aria-label='Decrease quantity'>&minus;</a>
                  <span>$qty</span>
                  <a href='update_cart.php?action=inc&id={$itemId}' aria-label='Increase quantity'>+</a>
                </div>
                <a class='remove' href='update_cart.php?action=remove&id={$itemId}' aria-label='Remove item'><i class='fa-solid fa-trash'></i></a>
              </div>
            </div>
          ";
        }
      }
    ?>
  </div>

  <aside class="summary">
    <h3>Order summary</h3>
    <div class="sum-row"><span>Items</span><span><?php echo $itemCount; ?></span></div>
    <p id="totalPrice"><span>Total</span><strong>₹<?php echo number_format($total,2); ?></strong></p>
    <button id="checkoutBtn" <?php echo empty($cart) ? 'disabled' : ''; ?>>Checkout</button>
    <a class="continue" href="collection.php">Continue shopping</a>
  </aside>

</div>

<!-- CHECKOUT MODAL -->
<div class="modal" id="checkoutModal">
  <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="checkoutTitle">
    <button type="button" class="close" aria-label="Close">&times;</button>
    <h2 id="checkoutTitle">Checkout details</h2>
    <p class="sub">Tell us where to deliver your order.</p>

    <form id="checkoutForm" method="POST" action="save_order.php">

      <input type="text" name="name" placeholder="Full name" autocomplete="name" required>
      <input type="email" name="email" placeholder="Email address" autocomplete="email" required>
      <input type="tel" name="phone" placeholder="Phone number" autocomplete="tel" required>

      <textarea name="address" placeholder="Full delivery address" autocomplete="street-address" required></textarea>

      <select name="payment" id="paymentMethod" required>
        <option value="">Select payment method</option>
        <option value="TEST">Test Payment (Demo)</option>
        <option value="COD">Cash On Delivery</option>
      </select>

      <div class="pay-info" id="testInfo">
        <i class="fa-solid fa-flask"></i>
        <strong>Demo only.</strong> You will see a practice payment page next. No real money is charged, and no card details are asked.
      </div>

      <div class="form-error" id="formError" role="alert">Please fill in all details.</div>

      <button type="submit" id="confirmCheckout">Confirm & Place Order</button>
    </form>

  </div>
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

// Checkout modal
const checkoutModal = document.getElementById('checkoutModal');
const checkoutBtn = document.getElementById('checkoutBtn');
const closeModal = document.querySelector('.close');

function openModal(){ checkoutModal.style.display = 'flex'; }
function hideModal(){ checkoutModal.style.display = 'none'; }

checkoutBtn.addEventListener('click', openModal);
closeModal.addEventListener('click', hideModal);
window.addEventListener('click', (e) => { if (e.target == checkoutModal) hideModal(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') hideModal(); });

const form = document.getElementById('checkoutForm');
const paymentMethod = document.getElementById('paymentMethod');
const testInfo = document.getElementById('testInfo');
const confirmBtn = document.getElementById('confirmCheckout');
const errBox = document.getElementById('formError');

// Info box + button label change with the chosen method
paymentMethod.addEventListener('change', function () {
  testInfo.classList.toggle('show', this.value === 'TEST');
  confirmBtn.textContent = this.value === 'TEST' ? 'Continue to Payment' : 'Confirm & Place Order';
});

// Test Payment -> demo_pay.php, Cash On Delivery -> save_order.php (as before)
form.addEventListener('submit', function (e) {
  const fields = ["name","email","phone","address","payment"];
  for (let f of fields) {
    if (form[f].value.trim() === "") {
      e.preventDefault();
      errBox.classList.add('show');
      form[f].focus();
      return;
    }
  }
  errBox.classList.remove('show');

  const isTest = paymentMethod.value === 'TEST';
  form.action = isTest ? 'demo_pay.php' : 'save_order.php';
  confirmBtn.disabled = true;
  confirmBtn.textContent = isTest ? 'Opening payment page...' : 'Placing order...';
});
</script>

</body>
</html>