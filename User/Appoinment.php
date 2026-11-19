<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Appointment - Shahji Jewellers</title>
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
.option a.active { color:var(--gold); background:var(--gold-soft); }
.option a.logout { margin-left:6px; border:1px solid rgba(232,192,90,0.45); color:var(--gold); }
.option a.logout:hover { background:var(--gold); color:#1a1206; }

#navCart {
  margin-left:6px; padding:9px 16px; border-radius:10px; cursor:pointer;
  color:#1a1206; font-weight:600; font-size:0.97rem;
  background:linear-gradient(135deg, #f6dc8a, var(--gold) 50%, var(--gold-deep));
  transition:transform .2s, box-shadow .2s;
}
#navCart:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(185,138,30,0.4); }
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
  padding:84px 24px 150px;
  background:
    radial-gradient(800px 480px at 50% 0%, rgba(232,192,90,0.28), transparent 62%),
    radial-gradient(700px 480px at 90% 100%, rgba(185,138,30,0.2), transparent 60%),
    linear-gradient(135deg, #0d0a07 0%, #1a130a 60%, #0d0a07 100%);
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
  font-size:clamp(2.3rem, 4.8vw, 4rem); font-weight:700; line-height:1.1; letter-spacing:-0.01em;
  background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
  -webkit-background-clip:text; background-clip:text; color:transparent;
}
.hero .para { margin:18px auto 0; max-width:560px; font-size:1.12rem; line-height:1.75; color:var(--muted); }

/* ================= BOOKING ================= */
.booking-section {
  max-width:1120px; margin:-90px auto 0; padding:0 24px 90px;
  position:relative; z-index:2;
  display:grid; grid-template-columns:1.2fr 0.8fr; gap:28px; align-items:start;
}

/* form card */
.appointment-container {
  background:#fff; border:1px solid #eadfc4; border-radius:24px;
  padding:36px 34px 30px;
  box-shadow:0 24px 54px rgba(80,58,10,0.16);
}
.appointment-container h1 { font-size:1.8rem; color:var(--ink); }
.appointment-container .sub { color:#6d604a; margin:6px 0 24px; }

.row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.field { margin-bottom:14px; }
.field label { display:block; margin-bottom:6px; font-size:0.92rem; font-weight:500; color:#5a4d36; }
.control { position:relative; }
.control > i {
  position:absolute; left:16px; top:50%; transform:translateY(-50%);
  color:var(--gold-deep); font-size:0.92rem; pointer-events:none;
}
form input, form select {
  width:100%; padding:14px 16px 14px 44px;
  border-radius:14px; border:1px solid #e2d6b8; background:#fdfaf2;
  font:400 1rem 'Jost', sans-serif; color:var(--paper-text);
  transition:border-color .25s, box-shadow .25s, background .25s;
}
form select { appearance:none; -webkit-appearance:none; padding-right:42px; cursor:pointer; }
.control.select::after {
  content:"\f078"; font-family:"Font Awesome 7 Free", "Font Awesome 6 Free", "FontAwesome"; font-weight:900;
  position:absolute; right:16px; top:50%; transform:translateY(-50%);
  font-size:0.75rem; color:var(--gold-deep); pointer-events:none;
}
form input::placeholder { color:#9c917b; }
form input:focus, form select:focus {
  outline:none; border-color:var(--gold); background:#fff; box-shadow:0 0 0 4px var(--gold-soft);
}
.hint { margin-top:6px; font-size:0.86rem; color:#8a7c60; }

button.primary {
  width:100%; padding:15px; margin-top:6px;
  border-radius:14px; border:none;
  background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
  color:#1a1206; font:600 1.02rem 'Jost', sans-serif; letter-spacing:0.02em;
  box-shadow:0 10px 24px rgba(185,138,30,0.35);
  transition:transform .2s, box-shadow .2s, filter .2s;
}
button.primary:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(185,138,30,0.5); filter:brightness(1.05); }
button.primary:disabled { opacity:.7; cursor:wait; transform:none; }

.msg { display:none; margin-top:16px; padding:12px 16px; border-radius:12px; font-size:0.95rem; line-height:1.45; }
.msg.show { display:block; }
.msg.ok { color:#2f6b2f; background:#eaf6e8; border:1px solid #bfe0ba; }
.msg.error { color:var(--danger); background:#fdeeea; border:1px solid #f2c4ba; }

.back-link {
  display:inline-flex; align-items:center; gap:8px; margin-top:20px;
  color:var(--gold-deep); font-weight:500; font-size:0.97rem;
  border-bottom:1px solid transparent; transition:border-color .2s;
}
.back-link:hover { border-bottom-color:var(--gold-deep); }

/* info panel (dark) */
.info-panel {
  background:linear-gradient(160deg, #1d150b, #0d0a07);
  color:var(--text);
  border:1px solid rgba(232,192,90,0.3);
  border-radius:24px; padding:34px 30px;
  box-shadow:0 24px 54px rgba(13,10,7,0.35);
  position:relative; overflow:hidden;
}
.info-panel::before {
  content:""; position:absolute; top:0; left:12%; right:12%; height:2px;
  background:linear-gradient(90deg, transparent, var(--gold), transparent);
}
.info-panel h3 { font-size:1.4rem; color:var(--gold); margin-bottom:6px; }
.info-panel .lead { color:var(--muted); font-size:0.97rem; margin-bottom:18px; }
.info-panel h3.second { margin-top:26px; }

.info-row { display:flex; align-items:center; gap:16px; padding:13px 0; border-top:1px solid rgba(232,192,90,0.16); }
.info-row:first-of-type { border-top:none; }
.info-row i {
  flex:none; width:44px; height:44px; display:grid; place-items:center;
  border-radius:50%; border:1px solid rgba(232,192,90,0.5);
  color:var(--gold); font-size:0.95rem;
}
.info-row p { color:var(--text); line-height:1.4; }
.info-row a { transition:color .2s; }
.info-row a:hover { color:var(--gold); }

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
  .option a, #navCart { text-align:center; margin-left:0; }
  .booking-section { grid-template-columns:1fr; }
  .footpanel2 { grid-template-columns:1fr; text-align:center; }
  .footpanel2 ul a:hover { transform:none; }
}
@media (max-width: 560px) {
  .row { grid-template-columns:1fr; gap:0; }
  .appointment-container { padding:28px 20px 24px; }
}
@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior:auto; }
  * { transition-duration:0.01ms !important; }
}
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
      <a href="Appoinment.php" class="active">Appointment</a>
      <a href="Login_singup.php" class="logout">Logout</a>

      <div id="navCart" role="link" tabindex="0">
        <i class="fa-solid fa-cart-shopping"></i> Cart
        <span id="cartCount">0</span>
      </div>
    </nav>
  </div>
</header>

<!-- Hero -->
<section class="hero">
  <h2>Book an Appointment</h2>
  <p class="para">Pick a service, a date and a time, and visit us at the store.</p>
</section>

<!-- Booking -->
<section class="booking-section">

  <!-- Form -->
  <div class="appointment-container">
    <h1>Your details</h1>
    <p class="sub">Fill in the form to confirm your visit.</p>

    <form id="appointmentForm" method="POST">
      <div class="row">
        <div class="field">
          <label for="name">Name</label>
          <div class="control">
            <i class="fa-regular fa-user"></i>
            <input type="text" id="name" name="name" placeholder="Your name" autocomplete="name" required>
          </div>
        </div>
        <div class="field">
          <label for="phone">Phone</label>
          <div class="control">
            <i class="fa-solid fa-phone"></i>
            <input type="tel" id="phone" name="phone" placeholder="Your phone" autocomplete="tel" required>
          </div>
        </div>
      </div>

      <div class="field">
        <label for="email">Email</label>
        <div class="control">
          <i class="fa-regular fa-envelope"></i>
          <input type="email" id="email" name="email" placeholder="Your email" autocomplete="email" required>
        </div>
      </div>

      <div class="row">
        <div class="field">
          <label for="date">Date</label>
          <div class="control">
            <i class="fa-regular fa-calendar"></i>
            <input type="date" id="date" name="date" required>
          </div>
        </div>
        <div class="field">
          <label for="time">Time</label>
          <div class="control">
            <i class="fa-regular fa-clock"></i>
            <input type="time" id="time" name="time" required>
          </div>
        </div>
      </div>
      <p class="hint" style="margin-top:-6px; margin-bottom:14px;">Store hours: 9:30 AM - 6:30 PM</p>

      <div class="field">
        <label for="service">Service</label>
        <div class="control select">
          <i class="fa-regular fa-gem"></i>
          <select id="service" name="service" required>
            <option value="">Select a service</option>
            <option value="Gold Jewellery Consultation">Gold Jewellery Consultation</option>
            <option value="Diamond Custom Design">Diamond Custom Design</option>
            <option value="Silver Ornament Inquiry">Silver Ornament Inquiry</option>
          </select>
        </div>
      </div>

      <button type="submit" class="primary" id="bookBtn">Confirm Appointment</button>
      <div class="msg" id="formMsg" role="alert"></div>
    </form>

    <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
  </div>

  <!-- Info panel -->
  <aside class="info-panel">
    <h3>Visit us</h3>
    <p class="lead">Our store is open every day.</p>

    <div class="info-row"><i class="fa-solid fa-location-dot"></i><p>Ahmedabad, Gujarat, India</p></div>
    <div class="info-row"><i class="fa-solid fa-clock"></i><p>Mon-Sun: 9:30 AM - 6:30 PM</p></div>
    <div class="info-row"><i class="fa-solid fa-phone"></i><p><a href="tel:+919328266548">+91 9328266548</a></p></div>

    <h3 class="second">Services</h3>
    <div class="info-row"><i class="fa-solid fa-coins"></i><p>Gold Jewellery Consultation</p></div>
    <div class="info-row"><i class="fa-regular fa-gem"></i><p>Diamond Custom Design</p></div>
    <div class="info-row"><i class="fa-solid fa-ring"></i><p>Silver Ornament Inquiry</p></div>
  </aside>

</section>

<footer>
  <div class="foot-panel3"><i class="fa-solid fa-gem"></i> Shahji Jewellers</div>

  <div class="footpanel2">
    <ul>
      <p>Shop with us</p>
      <a href="service.html">Our Services</a>
      <a href="">Price Trends</a>
      <a href="">Customer Service</a>
    </ul>
    <ul>
      <p>Company</p>
      <a href="about.php">About us</a>
      <a href="contact.php">Contact us</a>
      <a href="">Terms & Conditions</a>
      <a href="">Privacy Policy</a>
    </ul>
    <ul>
      <p>Connect with us</p>
      <a href=""><i class="fa-brands fa-instagram"></i> Instagram</a>
      <a href=""><i class="fa-brands fa-facebook"></i> Facebook</a>
      <a href=""><i class="fa-brands fa-x-twitter"></i> Twitter</a>
      <a href=""><i class="fa-brands fa-youtube"></i> YouTube</a>
    </ul>
  </div>
</footer>

<script>
// Mobile menu
const menuBtn = document.getElementById('menuBtn');
const navLinks = document.getElementById('navLinks');
menuBtn.addEventListener('click', () => {
  const open = navLinks.classList.toggle('open');
  menuBtn.setAttribute('aria-expanded', open);
  menuBtn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
});

// Do not allow past dates
(function(){
  const d = new Date();
  const pad = n => String(n).padStart(2, '0');
  document.getElementById('date').min = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
})();

// Message helper
function setMsg(text, type) {
  const el = document.getElementById('formMsg');
  if (!text) { el.className = 'msg'; el.textContent = ''; return; }
  el.textContent = text;
  el.className = 'msg show ' + type;
}

// Submit to PHP backend
document.getElementById("appointmentForm").addEventListener("submit", function(e){
  e.preventDefault();
  const form = this;
  const btn = document.getElementById('bookBtn');
  const formData = new FormData(form);

  setMsg('');
  btn.disabled = true;
  btn.textContent = 'Booking...';

  fetch("save_appointment.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.text())
  .then(data => {
    btn.disabled = false;
    btn.textContent = 'Confirm Appointment';
    if (data.trim() === "success") {
      setMsg('Your appointment has been booked successfully.', 'ok');
      form.reset();
    } else {
      setMsg('Error: ' + data, 'error');
    }
  })
  .catch(err => {
    console.error(err);
    btn.disabled = false;
    btn.textContent = 'Confirm Appointment';
    setMsg('Server error. Please try again.', 'error');
  });
});

// Navbar Cart → redirect to cart page
const cartBtn = document.getElementById('navCart');
cartBtn.addEventListener('click', () => { window.location.href = "c.php"; });
cartBtn.addEventListener('keydown', e => {
  if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.location.href = "c.php"; }
});

// Update cart count from server session
function updateCartCount(){
  fetch('cart_count.php').then(r => r.json()).then(js => {
    document.getElementById('cartCount').textContent = js.count || 0;
  }).catch(err => {
    console.error('Failed to fetch cart count', err);
  });
}
updateCartCount();
</script>

</body>
</html>