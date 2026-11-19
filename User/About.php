<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shahji Jewellers - About Us</title>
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
      padding:100px 24px 108px;
      background:
        radial-gradient(800px 480px at 50% 0%, rgba(232,192,90,0.28), transparent 62%),
        radial-gradient(700px 480px at 90% 100%, rgba(185,138,30,0.2), transparent 60%),
        linear-gradient(rgba(13,10,7,0.82), rgba(13,10,7,0.92)),
        url('pic/jewellery-banner.jpg') center/cover no-repeat,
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
      font-size:clamp(2.4rem, 5vw, 4.2rem); font-weight:700; line-height:1.1; letter-spacing:-0.01em;
      background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
      -webkit-background-clip:text; background-clip:text; color:transparent;
    }
    .hero p { margin:20px auto 0; max-width:680px; font-size:1.12rem; line-height:1.75; color:var(--muted); }

    /* ================= TIMELINE ================= */
    .timeline-section { max-width:1100px; margin:0 auto; padding:84px 24px 40px; }
    .section-head { text-align:center; margin-bottom:54px; }
    .section-head h2 { font-size:clamp(1.9rem, 3.4vw, 2.7rem); color:var(--ink); }
    .section-head .bar {
      display:block; width:90px; height:3px; margin:16px auto 0; border-radius:2px;
      background:linear-gradient(90deg, transparent, var(--gold-deep), transparent);
    }

    .timeline { position:relative; padding:10px 0; }
    .timeline::before {
      content:''; position:absolute; top:0; bottom:0; left:50%; transform:translateX(-50%);
      width:2px;
      background:linear-gradient(to bottom, transparent, var(--gold-deep) 12%, var(--gold) 50%, var(--gold-deep) 88%, transparent);
    }
    .timeline-item { position:relative; width:50%; padding:14px 48px 34px; }
    .timeline-item:nth-child(odd)  { left:0;   text-align:right; }
    .timeline-item:nth-child(even) { left:50%; text-align:left; }
    .timeline-item::after {
      content:''; position:absolute; top:30px; width:14px; height:14px;
      background:var(--gold); transform:rotate(45deg);
      box-shadow:0 0 0 5px var(--paper), 0 0 0 6px var(--gold-deep);
    }
    .timeline-item:nth-child(odd)::after  { right:-7px; }
    .timeline-item:nth-child(even)::after { left:-7px; }

    .timeline-year {
      font-family:'Playfair Display', serif; font-size:2.2rem; font-weight:700; line-height:1;
      color:var(--gold-deep); margin-bottom:14px;
    }
    .timeline-content {
      display:inline-block; max-width:380px; text-align:left;
      background:#fff; border:1px solid #eadfc4; border-radius:18px; padding:20px 22px;
      box-shadow:0 6px 20px rgba(80,58,10,0.08);
      transition:transform .3s, box-shadow .3s, border-color .3s;
    }
    .timeline-content:hover { transform:translateY(-4px); box-shadow:0 18px 36px rgba(80,58,10,0.16); border-color:var(--gold); }
    .timeline-content h3 { font-size:1.2rem; color:var(--ink); margin-bottom:6px; }
    .timeline-content p { color:#6d604a; font-size:0.98rem; }

    /* ================= AWARDS ================= */
    .awards-section { max-width:1100px; margin:0 auto; padding:50px 24px 90px; }
    .awards-cards { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:26px; }
    .award-card {
      text-align:center; padding:34px 24px;
      background:#fff; border:1px solid #eadfc4; border-radius:20px;
      box-shadow:0 6px 20px rgba(80,58,10,0.08);
      transition:transform .3s, box-shadow .3s, border-color .3s;
    }
    .award-card:hover { transform:translateY(-8px); box-shadow:0 22px 44px rgba(80,58,10,0.18); border-color:var(--gold); }
    .award-icon {
      width:68px; height:68px; margin:0 auto 18px; display:grid; place-items:center;
      border-radius:50%; font-size:1.6rem; color:var(--gold);
      background:var(--ink); border:1px solid var(--gold);
      box-shadow:0 0 0 6px var(--gold-soft);
    }
    .award-card h3 { font-size:1.2rem; color:var(--ink); margin-bottom:8px; }
    .award-card p { color:#6d604a; font-size:0.97rem; }

    /* ================= CTA ================= */
    .cta-section {
      position:relative; overflow:hidden; isolation:isolate;
      text-align:center; padding:80px 24px; color:var(--text);
      background:
        radial-gradient(700px 400px at 50% 0%, rgba(232,192,90,0.28), transparent 62%),
        linear-gradient(135deg, #0d0a07, #1a130a 60%, #0d0a07);
      border-top:1px solid rgba(232,192,90,0.25);
    }
    .cta-section::before {
      content:""; position:absolute; inset:0; z-index:-1;
      background:
        repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
        repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
      mask-image:radial-gradient(ellipse at 50% 50%, #000 0%, transparent 75%);
      -webkit-mask-image:radial-gradient(ellipse at 50% 50%, #000 0%, transparent 75%);
    }
    .cta-section h2 {
      font-size:clamp(1.9rem, 3.6vw, 2.8rem); margin-bottom:14px;
      background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
      -webkit-background-clip:text; background-clip:text; color:transparent;
    }
    .cta-section p { font-size:1.1rem; color:var(--muted); margin-bottom:30px; }
    .cta-button {
      display:inline-flex; align-items:center; gap:10px;
      padding:15px 32px; border-radius:14px;
      background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
      color:#1a1206; font-weight:600; font-size:1.02rem; letter-spacing:0.02em;
      box-shadow:0 10px 26px rgba(185,138,30,0.38);
      transition:transform .2s, box-shadow .2s;
    }
    .cta-button i { transition:transform .25s; }
    .cta-button:hover { transform:translateY(-3px); box-shadow:0 16px 34px rgba(185,138,30,0.5); }
    .cta-button:hover i { transform:translateX(5px); }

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
      .footpanel2 { grid-template-columns:1fr; text-align:center; }
      .footpanel2 ul a:hover { transform:none; }
    }
    @media (max-width: 768px) {
      .timeline::before { left:14px; transform:none; }
      .timeline-item,
      .timeline-item:nth-child(odd),
      .timeline-item:nth-child(even) {
        width:100%; left:0; text-align:left; padding:10px 0 30px 44px;
      }
      .timeline-item:nth-child(odd)::after,
      .timeline-item:nth-child(even)::after { left:8px; right:auto; }
      .timeline-content { display:block; max-width:none; }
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
        <a href="collection.php">Collection</a>
        <a href="About.php" class="active">About</a>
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

  <!-- Hero -->
  <section class="hero">
    <h2>About us</h2>
    <p>Discover timeless elegance and craftsmanship with Shahji Jewellers. From dazzling gold to brilliant diamond collections, we celebrate every occasion with luxurious designs.</p>
  </section>

  <!-- Timeline / History -->
  <section class="timeline-section">
    <div class="section-head">
      <h2>Our Journey</h2>
      <span class="bar"></span>
    </div>

    <div class="timeline">
      <div class="timeline-item">
        <div class="timeline-year">1995</div>
        <div class="timeline-content">
          <h3>Founded</h3>
          <p>Shahji Jewellers was established to craft timeless jewellery.</p>
        </div>
      </div>
      <div class="timeline-item">
        <div class="timeline-year">2005</div>
        <div class="timeline-content">
          <h3>First Flagship Store</h3>
          <p>Opened our first store in Ahmedabad to bring luxury closer to customers.</p>
        </div>
      </div>
      <div class="timeline-item">
        <div class="timeline-year">2015</div>
        <div class="timeline-content">
          <h3>Diamond Collection Launch</h3>
          <p>Introduced our exclusive diamond collection.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Awards & Recognition -->
  <section class="awards-section">
    <div class="section-head">
      <h2>Awards & Recognition</h2>
      <span class="bar"></span>
    </div>

    <div class="awards-cards">
      <div class="award-card">
        <div class="award-icon"><i class="fa-solid fa-trophy"></i></div>
        <h3>Best Jeweller 2020</h3>
        <p>Awarded by National Jewellery Association.</p>
      </div>
      <div class="award-card">
        <div class="award-icon"><i class="fa-solid fa-medal"></i></div>
        <h3>Featured in Vogue</h3>
        <p>Recognized for excellence in luxury jewellery.</p>
      </div>
      <div class="award-card">
        <div class="award-icon"><i class="fa-solid fa-certificate"></i></div>
        <h3>ISO Certified</h3>
        <p>Quality & Craftsmanship Certified 2022.</p>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta-section">
    <h2>Explore Our Exclusive Collection</h2>
    <p>Discover timeless jewellery that celebrates every occasion.</p>
    <a href="collection.php" class="cta-button">Visit Store <i class="fa-solid fa-arrow-right"></i></a>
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

    // Update cart count from server session
    function updateCartCount(){
      fetch('cart_count.php').then(r => r.json()).then(js => {
        document.getElementById('cartCount').textContent = js.count || 0;
      }).catch(err => { console.error('Failed to fetch cart count', err); });
    }

    // Navbar Cart → redirect to cart page
    const cartBtn = document.getElementById('navCart');
    cartBtn.addEventListener('click', () => { window.location.href = 'c.php'; });
    cartBtn.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.location.href = 'c.php'; }
    });

    // Initialize cart count on load
    updateCartCount();
  </script>

</body>
</html>