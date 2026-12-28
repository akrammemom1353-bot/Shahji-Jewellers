<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Shahji Jewellers - About Us';
$activeNav = 'about';
$extraHead = <<<'CSS'
<style>
  .timeline-section { max-width:1100px; margin:0 auto; padding:74px 24px 36px; }
  .timeline { position:relative; padding:10px 0; }
  .timeline::before {
    content:''; position:absolute; top:0; bottom:0; left:50%; transform:translateX(-50%); width:2px;
    background:linear-gradient(to bottom, transparent, var(--gold-deep) 12%, var(--gold) 50%, var(--gold-deep) 88%, transparent);
  }
  .timeline-item { position:relative; width:50%; padding:14px 48px 34px; }
  .timeline-item:nth-child(odd)  { left:0; text-align:right; }
  .timeline-item:nth-child(even) { left:50%; text-align:left; }
  .timeline-item::after {
    content:''; position:absolute; top:30px; width:14px; height:14px;
    background:var(--gold); transform:rotate(45deg);
    box-shadow:0 0 0 5px var(--paper), 0 0 0 6px var(--gold-deep);
  }
  .timeline-item:nth-child(odd)::after  { right:-7px; }
  .timeline-item:nth-child(even)::after { left:-7px; }
  .timeline-year { font-family:'Playfair Display', serif; font-size:2.1rem; font-weight:700; color:var(--gold-deep); margin-bottom:12px; }
  .timeline-content {
    display:inline-block; max-width:380px; text-align:left;
    background:#fff; border:1px solid var(--border); border-radius:18px; padding:20px 22px;
    box-shadow:0 6px 20px rgba(80,58,10,0.08);
  }
  .timeline-content h3 { font-size:1.2rem; color:var(--ink); margin-bottom:6px; }
  .timeline-content p { color:#6d604a; font-size:0.96rem; }

  .pillars-section { max-width:1100px; margin:0 auto; padding:44px 24px 80px; }
  .pillars-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:24px; }
  .pillar-card {
    text-align:center; padding:32px 24px; background:#fff; border:1px solid var(--border); border-radius:20px;
    box-shadow:0 6px 20px rgba(80,58,10,0.08);
  }
  .pillar-icon {
    width:64px; height:64px; margin:0 auto 16px; display:grid; place-items:center;
    border-radius:50%; font-size:1.5rem; color:var(--gold);
    background:var(--ink); border:1px solid var(--gold); box-shadow:0 0 0 6px var(--gold-soft);
  }
  .pillar-card h3 { font-size:1.18rem; color:var(--ink); margin-bottom:8px; }
  .pillar-card p { color:#6d604a; font-size:0.96rem; }

  .cta-section {
    text-align:center; padding:72px 24px; color:var(--text);
    background:radial-gradient(700px 400px at 50% 0%, rgba(232,192,90,0.28), transparent 62%), linear-gradient(135deg, #0d0a07, #1a130a 60%, #0d0a07);
    border-top:1px solid rgba(232,192,90,0.25);
  }
  .cta-section h2 {
    font-size:clamp(1.8rem, 3.4vw, 2.6rem); margin-bottom:12px;
    background:linear-gradient(120deg, #fff1c9, var(--gold), var(--gold-deep));
    -webkit-background-clip:text; background-clip:text; color:transparent;
  }
  .cta-section p { color:var(--muted); margin-bottom:26px; }

  @media (max-width: 768px) {
    .timeline::before { left:14px; transform:none; }
    .timeline-item, .timeline-item:nth-child(odd), .timeline-item:nth-child(even) {
      width:100%; left:0; text-align:left; padding:10px 0 30px 44px;
    }
    .timeline-item:nth-child(odd)::after, .timeline-item:nth-child(even)::after { left:8px; right:auto; }
    .timeline-content { display:block; max-width:none; }
  }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
  <h1>About Us</h1>
  <p>Discover timeless elegance and craftsmanship with Shahji Jewellers. From dazzling gold to brilliant diamond collections, we celebrate every occasion with refined designs.</p>
</section>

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
        <p>Opened our store in Ahmedabad to bring fine jewellery closer to families.</p>
      </div>
    </div>
    <div class="timeline-item">
      <div class="timeline-year">2015</div>
      <div class="timeline-content">
        <h3>Diamond Collection Launch</h3>
        <p>Introduced our curated diamond jewellery collection alongside traditional gold.</p>
      </div>
    </div>
  </div>
</section>

<section class="pillars-section">
  <div class="section-head">
    <h2>What We Stand For</h2>
    <span class="bar"></span>
  </div>
  <div class="pillars-grid">
    <div class="pillar-card">
      <div class="pillar-icon"><i class="fa-solid fa-certificate"></i></div>
      <h3>Hallmarked Gold</h3>
      <p>Focus on purity and transparent pricing across our gold ornaments.</p>
    </div>
    <div class="pillar-card">
      <div class="pillar-icon"><i class="fa-regular fa-gem"></i></div>
      <h3>Certified Diamonds</h3>
      <p>Carefully selected diamond jewellery designed for lasting brilliance.</p>
    </div>
    <div class="pillar-card">
      <div class="pillar-icon"><i class="fa-solid fa-pen-ruler"></i></div>
      <h3>Custom Consultation</h3>
      <p>Visit our store by appointment for bridal sets and custom designs.</p>
    </div>
  </div>
</section>

<section class="cta-section">
  <h2>Explore Our Exclusive Collection</h2>
  <p>Discover timeless jewellery that celebrates every occasion.</p>
  <a href="collection.php" class="btn btn-gold">Visit Collection <i class="fa-solid fa-arrow-right"></i></a>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
