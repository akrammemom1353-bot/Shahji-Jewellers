<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$user = current_user();
$pageTitle = 'Book Appointment - Shahji Jewellers';
$activeNav = 'appointment';
$extraHead = <<<'CSS'
<style>
  .booking-grid {
    max-width:1120px; margin:-56px auto 80px; padding:0 24px; position:relative; z-index:5;
    display:grid; grid-template-columns:1.15fr 0.85fr; gap:26px; align-items:start;
  }
  .info-row { display:flex; align-items:center; gap:14px; padding:13px 0; border-top:1px solid rgba(232,192,90,0.16); }
  .info-row:first-of-type { border-top:none; }
  .info-row i {
    flex:none; width:44px; height:44px; display:grid; place-items:center; border-radius:50%;
    border:1px solid rgba(232,192,90,0.5); color:var(--gold);
  }
  @media (max-width: 860px) {
    .booking-grid { grid-template-columns:1fr; margin-top:-36px; }
  }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head" style="padding-bottom:96px;">
  <h1>Book an Appointment</h1>
  <p>Pick a service, a date, and a time to visit our Ahmedabad showroom.</p>
</section>

<section class="booking-grid">
  <div class="card-surface">
    <h2 style="font-size:1.75rem; color:var(--ink);">Your details</h2>
    <p style="color:#6d604a; margin:4px 0 22px;">Fill in the form to confirm your visit.</p>

    <div id="apptMsg" style="display:none;"></div>

    <form id="appointmentForm" method="POST" action="save_appointment.php">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="format" value="json">
      <div class="form-grid">
        <div class="form-group">
          <label for="aName">Name *</label>
          <input id="aName" type="text" name="name" class="form-control" value="<?php echo e($user['full_name'] ?? $user['username'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
          <label for="aPhone">Phone *</label>
          <input id="aPhone" type="tel" name="phone" class="form-control" value="<?php echo e($user['phone'] ?? ''); ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label for="aEmail">Email *</label>
        <input id="aEmail" type="email" name="email" class="form-control" value="<?php echo e($user['email'] ?? ''); ?>" required>
      </div>
      <div class="form-grid">
        <div class="form-group">
          <label for="aDate">Preferred Date *</label>
          <input id="aDate" type="date" name="date" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="aTime">Preferred Time *</label>
          <input id="aTime" type="time" name="time" class="form-control" min="09:30" max="18:30" required>
        </div>
      </div>
      <p style="font-size:0.84rem; color:#8a7c60; margin:-6px 0 14px;">Store hours: Mon–Sun, 9:30 AM – 6:30 PM</p>
      <div class="form-group">
        <label for="aService">Service *</label>
        <select id="aService" name="service" class="form-control" required>
          <option value="">Select a service</option>
          <option value="Gold Jewellery Consultation">Gold Jewellery Consultation</option>
          <option value="Diamond Custom Design">Diamond Custom Design</option>
          <option value="Bridal Jewellery Styling">Bridal Jewellery Styling</option>
          <option value="Silver Ornament Inquiry">Silver Ornament Inquiry</option>
        </select>
      </div>
      <button type="submit" id="bookBtn" class="btn btn-gold btn-block">Confirm Appointment</button>
    </form>
  </div>

  <aside class="dark-panel">
    <h3 style="color:var(--gold); font-size:1.4rem;">Visit us</h3>
    <p style="color:var(--muted); margin:6px 0 18px;">Our showroom is open every day.</p>
    <div class="info-row"><i class="fa-solid fa-location-dot"></i><span>Ahmedabad, Gujarat, India</span></div>
    <div class="info-row"><i class="fa-solid fa-clock"></i><span>Mon–Sun: 9:30 AM – 6:30 PM</span></div>
    <div class="info-row"><i class="fa-solid fa-phone"></i><span><a href="tel:+919328266548">+91 9328266548</a></span></div>
    <h3 style="color:var(--gold); font-size:1.3rem; margin-top:24px;">Services</h3>
    <div class="info-row"><i class="fa-solid fa-coins"></i><span>Gold Jewellery Consultation</span></div>
    <div class="info-row"><i class="fa-regular fa-gem"></i><span>Diamond Custom Design</span></div>
    <div class="info-row"><i class="fa-solid fa-ring"></i><span>Silver Ornament Inquiry</span></div>
  </aside>
</section>

<?php
$extraScripts = <<<'JS'
<script>
(function(){
  const d = new Date();
  const pad = n => String(n).padStart(2, '0');
  document.getElementById('aDate').min = d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate());
})();

document.getElementById('appointmentForm').addEventListener('submit', function(e){
  e.preventDefault();
  const btn = document.getElementById('bookBtn');
  const box = document.getElementById('apptMsg');
  btn.disabled = true;
  btn.textContent = 'Booking...';
  box.style.display = 'none';

  fetch('save_appointment.php', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: new FormData(this)
  })
  .then(r => r.json())
  .then(data => {
    btn.disabled = false;
    btn.textContent = 'Confirm Appointment';
    box.style.display = 'flex';
    box.className = 'alert ' + (data.ok ? 'alert-ok' : 'alert-error');
    box.textContent = data.ok ? data.message : (data.error || 'Could not book appointment.');
    if (data.ok) this.reset();
  })
  .catch(() => {
    btn.disabled = false;
    btn.textContent = 'Confirm Appointment';
    box.style.display = 'flex';
    box.className = 'alert alert-error';
    box.textContent = 'Network error. Please try again.';
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/footer.php';
?>
