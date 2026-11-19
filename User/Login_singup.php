<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shahji Jewellers - Login & Signup</title>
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
body {
  font-family:'Jost', sans-serif;
  background:var(--ink);
  color:var(--text);
  overflow-x:hidden;
}

/* ============ BACKGROUND SCENES ============ */
.slider { position:fixed; inset:0; overflow:hidden; z-index:0; }
.slide {
  position:absolute; inset:0;
  opacity:0;
  transition:opacity 1.6s ease-in-out;
}
.slide.active { opacity:1; }

/* diamond lattice overlay shared by all scenes */
.slide::before {
  content:""; position:absolute; inset:0;
  background:
    repeating-linear-gradient(45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px),
    repeating-linear-gradient(-45deg, rgba(232,192,90,0.05) 0 1px, transparent 1px 46px);
  mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
  -webkit-mask-image:radial-gradient(ellipse at 30% 50%, #000 0%, transparent 75%);
}

/* Scene 1 - gold glow, top left */
.scene-1 {
  background:
    radial-gradient(900px 600px at 18% 20%, rgba(232,192,90,0.28), transparent 60%),
    radial-gradient(700px 500px at 85% 90%, rgba(185,138,30,0.18), transparent 60%),
    linear-gradient(135deg, #0d0a07 0%, #1a130a 60%, #0d0a07 100%);
}
/* Scene 2 - warm amber, bottom right */
.scene-2 {
  background:
    radial-gradient(800px 600px at 82% 78%, rgba(240,170,60,0.30), transparent 60%),
    radial-gradient(600px 500px at 10% 10%, rgba(232,192,90,0.14), transparent 60%),
    linear-gradient(160deg, #120c06 0%, #21160a 55%, #0d0a07 100%);
}
/* Scene 3 - deep maroon with gold centre light */
.scene-3 {
  background:
    radial-gradient(700px 500px at 50% 45%, rgba(232,192,90,0.22), transparent 62%),
    radial-gradient(900px 700px at 100% 0%, rgba(120,24,40,0.45), transparent 60%),
    radial-gradient(800px 600px at 0% 100%, rgba(90,16,32,0.40), transparent 60%),
    linear-gradient(145deg, #0d0a07 0%, #190b0d 55%, #0d0a07 100%);
}

/* twinkling sparkles */
.sparkles { position:absolute; inset:0; pointer-events:none; }
.sparkle {
  position:absolute; width:6px; height:6px;
  background:var(--gold);
  transform:rotate(45deg);
  opacity:0;
  box-shadow:0 0 12px 2px rgba(232,192,90,0.7);
  animation:twinkle 5s ease-in-out infinite;
}
@keyframes twinkle {
  0%,100% { opacity:0; transform:rotate(45deg) scale(0.4); }
  50%     { opacity:0.9; transform:rotate(45deg) scale(1); }
}

.slider-nav {
  position:fixed; bottom:24px; left:50%; transform:translateX(-50%);
  display:flex; gap:10px; z-index:3;
}
.slider-nav button {
  width:10px; height:10px; padding:0; margin:0;
  border-radius:50%; border:1px solid var(--gold);
  background:transparent; cursor:pointer;
  transition:all .35s ease;
}
.slider-nav button.active { width:28px; border-radius:10px; background:var(--gold); }

/* ============ LAYOUT ============ */
.page {
  position:relative; z-index:2;
  min-height:100vh;
  display:grid;
  grid-template-columns:1.1fr 0.9fr;
  align-items:center;
  gap:48px;
  max-width:1180px;
  margin:0 auto;
  padding:48px 32px 72px;
}

/* brand side */
.brand h1 {
  font-family:'Playfair Display', serif;
  font-weight:700;
  font-size:clamp(2.6rem, 5vw, 4.4rem);
  line-height:1.08;
  letter-spacing:-0.01em;
  background:linear-gradient(120deg, #fff1c9 0%, var(--gold) 45%, var(--gold-deep) 100%);
  -webkit-background-clip:text; background-clip:text;
  color:transparent;
}
.brand .mark {
  display:inline-flex; align-items:center; gap:12px;
  margin-bottom:26px;
  color:var(--gold);
  font-family:'Playfair Display', serif; font-size:1.1rem;
}
.brand .mark i {
  width:42px; height:42px; display:grid; place-items:center;
  border:1px solid var(--gold); border-radius:50%;
  font-size:1rem;
}
.brand p {
  margin-top:22px; max-width:440px;
  font-size:1.1rem; line-height:1.7; color:var(--muted);
}
.brand .tagline {
  margin-top:34px; display:flex; gap:28px; flex-wrap:wrap;
  font-family:'Playfair Display', serif; font-style:italic;
  color:var(--gold); font-size:1.05rem;
}
.brand .tagline span { display:flex; align-items:center; gap:8px; }

/* form card */
.card-wrap { display:flex; justify-content:center; }
.container {
  width:100%; max-width:410px;
  padding:34px 32px 30px;
  border-radius:24px;
  background:linear-gradient(160deg, rgba(34,26,14,0.82), rgba(14,10,6,0.88));
  backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px);
  border:1px solid rgba(232,192,90,0.28);
  box-shadow:0 30px 70px rgba(0,0,0,0.55), 0 0 0 1px rgba(255,255,255,0.03) inset, 0 0 60px rgba(232,192,90,0.08);
  position:relative;
}
.container::before {
  content:""; position:absolute; top:0; left:12%; right:12%; height:2px;
  background:linear-gradient(90deg, transparent, var(--gold), transparent);
}

/* tabs */
.tabs {
  display:grid; grid-template-columns:1fr 1fr;
  padding:4px; margin-bottom:26px;
  background:rgba(255,255,255,0.05);
  border-radius:999px;
  position:relative;
}
.tabs::after {
  content:""; position:absolute; top:4px; bottom:4px; left:4px;
  width:calc(50% - 4px);
  border-radius:999px;
  background:linear-gradient(135deg, #f3d57a, var(--gold-deep));
  transition:transform .35s cubic-bezier(.4,.1,.2,1);
}
.tabs.signup::after { transform:translateX(100%); }
.tabs button {
  position:relative; z-index:1;
  background:none; border:none; margin:0; padding:10px 0;
  font:500 0.95rem 'Jost', sans-serif; color:var(--muted);
  cursor:pointer; transition:color .3s; width:auto;
}
.tabs button.on { color:#1a1206; }

h2 {
  font-family:'Playfair Display', serif;
  font-weight:600; font-size:1.7rem;
  color:var(--text); margin-bottom:6px;
}
.sub { color:var(--muted); font-size:0.95rem; margin-bottom:22px; }

/* fields */
.field { position:relative; margin-bottom:14px; }
.field > i.lead {
  position:absolute; left:18px; top:50%; transform:translateY(-50%);
  color:var(--gold-deep); font-size:0.95rem; pointer-events:none;
  transition:color .25s;
}
input {
  width:100%; padding:14px 46px 14px 46px;
  border-radius:14px;
  border:1px solid rgba(255,255,255,0.12);
  background:rgba(255,255,255,0.05);
  color:var(--text);
  font:400 1rem 'Jost', sans-serif;
  transition:border-color .25s, box-shadow .25s, background .25s;
}
input::placeholder { color:#8d836d; }
input:focus {
  outline:none; border-color:var(--gold);
  background:rgba(255,255,255,0.08);
  box-shadow:0 0 0 4px var(--gold-soft);
}
.field:focus-within > i.lead { color:var(--gold); }
.toggle-pass i {
  position:absolute; right:16px; top:50%; transform:translateY(-50%);
  cursor:pointer; color:var(--muted); padding:6px; transition:color .2s;
}
.toggle-pass i:hover { color:var(--gold); }

button.primary {
  width:100%; padding:14px; margin-top:8px;
  border-radius:14px; border:none; cursor:pointer;
  background:linear-gradient(135deg, #f6dc8a 0%, var(--gold) 45%, var(--gold-deep) 100%);
  color:#1a1206; font:600 1.02rem 'Jost', sans-serif;
  letter-spacing:0.02em;
  box-shadow:0 10px 24px rgba(185,138,30,0.35);
  transition:transform .2s, box-shadow .2s, filter .2s;
}
button.primary:hover { transform:translateY(-2px); box-shadow:0 14px 30px rgba(185,138,30,0.5); filter:brightness(1.05); }
button.primary:active { transform:translateY(0); }
button.primary:disabled { opacity:.7; cursor:wait; transform:none; }

.msg {
  display:none; margin-top:14px; padding:10px 14px;
  border-radius:12px; font-size:0.9rem; line-height:1.4;
}
.msg.show { display:block; }
.msg.error { color:var(--danger); background:rgba(255,123,107,0.1); border:1px solid rgba(255,123,107,0.3); }
.msg.ok { color:var(--ok); background:rgba(143,209,143,0.1); border:1px solid rgba(143,209,143,0.3); }

.switch { margin-top:20px; text-align:center; font-size:0.93rem; color:var(--muted); }
.switch a { color:var(--gold); text-decoration:none; cursor:pointer; font-weight:500; border-bottom:1px solid transparent; transition:border-color .2s; }
.switch a:hover { border-bottom-color:var(--gold); }

.hidden { display:none; }

:focus-visible { outline:2px solid var(--gold); outline-offset:3px; }

/* ============ RESPONSIVE ============ */
@media (max-width: 900px) {
  .page { grid-template-columns:1fr; gap:30px; padding:36px 20px 80px; }
  .brand { text-align:center; }
  .brand p { margin-left:auto; margin-right:auto; }
  .brand .tagline { justify-content:center; }
}
@media (max-width: 480px) {
  .container { padding:28px 22px 24px; }
  .brand .tagline { display:none; }
}

@media (prefers-reduced-motion: reduce) {
  .slide { transition:none; }
  .sparkle { animation:none; opacity:.4; }
}
</style>
</head>
<body>

<!-- Animated background (no image needed) -->
<div class="slider" id="slider">
  <div class="slide scene-1 active"></div>
  <div class="slide scene-2"></div>
  <div class="slide scene-3"></div>
  <div class="sparkles" id="sparkles"></div>
</div>
<div class="slider-nav" id="sliderNav" aria-label="Background scenes"></div>

<main class="page">

  <!-- Brand side -->
  <section class="brand">
    <div class="mark"><i class="fa-solid fa-gem"></i> Shahji Jewellers</div>
    <h1>Jewellery that stays in the family.</h1>
    <p>Sign in to see your orders, saved designs and gold rates, or create an account to get started.</p>
    <div class="tagline">
      <span><i class="fa-regular fa-gem"></i> Certified diamonds</span>
      <span><i class="fa-solid fa-certificate"></i> BIS hallmarked gold</span>
    </div>
  </section>

  <!-- Forms -->
  <section class="card-wrap">
    <div class="container">

      <div class="tabs" id="tabs">
        <button type="button" id="tabLogin" class="on" onclick="showLogin()">Login</button>
        <button type="button" id="tabSignup" onclick="showSignup()">Sign up</button>
      </div>

      <!-- Login Form -->
      <form id="loginForm" onsubmit="event.preventDefault(); login();" novalidate>
        <h2>Welcome back</h2>
        <p class="sub">Enter your details to continue.</p>

        <div class="field">
          <i class="fa-regular fa-user lead"></i>
          <input type="text" id="loginUsername" placeholder="Username" autocomplete="username" required>
        </div>
        <div class="field toggle-pass">
          <i class="fa-solid fa-lock lead"></i>
          <input type="password" id="loginPassword" placeholder="Password" autocomplete="current-password" required>
          <i class="fa-solid fa-eye" id="toggleLoginPass" role="button" aria-label="Show password"></i>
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
          <i class="fa-regular fa-user lead"></i>
          <input type="text" id="signupUsername" placeholder="Username" autocomplete="username" required>
        </div>
        <div class="field">
          <i class="fa-regular fa-envelope lead"></i>
          <input type="email" id="signupEmail" placeholder="Email" autocomplete="email" required>
        </div>
        <div class="field toggle-pass">
          <i class="fa-solid fa-lock lead"></i>
          <input type="password" id="signupPassword" placeholder="Password" autocomplete="new-password" required>
          <i class="fa-solid fa-eye" id="toggleSignupPass" role="button" aria-label="Show password"></i>
        </div>

        <button type="submit" class="primary" id="signupBtn">Create account</button>
        <div id="signupMsg" class="msg" role="alert"></div>

        <p class="switch">Already have an account? <a onclick="showLogin()">Login</a></p>
      </form>

    </div>
  </section>
</main>

<script>
// ===== Background slider =====
const slides = document.querySelectorAll('.slide');
const nav = document.getElementById('sliderNav');
let current = 0;
let timer;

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
function nextSlide() { showSlide((current + 1) % slides.length); }
function restartTimer() { clearInterval(timer); timer = setInterval(nextSlide, 5000); }
restartTimer();

// ===== Sparkles =====
const sparkleBox = document.getElementById('sparkles');
for (let i = 0; i < 22; i++) {
  const s = document.createElement('span');
  s.className = 'sparkle';
  s.style.left = Math.random() * 100 + '%';
  s.style.top = Math.random() * 100 + '%';
  s.style.animationDelay = (Math.random() * 5) + 's';
  s.style.animationDuration = (3.5 + Math.random() * 4) + 's';
  const size = 3 + Math.random() * 6;
  s.style.width = s.style.height = size + 'px';
  sparkleBox.appendChild(s);
}

// ===== Password visibility toggle =====
function togglePassword(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  icon.onclick = () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    icon.classList.toggle('fa-eye', !show);
    icon.classList.toggle('fa-eye-slash', show);
    icon.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  };
}
togglePassword('loginPassword', 'toggleLoginPass');
togglePassword('signupPassword', 'toggleSignupPass');

// ===== Show / hide forms =====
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

function setLoading(btnId, loading, label) {
  const btn = document.getElementById(btnId);
  btn.disabled = loading;
  btn.textContent = loading ? 'Please wait...' : label;
}

// ===== PHP Integration =====

// SIGNUP FUNCTION
function signup() {
  const username = document.getElementById('signupUsername').value.trim();
  const email = document.getElementById('signupEmail').value.trim();
  const password = document.getElementById('signupPassword').value.trim();

  if (username === "" || email === "" || password === "") {
    setMsg('signupMsg', 'Please fill in all fields.', 'error');
    return;
  }
  setMsg('signupMsg', '');
  setLoading('signupBtn', true, 'Create account');

  fetch("signup.php", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: `username=${encodeURIComponent(username)}&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
  })
  .then(res => res.text())
  .then(data => {
    setLoading('signupBtn', false, 'Create account');
    if (data.trim() === "success") {
      showLogin();
      setMsg('loginMsg', 'Account created. You can log in now.', 'ok');
    } else {
      setMsg('signupMsg', 'Could not create the account. Please try again.', 'error');
    }
  })
  .catch(err => {
    console.error(err);
    setLoading('signupBtn', false, 'Create account');
    setMsg('signupMsg', 'Network error. Check your connection and try again.', 'error');
  });
}

// LOGIN FUNCTION
function login() {
  const username = document.getElementById('loginUsername').value.trim();
  const password = document.getElementById('loginPassword').value.trim();

  if (username === "" || password === "") {
    setMsg('loginMsg', 'Please enter your username and password.', 'error');
    return;
  }
  setMsg('loginMsg', '');
  setLoading('loginBtn', true, 'Login');

  fetch("login.php", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: `username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`
  })
  .then(res => res.text())
  .then(data => {
  console.log("SERVER RESPONSE:", JSON.stringify(data));
    if (data.trim() === "success") {
      setMsg('loginMsg', 'Login successful. Redirecting...', 'ok');
      window.location.href = "index.php";
    } else {
      setLoading('loginBtn', false, 'Login');
      setMsg('loginMsg', 'Invalid username or password.', 'error');
    }
  })
  .catch(err => {
    console.error(err);
    setLoading('loginBtn', false, 'Login');
    setMsg('loginMsg', 'Network error. Check your connection and try again.', 'error');
  });
}
</script>

</body>
</html>