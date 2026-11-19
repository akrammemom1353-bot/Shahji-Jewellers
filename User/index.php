<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shahji Jewellers</title>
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
    h1, h2, h3, .serif { font-family:'Playfair Display', serif; }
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
    .nav-logo p { margin:0; }

    .option { display:flex; align-items:center; gap:6px; }
    .option a {
      position:relative;
      padding:9px 14px; border-radius:10px;
      color:var(--text); font-weight:500; font-size:0.97rem;
      transition:color .25s, background .25s;
    }
    .option a:hover { color:var(--gold); background:var(--gold-soft); }
    .option a.logout {
      margin-left:6px; border:1px solid rgba(232,192,90,0.45); color:var(--gold);
    }
    .option a.logout:hover { background:var(--gold); color:#1a1206; }

    #navCart {
      position:relative; margin-left:6px;
      padding:9px 16px; border-radius:10px; cursor:pointer;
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
      color:var(--text);
      background:
        radial-gradient(900px 560px at 15% 15%, rgba(232,192,90,0.30), transparent 60%),
        radial-gradient(700px 500px at 90% 95%, rgba(185,138,30,0.22), transparent 60%),
        linear-gradient(135deg, rgba(13,10,7,0.88), rgba(26,19,10,0.92)),
        url('pic/jewellery-banner.jpg') center/cover no-repeat,
        #0d0a07;
    }
    .hero::before {
      content:""; position:absolute; inset:0; z-index:-1;
      background:
        repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
        repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
      mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
      -webkit-mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
    }
    .hero-inner {
      max-width:1280px; margin:0 auto; padding:110px 24px 120px;
      display:grid; grid-template-columns:1.2fr 0.8fr; gap:48px; align-items:center;
    }
    .hero h2 {
      font-size:clamp(2.6rem, 5.4vw, 4.8rem); font-weight:700; line-height:1.06; letter-spacing:-0.01em;
      background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
      -webkit-background-clip:text; background-clip:text; color:transparent;
    }
    .para { margin-top:22px; max-width:520px; font-size:1.12rem; line-height:1.75; color:var(--muted); }
    .hero-actions { margin-top:34px; display:flex; flex-wrap:wrap; gap:14px; }

    .view-btn {
      display:inline-flex; align-items:center; gap:10px;
      padding:15px 30px; border-radius:14px;
      background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
      color:#1a1206; font-weight:600; font-size:1.02rem; letter-spacing:0.02em;
      box-shadow:0 10px 26px rgba(185,138,30,0.38);
      transition:transform .2s, box-shadow .2s;
    }
    .view-btn i { transition:transform .25s; }
    .view-btn:hover { transform:translateY(-3px); box-shadow:0 16px 34px rgba(185,138,30,0.5); }
    .view-btn:hover i { transform:translateX(5px); }
    .ghost-btn {
      display:inline-flex; align-items:center; gap:10px;
      padding:15px 26px; border-radius:14px;
      border:1px solid rgba(232,192,90,0.5); color:var(--gold); font-weight:500;
      transition:background .25s, color .25s;
    }
    .ghost-btn:hover { background:var(--gold-soft); }

    /* decorative gem ring on right */
    .gem-stage { position:relative; aspect-ratio:1; max-width:380px; margin:0 auto; width:100%; }
    .ring {
      position:absolute; inset:0; border-radius:50%;
      border:1px solid rgba(232,192,90,0.35);
    }
    .ring.r2 { inset:12%; border-color:rgba(232,192,90,0.22); }
    .ring.r3 { inset:24%; border-color:rgba(232,192,90,0.14); }
    .gem-stage .core {
      position:absolute; inset:0; display:grid; place-items:center;
      font-size:6.5rem; color:var(--gold);
      filter:drop-shadow(0 0 28px rgba(232,192,90,0.55));
    }
    .gem-stage .core i { animation:float 6s ease-in-out infinite; }
    @keyframes float { 0%,100% { transform:translateY(0) } 50% { transform:translateY(-10px) } }

    /* ================= TRUST STRIP ================= */
    .trust {
      background:var(--ink-2); color:var(--text);
      border-top:1px solid rgba(232,192,90,0.2); border-bottom:1px solid rgba(232,192,90,0.2);
    }
    .trust-inner {
      max-width:1280px; margin:0 auto; padding:22px 24px;
      display:grid; grid-template-columns:repeat(3, 1fr); gap:20px;
    }
    .trust-item { display:flex; align-items:center; gap:14px; justify-content:center; }
    .trust-item i { color:var(--gold); font-size:1.3rem; }
    .trust-item span { font-size:0.98rem; color:var(--text); }

    /* ================= FEATURED ================= */
    .featured { max-width:1280px; margin:0 auto; padding:80px 24px 90px; }
    .Dis { text-align:center; margin-bottom:46px; }
    .Dis h1 { font-size:clamp(1.9rem, 3.4vw, 2.7rem); color:var(--ink); font-weight:700; }
    .Dis p { margin-top:10px; color:#6d604a; font-size:1.05rem; }
    .Dis .bar {
      display:block; width:90px; height:3px; margin:18px auto 0; border-radius:2px;
      background:linear-gradient(90deg, transparent, var(--gold-deep), transparent);
    }

    .shop-section {
      display:grid; grid-template-columns:repeat(auto-fill, minmax(290px, 1fr)); gap:30px;
    }
    .box {
      background:#fff; border-radius:20px; overflow:hidden;
      border:1px solid #eadfc4;
      box-shadow:0 6px 20px rgba(80,58,10,0.08);
      transition:transform .3s, box-shadow .3s, border-color .3s;
      display:flex; flex-direction:column;
    }
    .box:hover { transform:translateY(-8px); box-shadow:0 22px 44px rgba(80,58,10,0.18); border-color:var(--gold); }
    .box-img { height:250px; overflow:hidden; background:#f1e9d4; }
    .box-img img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .6s ease; }
    .box:hover .box-img img { transform:scale(1.06); }
    .box-content { padding:22px 22px 26px; text-align:center; display:flex; flex-direction:column; flex:1; }
    .box-content p { font-family:'Playfair Display', serif; font-size:1.2rem; font-weight:600; color:var(--ink); order:1; }
    .box span { order:2; margin-top:6px; font-size:1.35rem; font-weight:600; color:var(--gold-deep); }
    .box-content a { order:3; margin-top:auto; padding-top:18px; display:block; }
    .box button {
      width:100%; padding:13px 20px; border-radius:12px;
      background:var(--ink); color:var(--gold); border:1px solid var(--ink);
      font-weight:500; font-size:0.98rem;
      transition:background .25s, color .25s, border-color .25s;
    }
    .box button:hover { background:var(--gold); color:#1a1206; border-color:var(--gold); }

    /* ================= FOOTER ================= */
    footer {
      background:var(--ink); color:var(--text);
      border-top:1px solid rgba(232,192,90,0.25);
    }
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
      .hero-inner { grid-template-columns:1fr; padding:70px 24px 80px; text-align:center; }
      .para { margin-left:auto; margin-right:auto; }
      .hero-actions { justify-content:center; }
      .gem-stage { display:none; }
      .trust-inner { grid-template-columns:1fr; gap:14px; }
      .trust-item { justify-content:flex-start; }
      .footpanel2 { grid-template-columns:1fr; text-align:center; }
      .footpanel2 ul a:hover { transform:none; }
    }

    @media (prefers-reduced-motion: reduce) {
      .gem-stage .core i { animation:none; }
      html { scroll-behavior:auto; }
      * { transition-duration:0.01ms !important; }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <header>
    <div class="navbar">
      <div class="nav-logo"><i class="fa-solid fa-gem"></i><p>Shahji</p></div>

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

        <div id="navCart" role="link" tabindex="0">
          <i class="fa-solid fa-cart-shopping"></i> Cart
          <span id="cartCount">0</span>
        </div>
      </nav>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="hero-inner">
      <div>
        <h2>Jewellery made for your finest moments.</h2>
        <p class="para">
          From dazzling gold to brilliant diamond collections, Shahji Jewellers crafts pieces
          that celebrate every occasion.
        </p>
        <div class="hero-actions">
          <a href="collection.php" class="view-btn">View Collection <i class="fa-solid fa-arrow-right"></i></a>
          <a href="Appoinment.php" class="ghost-btn"><i class="fa-regular fa-calendar"></i> Book an appointment</a>
        </div>
      </div>

      <div class="gem-stage" aria-hidden="true">
        <div class="ring"></div>
        <div class="ring r2"></div>
        <div class="ring r3"></div>
        <div class="core"><i class="fa-solid fa-gem"></i></div>
      </div>
    </div>
  </section>

  <!-- Trust strip -->
  <section class="trust">
    <div class="trust-inner">
      <div class="trust-item"><i class="fa-solid fa-certificate"></i><span>BIS hallmarked gold</span></div>
      <div class="trust-item"><i class="fa-regular fa-gem"></i><span>Certified diamonds</span></div>
      <div class="trust-item"><i class="fa-solid fa-pen-ruler"></i><span>Custom designs on request</span></div>
    </div>
  </section>

  <!-- Featured Jewellery -->
  <section class="featured">
    <div class="Dis">
      <h1>Latest & Featured Jewellery</h1>
      <span class="bar"></span>
    </div>

    <div class="shop-section">
      <div class="box">
        <div class="box-img"><img src="../uploads/image.png" alt="Elegant Gold Ring" loading="lazy"></div>
        <div class="box-content">
          <span>₹29,999</span>
          <p>Elegant Gold Ring</p>
          <a href="collection.php">
            <button><i class="fa-solid fa-cart-shopping"></i> View Collection</button>
          </a>
        </div>
      </div>

      <div class="box">
        <div class="box-img"><img src="../uploads/earing.png" alt="Earing with Bangales" loading="lazy"></div>
        <div class="box-content">
          <span>₹34,999</span>
          <p>Earing with Bangales</p>
          <a href="collection.php">
            <button><i class="fa-solid fa-cart-shopping"></i> View Collection</button>
          </a>
        </div>
      </div>

      <div class="box">
        <div class="box-img"><img src="../uploads/image copy.png" alt="Bridal Golden Set" loading="lazy"></div>
        <div class="box-content">
          <span>₹1,00,000</span>
          <p>Bridal Golden Set</p>
          <a href="collection.php">
            <button><i class="fa-solid fa-cart-shopping"></i> View Collection</button>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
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
        <a href="about.html">About us</a>
        <a href="contact.html">Contact us</a>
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
    // Cart click
    const cartBtn = document.getElementById('navCart');
    cartBtn.addEventListener('click', () => { window.location.href = "c.php"; });
    cartBtn.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.location.href = "c.php"; }
    });

    // Mobile menu
    const menuBtn = document.getElementById('menuBtn');
    const navLinks = document.getElementById('navLinks');
    menuBtn.addEventListener('click', () => {
      const open = navLinks.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open);
      menuBtn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
    });

    // Cart count
    function updateCartCount() {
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