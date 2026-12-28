<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mail_service.php';

$conn = get_db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isJson = is_ajax() || (($_POST['format'] ?? '') === 'json');
    if (!verify_csrf()) {
        if ($isJson) json_response(['ok' => false, 'error' => 'Security token expired. Please refresh and try again.'], 419);
        die('Invalid security token.');
    }

    $name    = trim((string)($_POST['name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || strlen($name) < 2) {
        $err = 'Please enter your name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Please enter a valid email address.';
    } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $err = 'Please enter a valid phone number.';
    } elseif (strlen($message) < 5) {
        $err = 'Please enter a message (at least 5 characters).';
    } else {
        $err = '';
    }

    if ($err !== '') {
        if ($isJson) json_response(['ok' => false, 'error' => $err], 422);
        echo $err;
        exit;
    }

    $uid = $user ? (int)$user['id'] : null;
    $stmt = $conn->prepare("INSERT INTO contact_enquiries (user_id, name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, ?, 'new')");
    $stmt->bind_param('isssss', $uid, $name, $email, $phone, $subject, $message);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        send_enquiry_emails($name, $email, $phone, $subject, $message);
        if ($isJson) json_response(['ok' => true, 'message' => 'Thank you for contacting us! Our team will reply soon.']);
        echo 'success';
    } else {
        if ($isJson) json_response(['ok' => false, 'error' => 'Could not save your enquiry. Please try again.'], 500);
        echo 'error';
    }
    exit;
}

$pageTitle = 'Contact Us - Shahji Jewellers';
$activeNav = 'contact';
$extraHead = <<<'CSS'
<style>
  .contact-grid {
    max-width:1120px; margin:-56px auto 80px; padding:0 24px; position:relative; z-index:5;
    display:grid; grid-template-columns:0.85fr 1.15fr; gap:26px; align-items:start;
  }
  .info-row { display:flex; align-items:center; gap:14px; padding:14px 0; border-top:1px solid rgba(232,192,90,0.16); }
  .info-row:first-of-type { border-top:none; }
  .info-row i {
    flex:none; width:44px; height:44px; display:grid; place-items:center; border-radius:50%;
    border:1px solid rgba(232,192,90,0.5); color:var(--gold);
  }
  .info-row a:hover { color:var(--gold); }
  @media (max-width: 860px) {
    .contact-grid { grid-template-columns:1fr; margin-top:-36px; }
  }
</style>
CSS;
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-head" style="padding-bottom:96px;">
  <h1>Contact Us</h1>
  <p>We’d love to hear from you! Send an enquiry about orders, jewellery designs, or showroom visits.</p>
</section>

<section class="contact-grid">
  <aside class="dark-panel">
    <h3 style="color:var(--gold); font-size:1.5rem;">Visit or call us</h3>
    <p style="color:var(--muted); margin:6px 0 22px;">Our team is happy to help with orders, custom designs, and appointments.</p>

    <div class="info-row"><i class="fa-solid fa-phone"></i><span><a href="tel:+919328266548">+91 9328266548</a></span></div>
    <div class="info-row"><i class="fa-solid fa-envelope"></i><span><a href="mailto:info@shahji.com">info@shahji.com</a></span></div>
    <div class="info-row"><i class="fa-solid fa-location-dot"></i><span>Ahmedabad, Gujarat, India</span></div>
    <div class="info-row"><i class="fa-solid fa-clock"></i><span>Mon–Sun: 9:30 AM – 6:30 PM</span></div>
  </aside>

  <div class="card-surface">
    <h2 style="font-size:1.75rem; color:var(--ink);">Get in Touch</h2>
    <p style="color:#6d604a; margin:4px 0 22px;">Fill out the form below and we will respond as soon as we can.</p>

    <div id="contactMsg" style="display:none;"></div>

    <form id="contactForm" method="POST" action="contact.php">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="format" value="json">
      <div class="form-grid">
        <div class="form-group">
          <label for="cName">Your Name *</label>
          <input id="cName" type="text" name="name" class="form-control" value="<?php echo e($user['full_name'] ?? $user['username'] ?? ''); ?>" placeholder="Full name" required>
        </div>
        <div class="form-group">
          <label for="cPhone">Phone Number *</label>
          <input id="cPhone" type="tel" name="phone" class="form-control" value="<?php echo e($user['phone'] ?? ''); ?>" placeholder="+91 ..." required>
        </div>
      </div>
      <div class="form-group">
        <label for="cEmail">Email Address *</label>
        <input id="cEmail" type="email" name="email" class="form-control" value="<?php echo e($user['email'] ?? ''); ?>" placeholder="you@example.com" required>
      </div>
      <div class="form-group">
        <label for="cSubject">Subject</label>
        <input id="cSubject" type="text" name="subject" class="form-control" placeholder="Order enquiry, sizing, custom design...">
      </div>
      <div class="form-group">
        <label for="cMsg">Message *</label>
        <textarea id="cMsg" name="message" class="form-control" placeholder="How can we help you?" required></textarea>
      </div>
      <button type="submit" id="sendBtn" class="btn btn-gold btn-block">Send Enquiry</button>
    </form>
  </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
document.getElementById('contactForm').addEventListener('submit', function(e){
  e.preventDefault();
  const btn = document.getElementById('sendBtn');
  const box = document.getElementById('contactMsg');
  btn.disabled = true;
  btn.textContent = 'Sending...';
  box.style.display = 'none';

  fetch('contact.php', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    body: new FormData(this)
  })
  .then(r => r.json())
  .then(data => {
    btn.disabled = false;
    btn.textContent = 'Send Enquiry';
    box.style.display = 'flex';
    box.className = 'alert ' + (data.ok ? 'alert-ok' : 'alert-error');
    box.textContent = data.ok ? data.message : (data.error || 'Failed to send message.');
    if (data.ok) this.reset();
  })
  .catch(() => {
    btn.disabled = false;
    btn.textContent = 'Send Enquiry';
    box.style.display = 'flex';
    box.className = 'alert alert-error';
    box.textContent = 'Network error. Please try again.';
  });
});
</script>
JS;
require_once __DIR__ . '/../includes/footer.php';
?>
