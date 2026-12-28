<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (is_user_logged_in()) {
    redirect('profile.php');
}
$csrf = csrf_token();
$authFlash = flash('auth');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?php echo e($csrf); ?>">
<title>Shahji Jewellers - Login &amp; Signup</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"/>
<style>
:root {
  --gold: #e8c05a;
  --gold-deep: #b98a1e;
  --gold-soft: rgba(232,192,90,0.18);
  --ink: #0d0a07;
  --ink-2: #16110b;
  --text: #f6efe0;
  --muted: #b4a98f;
  --danger: #ff7b6b;
  --ok: #8fd18f;
}
* { margin:0; padding:0; box-sizing:border-box; }
html, body { height:100%; }
body { font-family:'Jost', sans-serif; background:var(--ink); color:var(--text); overflow-x:hidden; }
.slider { position:fixed; inset:0; overflow:hidden; z-index:0; }
.slide { position:absolute; inset:0; opacity:0; transition:opacity 1.6s ease-in-out; }
.slide.active { opacity:1; }
.slide::before {
  content:""; position:absolute; inset:0;
  background:repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
             repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
  mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
  -webkit-mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
}
.scene-1 { background:radial-gradient(900px 600px at 18% 20%, rgba(232,192,90,0.28), transparent 60%), radial-gradient(700px 500px at 85% 90%, rgba(185,138,30,0.18), transparent 60%), linear-gradient(135deg, #0d0a07 0%, #1a130a 60%, #0d0a07 100%); }
.scene-2 { background:radial-gradient(800px 600px at 82% 78%, rgba(240,170,60,0.30), transparent 60%), radial-gradient(600px 500px at 10% 10%, rgba(232,192,90,0.14), transparent 60%), linear-gradient(160deg, #120c06 0%, #21160a 55%, #0d0a07 100%); }
.scene-3 { background:radial-gradient(700px 500px at 50% 45%, rgba(232,192,90,0.22), transparent 62%), radial-gradient(900px 700px at 100% 0%, rgba(120,24,40,0.45), transparent 60%), linear-gradient(145deg, #0d0a07 0%, #190b0d 55%, #0d0a07 100%); }
.sparkles { position:absolute; inset:0; pointer-events:none; }
.sparkle { position:absolute; width:6px; height:6px; background:var(--gold); transform:rotate(45deg); opacity:0; box-shadow:0 0 12px 2px rgba(232,192,90,0.7); animation:twinkle 5s ease-in-out infinite; }
@keyframes twinkle { 0%,100% { opacity:0; transform:rotate(45deg) scale(0.4); } 50% { opacity:0.9; transform:rotate(45deg) scale(1); } }
.slider-nav { position:fixed; bottom:24px; left:50%; transform:translateX(-50%); display:flex; gap:10px; z-index:3; }
.slider-nav button { width:10px; height:10px; border-radius:50%; border:1px solid var(--gold); background:transparent; cursor:pointer; transition:all .35s ease; }
.slider-nav button.active { width:28px; border-radius:10px; background:var(--gold); }

.page {
  position:relative; z-index:2; min-height:100vh;
  display:grid; grid-template-columns:1.1fr 0.9fr; align-items:center; gap:48px;
  max-width:1180px; margin:0 auto; padding:48px 32px 72px;
}
.brand h1 {
  font-family:'Playfair Display', serif; font-weight:700; font-size:clamp(2.6rem, 5vw, 4.4rem); line-height:1.08;
  background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
  -webkit-background-clip:text; background-clip:text; color:transparent;
}
.brand .mark { display:inline-flex; align-items:center; gap:12px; margin-bottom:26px; color:var(--gold); font-family:'Playfair Display', serif; font-size:1.1rem; text-decoration:none; }
.brand .mark i { width:42px; height:42px; display:grid; place-items:center; border:1px solid var(--gold); border-radius:50%; font-size:1rem; }
.brand p { margin-top:22px; max-width:440px; font-size:1.1rem; line-height:1.7; color:var(--muted); }
.brand .tagline { margin-top:34px; display:flex; gap:28px; flex-wrap:wrap; font-family:'Playfair Display', serif; font-style:italic; color:var(--gold); font-size:1.05rem; }
.brand .back-store { display:inline-flex; align-items:center; gap:8px; margin-top:28px; color:var(--gold); text-decoration:none; font-size:0.95rem; border-bottom:1px solid rgba(232,192,90,0.4); padding-bottom:2px; }

.card-wrap { display:flex; justify-content:center; }
.container {
  width:100%; max-width:420px; padding:34px 32px 30px; border-radius:24px;
  background:linear-gradient(160deg, rgba(34,26,14,0.86), rgba(14,10,6,0.92));
  backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px);
  border:1px solid rgba(232,192,90,0.28);
  box-shadow:0 30px 70px rgba(0,0,0,0.55); position:relative;
}
.container::before { content:""; position:absolute; top:0; left:12%; right:12%; height:2px; background:linear-gradient(90deg, transparent, var(--gold), transparent); }

.tabs { display:grid; grid-template-columns:1fr 1fr; padding:4px; margin-bottom:24px; background:rgba(255,255,255,0.05); border-radius:999px; position:relative; }
.tabs::after { content:""; position:absolute; top:4px; bottom:4px; left:4px; width:calc(50% - 4px); border-radius:999px; background:linear-gradient(135deg, #f3d57a, var(--gold-deep)); transition:transform .35s cubic-bezier(.4,.1,.2,1); }
.tabs.signup::after { transform:translateX(100%); }
.tabs button { position:relative; z-index:1; background:none; border:none; padding:10px 0; font:500 0.95rem 'Jost', sans-serif; color:var(--muted); cursor:pointer; }
.tabs button.on { color:#1a1206; }

h2 { font-family:'Playfair Display', serif; font-weight:600; font-size:1.7rem; color:var(--text); margin-bottom:6px; }
.sub { color:var(--muted); font-size:0.95rem; margin-bottom:20px; }
.field { position:relative; margin-bottom:13px; }
.field > i.lead { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:var(--gold-deep); font-size:0.92rem; pointer-events:none; }
input {
  width:100%; padding:13px 44px; border-radius:14px; border:1px solid rgba(255,255,255,0.12);
  background:rgba(255,255,255,0.05); color:var(--text); font:400 0.98rem 'Jost', sans-serif;
  transition:border-color .25s, box-shadow .25s;
}
input::placeholder { color:#8d836d; }
input:focus { outline:none; border-color:var(--gold); background:rgba(255,255,255,0.08); box-shadow:0 0 0 4px var(--gold-soft); }
.toggle-pass i.eye { position:absolute; right:14px; top:50%; transform:translateY(-50%); cursor:pointer; color:var(--muted); padding:6px; }
.toggle-pass i.eye:hover { color:var(--gold); }

button.primary {
  width:100%; padding:14px; margin-top:8px; border-radius:14px; border:none; cursor:pointer;
  background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
  color:#1a1206; font:600 1.02rem 'Jost', sans-serif;
  box-shadow:0 10px 24px rgba(185,138,30,0.35); transition:transform .2s;
}
button.primary:hover { transform:translateY(-2px); }
button.primary:disabled { opacity:.7; cursor:wait; transform:none; }

.msg { display:none; margin-top:14px; padding:10px 14px; border-radius:12px; font-size:0.9rem; line-height:1.4; }
.msg.show { display:block; }
.msg.error { color:var(--danger); background:rgba(255,123,107,0.1); border:1px solid rgba(255,123,107,0.3); }
.msg.ok { color:var(--ok); background:rgba(143,209,143,0.1); border:1px solid rgba(143,209,143,0.3); }
.switch { margin-top:18px; text-align:center; font-size:0.93rem; color:var(--muted); }
.switch a { color:var(--gold); cursor:pointer; font-weight:500; }
.hidden { display:none; }

@media (max-width: 900px) {
  .page { grid-template-columns:1fr; gap:28px; padding:34px 20px 80px; }
  .brand { text-align:center; }
  .brand p { margin-left:auto; margin-right:auto; }
  .brand .tagline { justify-content:center; }
}
@media (max-width: 480px) { .container { padding:26px 20px 24px; } }
</style>
</head>
<body>

<div class="slider" id="slider">
  <div class="slide scene-1 active"></div>
  <div class="slide scene-2"></div>
  <div class="slide scene-3"></div>
  <div class="sparkles" id="sparkles"></div>
</div>
<div class="slider-nav" id="sliderNav" aria-label="Background scenes"></div>

<main class="page">
  <section class="brand">
    <a href="index.php" class="mark"><i class="fa-solid fa-gem"></i> Shahji Jewellers</a>
    <h1>Jewellery that stays in the family.</h1>
    <p>Sign in to manage your orders, saved wishlist, and shipping addresses, or create an account in under a minute.</p>
    <div class="tagline">
      <span><i class="fa-regular fa-gem"></i> Certified diamonds</span>
      <span><i class="fa-solid fa-certificate"></i> BIS hallmarked gold</span>
    </div>
    <a href="index.php" class="back-store"><i class="fa-solid fa-arrow-left"></i> Continue browsing store</a>
  </section>

  <section class="card-wrap">
    <div class="container">
      <div class="tabs" id="tabs">
        <button type="button" id="tabLogin" class="on" onclick="showLogin()">Login</button>
        <button type="button" id="tabSignup" onclick="showSignup()">Sign up</button>
      </div>

      <!-- Login Form -->
      <form id="loginForm" onsubmit="event.preventDefault(); login();" novalidate>
        <h2>Welcome back</h2>
        <p class="sub">Enter your username or email to continue.</p>
        <?php if ($authFlash): ?>
          <div class="msg show <?php echo $authFlash['type'] === 'ok' ? 'ok' : 'error'; ?>"><?php echo e($authFlash['message']); ?></div>
        <?php endif; ?>
        <div class="field">
          <i class="fa-regular fa-user lead"></i>
          <input type="text" id="loginUsername" placeholder="Username or Email" autocomplete="username" required>
        </div>
        <div class="field toggle-pass">
          <i class="fa-solid fa-lock lead"></i>
          <input type="password" id="loginPassword" placeholder="Password" autocomplete="current-password" required>
          <i class="fa-solid fa-eye eye" id="toggleLoginPass" role="button" aria-label="Show password"></i>
        </div>
        <button type="submit" class="primary" id="loginBtn">Login</button>
        <div id="loginMsg" class="msg" role="alert"></div>
        <p class="switch">New here? <a onclick="showSignup()">Create an account</a></p>
      </form>

      <!-- Signup Form -->
      <form id="signupForm" class="hidden" onsubmit="event.preventDefault(); signup();" novalidate>
        <h2>Create your account</h2>
        <p class="sub">It takes less than a minute.</p>
        <div class="field">
          <i class="fa-regular fa-id-card lead"></i>
          <input type="text" id="signupFullName" placeholder="Full Name" autocomplete="name" required>
        </div>
        <div class="field">
          <i class="fa-regular fa-user lead"></i>
          <input type="text" id="signupUsername" placeholder="Username (e.g. aarav_shah)" autocomplete="username" required>
        </div>
        <div class="field">
          <i class="fa-regular fa-envelope lead"></i>
          <input type="email" id="signupEmail" placeholder="Email address" autocomplete="email" required>
        </div>
        <div class="field">
          <i class="fa-solid fa-phone lead"></i>
          <input type="tel" id="signupPhone" placeholder="Phone number (optional)" autocomplete="tel">
        </div>
        <div class="field toggle-pass">
          <i class="fa-solid fa-lock lead"></i>
          <input type="password" id="signupPassword" placeholder="Password (min. 8 characters)" autocomplete="new-password" required>
          <i class="fa-solid fa-eye eye" id="toggleSignupPass" role="button" aria-label="Show password"></i>
        </div>
        <button type="submit" class="primary" id="signupBtn">Create account</button>
        <div id="signupMsg" class="msg" role="alert"></div>
        <p class="switch">Already have an account? <a onclick="showLogin()">Login</a></p>
      </form>
    </div>
  </section>
</main>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

// Slider
const slides = document.querySelectorAll('.slide');
const nav = document.getElementById('sliderNav');
let current = 0, timer;
slides.forEach((_, i) => {
  const dot = document.createElement('button');
  dot.type = 'button';
  dot.setAttribute('aria-label', 'Scene ' + (i + 1));
  if (i === 0) dot.classList.add('active');
  dot.addEventListener('click', () => { showSlide(i); restartTimer(); });
  nav.appendChild(dot);
});
const dots = nav.querySelectorAll('button');
function showSlide(index) {
  slides.forEach(s => s.classList.remove('active'));
  dots.forEach(d => d.classList.remove('active'));
  slides[index].classList.add('active');
  dots[index].classList.add('active');
  current = index;
}
function restartTimer() { clearInterval(timer); timer = setInterval(() => showSlide((current + 1) % slides.length), 5000); }
restartTimer();

// Sparkles
const sparkleBox = document.getElementById('sparkles');
for (let i = 0; i < 20; i++) {
  const s = document.createElement('span');
  s.className = 'sparkle';
  s.style.left = Math.random() * 100 + '%';
  s.style.top = Math.random() * 100 + '%';
  s.style.animationDelay = (Math.random() * 5) + 's';
  s.style.animationDuration = (3.5 + Math.random() * 4) + 's';
  const size = 3 + Math.random() * 5;
  s.style.width = s.style.height = size + 'px';
  sparkleBox.appendChild(s);
}

// Toggle password
function togglePass(inId, iconId) {
  const input = document.getElementById(inId);
  const icon = document.getElementById(iconId);
  icon.onclick = () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !show);
    icon.classList.toggle('fa-eye-slash', show);
  };
}
togglePass('loginPassword', 'toggleLoginPass');
togglePass('signupPassword', 'toggleSignupPass');

function setMsg(id, text, type) {
  const el = document.getElementById(id);
  if (!text) { el.className = 'msg'; el.textContent = ''; return; }
  el.textContent = text;
  el.className = 'msg show ' + type;
}
function showSignup() {
  document.getElementById('loginForm').classList.add('hidden');
  document.getElementById('signupForm').classList.remove('hidden');
  document.getElementById('tabs').classList.add('signup');
  document.getElementById('tabSignup').classList.add('on');
  document.getElementById('tabLogin').classList.remove('on');
  setMsg('loginMsg', '');
}
function showLogin() {
  document.getElementById('signupForm').classList.add('hidden');
  document.getElementById('loginForm').classList.remove('hidden');
  document.getElementById('tabs').classList.remove('signup');
  document.getElementById('tabLogin').classList.add('on');
  document.getElementById('tabSignup').classList.remove('on');
  setMsg('signupMsg', '');
}

function signup() {
  const fd = new FormData();
  fd.append('_csrf_token', CSRF);
  fd.append('format', 'json');
  fd.append('full_name', document.getElementById('signupFullName').value.trim());
  fd.append('username', document.getElementById('signupUsername').value.trim());
  fd.append('email', document.getElementById('signupEmail').value.trim());
  fd.append('phone', document.getElementById('signupPhone').value.trim());
  fd.append('password', document.getElementById('signupPassword').value);

  const btn = document.getElementById('signupBtn');
  setMsg('signupMsg', '');
  btn.disabled = true; btn.textContent = 'Creating...';

  fetch('signup.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
    .then(r => r.json())
    .then(data => {
      btn.disabled = false; btn.textContent = 'Create account';
      if (data.ok) {
        showLogin();
        document.getElementById('loginUsername').value = fd.get('email');
        setMsg('loginMsg', data.message || 'Account created. You can log in now.', 'ok');
      } else {
        setMsg('signupMsg', data.error || 'Could not create account.', 'error');
      }
    })
    .catch(() => {
      btn.disabled = false; btn.textContent = 'Create account';
      setMsg('signupMsg', 'Network error. Please try again.', 'error');
    });
}

function login() {
  const fd = new FormData();
  fd.append('_csrf_token', CSRF);
  fd.append('format', 'json');
  fd.append('username', document.getElementById('loginUsername').value.trim());
  fd.append('password', document.getElementById('loginPassword').value);

  const btn = document.getElementById('loginBtn');
  setMsg('loginMsg', '');
  btn.disabled = true; btn.textContent = 'Please wait...';

  fetch('login.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        setMsg('loginMsg', 'Login successful. Redirecting...', 'ok');
        window.location.href = data.redirect || 'index.php';
      } else {
        btn.disabled = false; btn.textContent = 'Login';
        setMsg('loginMsg', data.error || 'Invalid credentials.', 'error');
      }
    })
    .catch(() => {
      btn.disabled = false; btn.textContent = 'Login';
      setMsg('loginMsg', 'Network error. Please try again.', 'error');
    });
}
if (location.hash === '#signup') showSignup();
</script>
</body>
</html>
